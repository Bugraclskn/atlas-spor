<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ============================================================================
 * 1. SAF PHP QR KOD ÜRETİCİ (ISO/IEC 18004 Byte Mode, EC-M, V1-V3 SVG)
 * ========================================================================== */
function atlas_qr_gf_tables() {
	static $t = null;
	if ( $t !== null ) { return $t; }
	$exp = array_fill( 0, 512, 0 );
	$log = array_fill( 0, 256, 0 );
	$x = 1;
	for ( $i = 0; $i < 255; $i++ ) {
		$exp[ $i ] = $x;
		$log[ $x ] = $i;
		$x <<= 1;
		if ( $x & 0x100 ) { $x ^= 0x11d; }
	}
	for ( $i = 255; $i < 512; $i++ ) { $exp[ $i ] = $exp[ $i - 255 ]; }
	$t = array( $exp, $log );
	return $t;
}

function atlas_qr_rs_ec( $data, $ec_len ) {
	list( $exp, $log ) = atlas_qr_gf_tables();
	$gen = array( 1 );
	for ( $i = 0; $i < $ec_len; $i++ ) {
		$next = array_fill( 0, count( $gen ) + 1, 0 );
		$a = $exp[ $i ];
		for ( $j = 0; $j < count( $gen ); $j++ ) {
			$next[ $j ] ^= $gen[ $j ];
			if ( $gen[ $j ] ) {
				$next[ $j + 1 ] ^= $exp[ $log[ $gen[ $j ] ] + $log[ $a ] ];
			}
		}
		$gen = $next;
	}
	$rem = array_merge( $data, array_fill( 0, $ec_len, 0 ) );
	for ( $i = 0; $i < count( $data ); $i++ ) {
		$coef = $rem[ $i ];
		if ( $coef === 0 ) { continue; }
		$l = $log[ $coef ];
		for ( $j = 0; $j < count( $gen ); $j++ ) {
			if ( $gen[ $j ] ) {
				$rem[ $i + $j ] ^= $exp[ $l + $log[ $gen[ $j ] ] ];
			}
		}
	}
	return array_slice( $rem, count( $data ) );
}

