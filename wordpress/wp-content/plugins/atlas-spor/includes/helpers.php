<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'atlas_meta' ) ) {
function atlas_meta( $id, $key, $default = '' ) {
	$v = get_post_meta( $id, '_atlas_' . $key, true );
	return ( $v === '' || $v === null ) ? $default : $v;
}
}

if ( ! function_exists( 'atlas_lines' ) ) {
function atlas_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $l ) {
		$l = trim( $l );
		if ( $l !== '' ) { $out[] = $l; }
	}
	return $out;
}
}

if ( ! function_exists( 'atlas_money' ) ) {
function atlas_money( $n ) {
	return number_format_i18n( (float) $n, 0 ) . ' ₺';
}
}

function atlas_day_names() {
	return array( 1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar' );
}

function atlas_day_to_n( $word ) {
	$w = mb_strtolower( trim( $word ), 'UTF-8' );
	$map = array(
		'pazartesi' => 1, 'pzt' => 1, 'salı' => 2, 'sal' => 2, 'çarşamba' => 3, 'çar' => 3,
		'perşembe' => 4, 'per' => 4, 'cuma' => 5, 'cum' => 5, 'cumartesi' => 6, 'cmt' => 6,
		'pazar' => 7, 'paz' => 7,
	);
	return isset( $map[ $w ] ) ? $map[ $w ] : 0;
}

function atlas_goal_label_list() {
	return array(
		'kilo-verme'   => 'Kilo Verme',
		'kas-kazanimi' => 'Kas Kazanımı',
		'kondisyon'    => 'Kondisyon & Dayanıklılık',
		'esneklik'     => 'Esneklik & Duruş',
		'rehabilitasyon' => 'Rehabilitasyon',
		'performans'   => 'Sporcu Performansı',
	);
}

/** Sayfa URL'si: seed sırasında kaydedilen seçenekten. */
if ( ! function_exists( 'atlas_page_url' ) ) {
function atlas_page_url( $key ) {
	$id = (int) get_option( 'atlas_page_' . $key );
	if ( $id && get_post_status( $id ) === 'publish' ) { return get_permalink( $id ); }
	return home_url( '/' );
}
}

function atlas_current_user_prefill() {
	if ( ! is_user_logged_in() ) { return null; }
	$u = wp_get_current_user();
	return array(
		'name'  => $u->display_name,
		'email' => $u->user_email,
		'phone' => get_user_meta( $u->ID, 'atlas_phone', true ),
	);
}

function atlas_thumb( $id, $size = 'atlas-card', $attr = array() ) {
	if ( has_post_thumbnail( $id ) ) {
		return get_the_post_thumbnail( $id, $size, $attr );
	}
	return '<span class="atlas-noimg" aria-hidden="true"></span>';
}

if ( ! function_exists( 'atlas_icon' ) ) {
function atlas_icon( $name ) {
	$i = array(
		'locker'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 3h12a1 1 0 0 1 1 1v17H5V4a1 1 0 0 1 1-1zm1 2v14h4V5H7zm6 0v14h4V5h-4zM9 11h1v2H9zm6 0h1v2h-1z"/></svg>',
		'shower'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4a4 4 0 0 1 4-4h2v2H8a2 2 0 0 0-2 2v2h6a8 8 0 0 1 8 8H4V4zm2 10h12a6 6 0 0 0-12 0zM6 17h2v3H6zm5 0h2v3h-2zm5 0h2v3h-2z"/></svg>',
		'parking' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 3h8a6 6 0 0 1 0 12H9v6H5V3zm4 4v4h4a2 2 0 0 0 0-4H9z"/></svg>',
		'cafe'    => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V7zm13 1h2a2 2 0 0 1 0 4h-2V8zM6 20h11v2H6z"/></svg>',
		'check'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>',
		'clock'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 5h-2v6l5 3 1-1.7-4-2.3V7z"/></svg>',
	);
	return isset( $i[ $name ] ) ? $i[ $name ] : '';
}
}
