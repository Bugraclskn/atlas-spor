<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function atlas_parse_ranges( $str ) {
	$out = array();
	foreach ( explode( ',', (string) $str ) as $r ) {
		if ( preg_match( '/^\s*(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})\s*$/', $r, $m ) ) {
			$out[] = array( (int) $m[1] * 60 + (int) $m[2], (int) $m[3] * 60 + (int) $m[4] );
		}
	}
	return $out;
}
function atlas_min_to_time( $m ) { return sprintf( '%02d:%02d', floor( $m / 60 ), $m % 60 ); }
function atlas_time_to_min( $t ) { $p = explode( ':', $t ); return (int) $p[0] * 60 + (int) ( $p[1] ?? 0 ); }

/** Aktif (iptal olmayan) rezervasyon sayısı. */
function atlas_booked_count( $type, $target, $date, $time ) {
	$q = new WP_Query( array(
		'post_type' => 'reservation', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false,
		'meta_query' => array(
			'relation' => 'AND',
			array( 'key' => '_atlas_res_type', 'value' => $type ),
			array( 'key' => '_atlas_target_id', 'value' => (int) $target ),
			array( 'key' => '_atlas_date', 'value' => $date ),
			array( 'key' => '_atlas_time', 'value' => $time ),
			array( 'key' => '_atlas_status', 'value' => 'iptal', 'compare' => '!=' ),
		),
	) );
	return (int) $q->found_posts;
}

/**
 * Bir gün için slot listesi.
 * type: pt (antrenör), group (program), hall (salon)
 */
function atlas_slots( $type, $id, $date ) {
	$id = (int) $id;
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) { return array(); }
	$tz    = wp_timezone();
	$d     = DateTime::createFromFormat( 'Y-m-d', $date, $tz );
	if ( ! $d ) { return array(); }
	$d->setTime( 0, 0 );
	$today = new DateTime( 'today', $tz );
	$now   = new DateTime( 'now', $tz );
	if ( $d < $today || $d > ( clone $today )->modify( '+60 days' ) ) { return array(); }
	$dow   = (int) $d->format( 'N' );
	$nowmin = ( $d == $today ) ? ( (int) $now->format( 'H' ) * 60 + (int) $now->format( 'i' ) + 30 ) : -1;
	$slots = array();

	if ( $type === 'pt' && get_post_type( $id ) === 'trainer' ) {
		foreach ( atlas_parse_ranges( atlas_meta( $id, 'av_' . $dow ) ) as $r ) {
			for ( $s = $r[0]; $s + 60 <= $r[1]; $s += 60 ) {
				if ( $s <= $nowmin ) { continue; }
				$t = atlas_min_to_time( $s );
				$booked = atlas_booked_count( 'pt', $id, $date, $t );
				$slots[] = array( 'time' => $t, 'end' => atlas_min_to_time( $s + 60 ), 'available' => $booked < 1, 'left' => max( 0, 1 - $booked ) );
			}
		}
	} elseif ( $type === 'hall' && get_post_type( $id ) === 'hall' ) {
		foreach ( atlas_parse_ranges( atlas_meta( $id, 'open', '08:00-22:00' ) ) as $r ) {
			for ( $s = $r[0]; $s + 60 <= $r[1]; $s += 60 ) {
				if ( $s <= $nowmin ) { continue; }
				$t = atlas_min_to_time( $s );
				$booked = atlas_booked_count( 'hall', $id, $date, $t );
				$slots[] = array( 'time' => $t, 'end' => atlas_min_to_time( $s + 60 ), 'available' => $booked < 1, 'left' => max( 0, 1 - $booked ) );
			}
		}
	} elseif ( $type === 'group' && get_post_type( $id ) === 'program' ) {
		$dur = (int) atlas_meta( $id, 'duration', 60 );
		$cap = max( 1, (int) atlas_meta( $id, 'capacity', 12 ) );
		foreach ( atlas_lines( atlas_meta( $id, 'schedule' ) ) as $line ) {
			$p = preg_split( '/\s+/', $line );
			if ( count( $p ) < 2 || atlas_day_to_n( $p[0] ) !== $dow || ! preg_match( '/^\d{1,2}:\d{2}$/', $p[1] ) ) { continue; }
			$s = atlas_time_to_min( $p[1] );
			if ( $s <= $nowmin ) { continue; }
			$t = atlas_min_to_time( $s );
			$q = new WP_Query( array(
				'post_type' => 'reservation', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
				'meta_query' => array(
					array( 'key' => '_atlas_res_type', 'value' => 'group' ),
					array( 'key' => '_atlas_target_id', 'value' => $id ),
					array( 'key' => '_atlas_date', 'value' => $date ),
					array( 'key' => '_atlas_time', 'value' => $t ),
					array( 'key' => '_atlas_status', 'value' => 'iptal', 'compare' => '!=' ),
				),
			) );
			$left = max( 0, $cap - (int) $q->found_posts );
			$slots[] = array( 'time' => $t, 'end' => atlas_min_to_time( $s + $dur ), 'available' => $left > 0, 'left' => $left );
		}
		usort( $slots, function ( $a, $b ) { return strcmp( $a['time'], $b['time'] ); } );
	}
	return $slots;
}

/** Salon doluluğu: önümüzdeki 7 günün saatlik doluluk oranı. */
function atlas_hall_load_today( $hall_id ) {
	$busy = 0; $total = 0;
	for ( $i = 0; $i < 7; $i++ ) {
		foreach ( atlas_slots( 'hall', $hall_id, wp_date( 'Y-m-d', strtotime( "+$i day" ) ) ) as $s ) { $total++; if ( ! $s['available'] ) { $busy++; } }
	}
	return $total ? array( 'busy' => $busy, 'total' => $total, 'pct' => (int) round( $busy / $total * 100 ) ) : null;
}