function atlas_qr_matrix( $text ) {
	$bytes = array_values( unpack( 'C*', (string) $text ) );
	$len   = count( $bytes );
	// V1-M (14B), V2-M (26B), V3-M (42B)
	$specs = array(
		1 => array( 'size' => 21, 'cap' => 16, 'ec' => 10, 'align' => array() ),
		2 => array( 'size' => 25, 'cap' => 28, 'ec' => 16, 'align' => array( 6, 18 ) ),
		3 => array( 'size' => 29, 'cap' => 44, 'ec' => 26, 'align' => array( 6, 22 ) ),
	);
	$ver = 3;
	foreach ( $specs as $v => $sp ) {
		if ( $len <= $sp['cap'] - 2 ) { $ver = $v; break; }
	}
	if ( $len > $specs[ $ver ]['cap'] - 2 ) {
		$bytes = array_slice( $bytes, 0, $specs[ $ver ]['cap'] - 2 );
		$len   = count( $bytes );
	}
	$sp   = $specs[ $ver ];
	$size = $sp['size'];

	// Bit akışı: Mode (0100) + Length (8 bit) + Veri + Terminator (0000) + Padding
	$bits = array( 0, 1, 0, 0 );
	for ( $i = 7; $i >= 0; $i-- ) { $bits[] = ( $len >> $i ) & 1; }
	foreach ( $bytes as $b ) {
		for ( $i = 7; $i >= 0; $i-- ) { $bits[] = ( $b >> $i ) & 1; }
	}
	$max_bits = $sp['cap'] * 8;
	for ( $i = 0; $i < 4 && count( $bits ) < $max_bits; $i++ ) { $bits[] = 0; }
	while ( count( $bits ) % 8 !== 0 ) { $bits[] = 0; }
	$pads = array( 0xEC, 0x11 );
	$pi   = 0;
	while ( count( $bits ) < $max_bits ) {
		$pb = $pads[ $pi++ % 2 ];
		for ( $i = 7; $i >= 0; $i-- ) { $bits[] = ( $pb >> $i ) & 1; }
	}
	$data_cw = array();
	for ( $i = 0; $i < count( $bits ); $i += 8 ) {
		$v = 0;
		for ( $j = 0; $j < 8; $j++ ) { $v = ( $v << 1 ) | $bits[ $i + $j ]; }
		$data_cw[] = $v;
	}
	$all_cw = array_merge( $data_cw, atlas_qr_rs_ec( $data_cw, $sp['ec'] ) );

	$stream = array();
	foreach ( $all_cw as $cw ) {
		for ( $i = 7; $i >= 0; $i-- ) { $stream[] = ( $cw >> $i ) & 1; }
	}

	// Fonksiyon modülleri
	$m    = array_fill( 0, $size, array_fill( 0, $size, null ) );
	$func = array_fill( 0, $size, array_fill( 0, $size, false ) );
	$set  = function ( $r, $c, $val ) use ( &$m, &$func, $size ) {
		if ( $r >= 0 && $r < $size && $c >= 0 && $c < $size ) {
			$m[ $r ][ $c ] = $val ? 1 : 0;
			$func[ $r ][ $c ] = true;
		}
	};
	$finder = function ( $tr, $tc ) use ( $set ) {
		for ( $r = -1; $r <= 7; $r++ ) {
			for ( $c = -1; $c <= 7; $c++ ) {
				$in = ( $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6 );
				$dark = $in && ( $r === 0 || $r === 6 || $c === 0 || $c === 6 || ( $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4 ) );
				$set( $tr + $r, $tc + $c, $dark );
			}
		}
	};
	$finder( 0, 0 );
	$finder( 0, $size - 7 );
	$finder( $size - 7, 0 );

	for ( $i = 8; $i < $size - 8; $i++ ) {
		$set( 6, $i, $i % 2 === 0 );
		$set( $i, 6, $i % 2 === 0 );
	}
	if ( ! empty( $sp['align'] ) ) {
		$ac = $sp['align'][1];
		for ( $r = -2; $r <= 2; $r++ ) {
			for ( $c = -2; $c <= 2; $c++ ) {
				$dark = ( abs( $r ) === 2 || abs( $c ) === 2 || ( $r === 0 && $c === 0 ) );
				$set( $ac + $r, $ac + $c, $dark );
			}
		}
	}
	$set( $size - 8, 8, true ); // Karanlık modül
	// Format bilgisi alanlarını rezerve et
	for ( $i = 0; $i < 9; $i++ ) {
		if ( $i !== 6 ) { $func[8][ $i ] = true; $func[ $i ][8] = true; }
	}
	for ( $i = 0; $i < 8; $i++ ) {
		$func[8][ $size - 1 - $i ] = true;
		if ( $i < 7 ) { $func[ $size - 1 - $i ][8] = true; }
	}

	// Veri yerleştirme (zig-zag)
	$idx = 0;
	$up  = true;
	for ( $col = $size - 1; $col > 0; $col -= 2 ) {
		if ( $col === 6 ) { $col--; }
		for ( $step = 0; $step < $size; $step++ ) {
			$r = $up ? ( $size - 1 - $step ) : $step;
			for ( $dx = 0; $dx < 2; $dx++ ) {
				$c = $col - $dx;
				if ( ! $func[ $r ][ $c ] ) {
					$bit = ( $idx < count( $stream ) ) ? $stream[ $idx++ ] : 0;
					// Mask 0: (r + c) % 2 === 0
					$m[ $r ][ $c ] = ( ( $r + $c ) % 2 === 0 ) ? ( $bit ^ 1 ) : $bit;
				}
			}
		}
		$up = ! $up;
	}

	// Format bilgisi (EC-M = 00, Mask 0 = 000 -> 0x5412)
	$fmt = 0x5412;
	for ( $k = 0; $k < 15; $k++ ) {
		$bit = ( $fmt >> $k ) & 1;
		// Kopya 1: üst-sol etrafı
		if ( $k < 6 ) { $m[ $k ][8] = $bit; }
		elseif ( $k === 6 ) { $m[7][8] = $bit; }
		elseif ( $k === 7 ) { $m[8][8] = $bit; }
		elseif ( $k === 8 ) { $m[8][7] = $bit; }
		else { $m[8][ 14 - $k ] = $bit; }
		// Kopya 2: alt-sol ve sağ-üst
		if ( $k < 8 ) { $m[8][ $size - 1 - $k ] = $bit; }
		else { $m[ $size - 15 + $k ][8] = $bit; }
	}
	return $m;
}

function atlas_qr_svg( $text, $px = 148, $label = 'Üye giriş QR kodu' ) {
	$m    = atlas_qr_matrix( $text );
	$n    = count( $m );
	$q    = 2;
	$vb   = $n + $q * 2;
	$path = '';
	for ( $r = 0; $r < $n; $r++ ) {
		for ( $c = 0; $c < $n; $c++ ) {
			if ( ! empty( $m[ $r ][ $c ] ) ) {
				$x = $c + $q; $y = $r + $q;
				$path .= "M{$x},{$y}h1v1h-1z";
			}
		}
	}
	return '<svg class="atlas-qr" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vb . ' ' . $vb . '" width="' . (int) $px . '" height="' . (int) $px . '" role="img" aria-label="' . esc_attr( $label ) . '"><rect width="' . $vb . '" height="' . $vb . '" fill="#fff" rx="1.5"/><path d="' . $path . '" fill="#0b1b2b"/></svg>';
}

/* ============================================================================
 * 2. İNTERAKTİF 2D TESİS KAT PLANI [atlas_floorplan]
 * ========================================================================== */
add_shortcode( 'atlas_floorplan', function () {
	$halls = get_posts( array( 'post_type' => 'hall', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) );
	// Bilinen yerleşim kutuları (SVG koordinatları)
	$boxes = array(
		array( 'x' => 30,  'y' => 30,  'w' => 330, 'h' => 210, 'code' => 'Z-01' ),
		array( 'x' => 380, 'y' => 30,  'w' => 230, 'h' => 150, 'code' => 'Z-02' ),
		array( 'x' => 630, 'y' => 30,  'w' => 220, 'h' => 150, 'code' => 'Z-03' ),
		array( 'x' => 380, 'y' => 200, 'w' => 470, 'h' => 125, 'code' => 'Z-04' ),
	);
	$rooms_js = array();
	$svg_halls = '';
	foreach ( $halls as $idx => $h ) {
		$box  = $boxes[ $idx ] ?? array( 'x' => 30 + ( $idx % 2 ) * 420, 'y' => 30, 'w' => 300, 'h' => 160, 'code' => 'Z-0' . ( $idx + 1 ) );
		$load = atlas_hall_load_today( $h->ID );
		$pct  = $load ? (int) $load['pct'] : 0;
		$tier = $pct >= 70 ? 'high' : ( $pct >= 35 ? 'mid' : 'low' );
		$tier_label = $pct >= 70 ? 'Yoğun' : ( $pct >= 35 ? 'Orta Yoğunluk' : 'Müsait' );
		$key = 'hall-' . $h->ID;
		$rooms_js[ $key ] = array(
			'kind'     => 'Salon',
			'title'    => $h->post_title,
			'area'     => (int) atlas_meta( $h->ID, 'area' ) . ' m²',
			'cap'      => (int) atlas_meta( $h->ID, 'capacity' ) . ' kişi',
			'price'    => atlas_money( atlas_meta( $h->ID, 'price', 0 ) ) . ' / saat',
			'hours'    => atlas_meta( $h->ID, 'open', '08:00-22:00' ),
			'pct'      => $pct,
			'tier'     => $tier,
			'status'   => $tier_label,
			'features' => array_slice( atlas_lines( atlas_meta( $h->ID, 'features' ) ), 0, 4 ),
			'bookUrl'  => html_entity_decode( atlas_book_link( 'hall', $h->ID ) ),
			'pageUrl'  => get_permalink( $h ),
		);
		$cx = $box['x'] + $box['w'] / 2;
		$cy = $box['y'] + $box['h'] / 2;
		$short = mb_strlen( $h->post_title ) > 24 ? mb_substr( $h->post_title, 0, 22 ) . '…' : $h->post_title;
		$svg_halls .= sprintf(
			'<g class="fp-room fp-room--%s%s" role="button" tabindex="0" data-room="%s" aria-label="%s, %s, doluluk yüzde %d">',
			esc_attr( $tier ),
			$idx === 0 ? ' is-active' : '',
			esc_attr( $key ),
			esc_attr( $h->post_title ),
			esc_attr( $tier_label ),
			$pct
		);
		$svg_halls .= sprintf(
			'<rect x="%d" y="%d" width="%d" height="%d" rx="14"/>',
			$box['x'], $box['y'], $box['w'], $box['h']
		);
		$svg_halls .= sprintf(
			'<text class="fp-code" x="%d" y="%d">%s</text><text class="fp-name" x="%d" y="%d" text-anchor="middle">%s</text><text class="fp-stat" x="%d" y="%d" text-anchor="middle">%%%d doluluk · %s</text>',
			$box['x'] + 14, $box['y'] + 24, esc_html( $box['code'] ),
			$cx, $cy - 4, esc_html( $short ),
			$cx, $cy + 20, $pct, esc_html( $tier_label )
		);
		$svg_halls .= '</g>';
	}

	// Sabit tesis alanları (Soyunma/Duş, Kafe, Resepsiyon, Otopark)
	$facs = array(
		array( 'key' => 'fac-locker', 'x' => 30,  'y' => 260, 'w' => 160, 'h' => 170, 'title' => 'Soyunma & Duşlar', 'sub' => '80 kilitli dolap · 16 kabin', 'page' => 'fac-locker' ),
		array( 'key' => 'fac-cafe',   'x' => 210, 'y' => 260, 'w' => 150, 'h' => 170, 'title' => 'Atlas Kafe',       'sub' => 'Protein bar & dinlenme',     'page' => 'fac-cafe' ),
		array( 'key' => 'fac-gate',   'x' => 380, 'y' => 345, 'w' => 220, 'h' => 85,  'title' => 'Resepsiyon & Turnike', 'sub' => 'QR hızlı geçiş noktası', 'page' => 'panel' ),
		array( 'key' => 'fac-park',   'x' => 620, 'y' => 345, 'w' => 230, 'h' => 85,  'title' => 'Otopark (65 Araç)', 'sub' => 'Ücretsiz üye otoparkı',     'page' => 'fac-parking' ),
	);
	$svg_facs = '';
	foreach ( $facs as $fc ) {
		$rooms_js[ $fc['key'] ] = array(
			'kind'     => 'Tesis Alanı',
			'title'    => $fc['title'],
			'area'     => 'Tesis içi',
			'cap'      => $fc['sub'],
			'price'    => 'Üyelere açık',
			'hours'    => '06:30–23:00',
			'pct'      => null,
			'tier'     => 'fac',
			'status'   => 'Açık',
			'features' => array( $fc['sub'], 'Engelsiz erişim rampası ve yönlendirme' ),
			'bookUrl'  => atlas_page_url( 'booking' ),
			'pageUrl'  => atlas_page_url( $fc['page'] ),
		);
		$cx = $fc['x'] + $fc['w'] / 2;
		$cy = $fc['y'] + $fc['h'] / 2;
		$svg_facs .= sprintf(
			'<g class="fp-room fp-room--fac" role="button" tabindex="0" data-room="%s" aria-label="%s — %s"><rect x="%d" y="%d" width="%d" height="%d" rx="12"/><text class="fp-name" x="%d" y="%d" text-anchor="middle">%s</text><text class="fp-stat" x="%d" y="%d" text-anchor="middle">%s</text></g>',
			esc_attr( $fc['key'] ), esc_attr( $fc['title'] ), esc_attr( $fc['sub'] ),
			$fc['x'], $fc['y'], $fc['w'], $fc['h'],
			$cx, $cy - 4, esc_html( $fc['title'] ),
			$cx, $cy + 16, esc_html( $fc['sub'] )
		);
	}
	$first_key = array_key_first( $rooms_js );
	$first     = $rooms_js[ $first_key ];

	ob_start(); ?>
	<section class="atlas-fp" id="atlas-floorplan" data-rooms="<?php echo esc_attr( wp_json_encode( $rooms_js ) ); ?>" aria-label="İnteraktif tesis kat planı">
		<div class="atlas-fp__map">
			<div class="atlas-fp__legend">
				<span><i class="fp-dot fp-dot--low"></i> Müsait (&lt;%35)</span>
				<span><i class="fp-dot fp-dot--mid"></i> Orta (%35–69)</span>
				<span><i class="fp-dot fp-dot--high"></i> Yoğun (%70+)</span>
				<span><i class="fp-dot fp-dot--fac"></i> Tesis Alanı</span>
			</div>
			<svg viewBox="0 0 880 460" class="atlas-fp__svg" role="group" aria-label="Atlas Spor Kompleksi kuşbakışı kroki">
				<rect x="10" y="10" width="860" height="440" rx="20" class="fp-shell"/>
				<?php echo $svg_halls . $svg_facs; ?>
			</svg>
		</div>
		<aside class="atlas-fp__info" id="atlas-fp-info" aria-live="polite">
			<p class="atlas-eyebrow" data-fp="kind"><?php echo esc_html( $first['kind'] ); ?></p>
			<h3 data-fp="title"><?php echo esc_html( $first['title'] ); ?></h3>
			<dl class="facts">
				<div><dt>Alan / Bilgi</dt><dd data-fp="area"><?php echo esc_html( $first['area'] ); ?></dd></div>
				<div><dt>Kapasite</dt><dd data-fp="cap"><?php echo esc_html( $first['cap'] ); ?></dd></div>
				<div><dt>Ücret</dt><dd data-fp="price"><?php echo esc_html( $first['price'] ); ?></dd></div>
				<div><dt>Durum</dt><dd data-fp="status"><?php echo esc_html( $first['status'] ); ?><?php if ( $first['pct'] !== null ) { echo ' (%' . (int) $first['pct'] . ')'; } ?></dd></div>
			</dl>
			<ul class="atlas-list" data-fp="features">
				<?php foreach ( $first['features'] as $fl ) { echo '<li>' . atlas_icon( 'check' ) . esc_html( $fl ) . '</li>'; } ?>
			</ul>
			<div class="atlas-card__actions">
				<a class="atlas-btn atlas-btn--sm" data-fp="book" href="<?php echo esc_url( $first['bookUrl'] ); ?>">Bu Alanı Rezerve Et</a>
				<a class="atlas-btn atlas-btn--ghost atlas-btn--sm" data-fp="page" href="<?php echo esc_url( $first['pageUrl'] ); ?>">Ayrıntılar</a>
			</div>
		</aside>
	</section>
	<?php
	return ob_get_clean();
} );

/* ============================================================================
 * 3. AKILLI HAFTALIK ANTRENMAN PLANLAYICI + .ICS TAKVİM [atlas_planner]
 * ========================================================================== */
add_shortcode( 'atlas_planner', function () {
	$goals = atlas_goal_label_list();
	$programs = get_posts( array( 'post_type' => 'program', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$pdata = array();
	foreach ( $programs as $p ) {
		$is_g  = has_term( 'grup', 'program_type', $p );
		$gslug = wp_get_post_terms( $p->ID, 'goal', array( 'fields' => 'slugs' ) );
		$tr    = (array) atlas_meta( $p->ID, 'trainers', array() );
		$pdata[] = array(
			'id'       => $p->ID,
			'title'    => $p->post_title,
			'type'     => $is_g ? 'group' : 'pt',
			'duration' => (int) atlas_meta( $p->ID, 'duration', 60 ),
			'goals'    => is_wp_error( $gslug ) ? array() : $gslug,
			'schedule' => atlas_lines( atlas_meta( $p->ID, 'schedule' ) ),
			'trainer'  => $tr ? get_the_title( (int) $tr[0] ) : 'Atlas PT Ekibi',
			'url'      => get_permalink( $p ),
			'book'     => $is_g ? html_entity_decode( atlas_book_link( 'group', $p->ID ) ) : ( $tr ? html_entity_decode( atlas_book_link( 'pt', (int) $tr[0] ) ) : atlas_page_url( 'booking' ) ),
		);
	}
	ob_start(); ?>
	<section class="atlas-planner" id="atlas-planner" data-programs="<?php echo esc_attr( wp_json_encode( $pdata ) ); ?>" aria-labelledby="planner-h">
		<h2 id="planner-h">Akıllı Haftalık Antrenman Planlayıcı</h2>
		<p class="atlas-note">Hedefinize ve haftalık gün sayınıza göre sitedeki gerçek program ve ders saatlerinden 7 günlük kişisel plan üretin; tek tıkla telefon/bilgisayar takviminize aktarın.</p>
		<form class="atlas-picker__filters" onsubmit="return false">
			<div class="atlas-field"><label for="pl-goal">Hedefiniz</label><select id="pl-goal"><?php foreach ( $goals as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select></div>
			<div class="atlas-field"><label for="pl-days">Haftalık antrenman günü</label><select id="pl-days"><option value="2">2 gün</option><option value="3" selected>3 gün</option><option value="4">4 gün</option><option value="5">5 gün</option></select></div>
			<div class="atlas-field"><label for="pl-mode">Program tarzı</label><select id="pl-mode"><option value="karma">Karma (PT + Grup)</option><option value="group">Ağırlıklı Grup Dersi</option><option value="pt">Ağırlıklı Bireysel PT</option></select></div>
			<div class="atlas-field" style="justify-content:end"><button type="button" class="atlas-btn" id="pl-build">Programı Oluştur</button></div>
		</form>
		<div id="atlas-planner-out" class="atlas-planner__out" aria-live="polite"></div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ============================================================================
 * 4. ROZETLER & TURNİKE CHECK-IN SİSTEMİ
 * ========================================================================== */
function atlas_member_badges( $uid ) {
	$status   = get_user_meta( $uid, 'atlas_status', true );
	$checkins = (int) get_user_meta( $uid, 'atlas_checkins', true );
	$log      = get_user_meta( $uid, 'atlas_progress', true );
	$log_n    = is_array( $log ) ? count( $log ) : 0;

	return array(
		array( 'id' => 'welcome',  'title' => 'İlk Adım',        'desc' => 'Aktif Atlas üyesi',        'earned' => ( $status === 'aktif' || $checkins > 0 ) ),
		array( 'id' => 'checkin1', 'title' => 'İlk Check-in',    'desc' => 'İlk turnike girişi',       'earned' => ( $checkins >= 1 ) ),
		array( 'id' => 'streak3',  'title' => 'Düzenli Sporcu',  'desc' => '3+ seans katılımı',        'earned' => ( $checkins >= 3 ) ),
		array( 'id' => 'logger3',  'title' => 'Ölçüm Takipçisi', 'desc' => '3+ ilerleme kaydı',        'earned' => ( $log_n >= 3 ) ),
		array( 'id' => 'master5',  'title' => 'İstikrar Ustası', 'desc' => '5+ ölçüm veya katılım',    'earned' => ( $log_n >= 5 || $checkins >= 5 ) ),
	);
}

function atlas_process_checkin( $code ) {
	$code = strtoupper( trim( sanitize_text_field( (string) $code ) ) );
	if ( ! $code ) {
		return array( 'ok' => false, 'message' => 'Lütfen bir üye numarası (ATL-...) veya rezervasyon kodu (RZV-...) girin.' );
	}
	// Format: ATLAS|ATL-000002|... gelirse parçala
	if ( strpos( $code, 'ATLAS|' ) === 0 ) {
		$parts = explode( '|', $code );
		$code  = $parts[1] ?? $code;
	}

	if ( preg_match( '/^RZV-0*(\d+)$/', $code, $m ) ) {
		$rid = (int) $m[1];
		if ( get_post_type( $rid ) !== 'reservation' ) {
			return array( 'ok' => false, 'message' => 'Rezervasyon bulunamadı: ' . $code );
		}
		$st = atlas_meta( $rid, 'status', 'beklemede' );
		if ( $st === 'iptal' ) {
			return array( 'ok' => false, 'message' => 'Bu rezervasyon iptal edilmiş (' . $code . ').' );
		}
		$already = atlas_meta( $rid, 'checkin' ) === '1';
		if ( ! $already ) {
			update_post_meta( $rid, '_atlas_checkin', '1' );
			update_post_meta( $rid, '_atlas_checkin_at', wp_date( 'Y-m-d H:i' ) );
			if ( $st === 'beklemede' ) { update_post_meta( $rid, '_atlas_status', 'onaylandi' ); }
			$uid = (int) atlas_meta( $rid, 'user_id' );
			if ( $uid > 0 ) {
				update_user_meta( $uid, 'atlas_checkins', (int) get_user_meta( $uid, 'atlas_checkins', true ) + 1 );
			}
		}
		$target = get_the_title( (int) atlas_meta( $rid, 'target_id' ) );
		return array(
			'ok'      => true,
			'already' => $already,
			'code'    => 'RZV-' . str_pad( $rid, 5, '0', STR_PAD_LEFT ),
			'name'    => atlas_meta( $rid, 'name' ),
			'detail'  => $target . ' · ' . atlas_meta( $rid, 'date' ) . ' ' . atlas_meta( $rid, 'time' ),
			'message' => $already ? 'Bu rezervasyon için daha önce check-in yapılmış.' : 'Turnike açıldı! Rezervasyon check-in tamamlandı.',
		);
	}

	if ( preg_match( '/^ATL-0*(\d+)$/', $code, $m ) ) {
		$users = get_users( array( 'meta_key' => 'atlas_member_no', 'meta_value' => 'ATL-' . str_pad( (int) $m[1], 6, '0', STR_PAD_LEFT ), 'number' => 1 ) );
		if ( ! $users ) {
			return array( 'ok' => false, 'message' => 'Üye bulunamadı: ' . $code );
		}
		$u  = $users[0];
		$st = get_user_meta( $u->ID, 'atlas_status', true ) ?: 'yok';
		if ( $st !== 'aktif' ) {
			return array( 'ok' => false, 'name' => $u->display_name, 'message' => 'Geçiş reddedildi — Üyelik durumu: ' . atlas_member_status_label( $st ) );
		}
		$cnt = (int) get_user_meta( $u->ID, 'atlas_checkins', true ) + 1;
		update_user_meta( $u->ID, 'atlas_checkins', $cnt );
		update_user_meta( $u->ID, 'atlas_last_checkin', wp_date( 'Y-m-d H:i' ) );
		return array(
			'ok'      => true,
			'code'    => get_user_meta( $u->ID, 'atlas_member_no', true ),
			'name'    => $u->display_name,
			'detail'  => 'Toplam katılım: ' . $cnt . ' · Bitiş: ' . get_user_meta( $u->ID, 'atlas_end', true ),
			'message' => 'Turnike açıldı! Hoş geldiniz, ' . $u->display_name . '.',
		);
	}

	return array( 'ok' => false, 'message' => 'Geçersiz kod biçimi. Örnek: ATL-000002 veya RZV-00149' );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'atlas/v1', '/checkin', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function ( WP_REST_Request $r ) {
			$res = atlas_process_checkin( $r->get_param( 'code' ) );
			return new WP_REST_Response( $res, $res['ok'] ? 200 : 422 );
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=reservation',
		'Turnike & Check-in Kiosk',
		'Turnike Check-in',
		'edit_posts',
		'atlas-checkin',
		'atlas_render_checkin_admin'
	);
} );

function atlas_render_checkin_admin() {
	$res = null;
	if ( isset( $_POST['atlas_checkin_code'] ) && check_admin_referer( 'atlas_checkin_admin' ) ) {
		$res = atlas_process_checkin( wp_unslash( $_POST['atlas_checkin_code'] ) );
	}
	$upcoming = get_posts( array(
		'post_type' => 'reservation', 'post_status' => 'any', 'numberposts' => 12,
		'meta_key' => '_atlas_date', 'orderby' => 'meta_value', 'order' => 'DESC',
		'meta_query' => array( array( 'key' => '_atlas_status', 'value' => 'iptal', 'compare' => '!=' ) ),
	) );
	?>
	<div class="wrap">
		<h1>Turnike &amp; QR Check-in Kiosku</h1>
		<p>Üye kartındaki kodu (<code>ATL-000002</code>) veya rezervasyon referansını (<code>RZV-00149</code>) girerek turnike doğrulaması yapın.</p>
		<?php if ( $res ) : ?>
			<div class="notice notice-<?php echo $res['ok'] ? 'success' : 'error'; ?> is-dismissible" style="padding:12px 16px;font-size:15px">
				<strong><?php echo esc_html( $res['message'] ); ?></strong>
				<?php if ( ! empty( $res['name'] ) ) { echo '<br>' . esc_html( $res['name'] ) . ' — ' . esc_html( $res['detail'] ?? '' ); } ?>
			</div>
		<?php endif; ?>
		<form method="post" style="display:flex;gap:8px;align-items:center;margin:16px 0 24px">
			<?php wp_nonce_field( 'atlas_checkin_admin' ); ?>
			<input type="text" name="atlas_checkin_code" class="regular-text" placeholder="Örn. ATL-000002 veya RZV-00149" autofocus required>
			<button type="submit" class="button button-primary button-large">Turnike Geçiş / Check-in</button>
		</form>
		<h2>Son Rezervasyonlar — Tek Tıkla Check-in</h2>
		<table class="widefat striped">
			<thead><tr><th>Referans</th><th>Üye / Misafir</th><th>Hedef</th><th>Tarih / Saat</th><th>Durum</th><th>Check-in</th></tr></thead>
			<tbody>
			<?php foreach ( $upcoming as $r ) :
				$ref = 'RZV-' . str_pad( $r->ID, 5, '0', STR_PAD_LEFT );
				$ci  = atlas_meta( $r->ID, 'checkin' ) === '1'; ?>
				<tr>
					<td><strong><?php echo esc_html( $ref ); ?></strong></td>
					<td><?php echo esc_html( atlas_meta( $r->ID, 'name' ) ); ?></td>
					<td><?php echo esc_html( get_the_title( (int) atlas_meta( $r->ID, 'target_id' ) ) ); ?></td>
					<td><?php echo esc_html( atlas_meta( $r->ID, 'date' ) . ' ' . atlas_meta( $r->ID, 'time' ) ); ?></td>
					<td><?php echo esc_html( atlas_meta( $r->ID, 'status', 'beklemede' ) ); ?></td>
					<td>
						<?php if ( $ci ) : ?>
							<span style="color:#146c2e;font-weight:700">✓ Katıldı (<?php echo esc_html( atlas_meta( $r->ID, 'checkin_at' ) ); ?>)</span>
						<?php else : ?>
							<form method="post" style="margin:0">
								<?php wp_nonce_field( 'atlas_checkin_admin' ); ?>
								<input type="hidden" name="atlas_checkin_code" value="<?php echo esc_attr( $ref ); ?>">
								<button type="submit" class="button button-small">Check-in Yap</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
