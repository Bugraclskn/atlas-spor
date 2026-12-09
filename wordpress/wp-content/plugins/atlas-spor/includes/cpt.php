<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', 'atlas_register_cpts' );
function atlas_register_cpts() {
	$common = array( 'show_in_rest' => true, 'show_ui' => true, 'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt' ) );

	register_post_type( 'trainer', array_merge( $common, array(
		'labels' => array( 'name' => 'Antrenörler', 'singular_name' => 'Antrenör', 'add_new_item' => 'Yeni Antrenör Ekle', 'edit_item' => 'Antrenörü Düzenle', 'all_items' => 'Tüm Antrenörler' ),
		'public' => true, 'has_archive' => false, 'rewrite' => array( 'slug' => 'antrenor' ), 'menu_icon' => 'dashicons-businessperson', 'menu_position' => 21,
	) ) );
	register_post_type( 'program', array_merge( $common, array(
		'labels' => array( 'name' => 'Antrenman Programları', 'singular_name' => 'Program', 'add_new_item' => 'Yeni Program Ekle', 'all_items' => 'Tüm Programlar' ),
		'public' => true, 'has_archive' => false, 'rewrite' => array( 'slug' => 'program' ), 'menu_icon' => 'dashicons-universal-access-alt', 'menu_position' => 22,
	) ) );
	register_post_type( 'pt_package', array_merge( $common, array(
		'labels' => array( 'name' => 'PT Paketleri', 'singular_name' => 'PT Paketi', 'add_new_item' => 'Yeni Paket Ekle', 'all_items' => 'Tüm Paketler' ),
		'public' => false, 'menu_icon' => 'dashicons-tickets-alt', 'menu_position' => 23, 'supports' => array( 'title', 'editor' ),
	) ) );
	register_post_type( 'hall', array_merge( $common, array(
		'labels' => array( 'name' => 'Salonlar', 'singular_name' => 'Salon', 'add_new_item' => 'Yeni Salon Ekle', 'all_items' => 'Tüm Salonlar' ),
		'public' => true, 'has_archive' => false, 'rewrite' => array( 'slug' => 'salon' ), 'menu_icon' => 'dashicons-building', 'menu_position' => 24,
	) ) );
	register_post_type( 'facility', array_merge( $common, array(
		'labels' => array( 'name' => 'Tesis Olanakları', 'singular_name' => 'Olanak', 'add_new_item' => 'Yeni Olanak Ekle', 'all_items' => 'Tüm Olanaklar' ),
		'public' => false, 'menu_icon' => 'dashicons-store', 'menu_position' => 25,
	) ) );
	register_post_type( 'membership_plan', array_merge( $common, array(
		'labels' => array( 'name' => 'Üyelik Planları', 'singular_name' => 'Üyelik Planı', 'add_new_item' => 'Yeni Plan Ekle', 'all_items' => 'Tüm Planlar' ),
		'public' => false, 'menu_icon' => 'dashicons-id-alt', 'menu_position' => 26, 'supports' => array( 'title', 'editor' ),
	) ) );
	register_post_type( 'reservation', array(
		'labels' => array( 'name' => 'Rezervasyonlar', 'singular_name' => 'Rezervasyon', 'add_new_item' => 'Yeni Rezervasyon', 'all_items' => 'Tüm Rezervasyonlar', 'edit_item' => 'Rezervasyonu Düzenle' ),
		'public' => false, 'show_ui' => true, 'supports' => array( 'title' ), 'menu_icon' => 'dashicons-calendar-alt', 'menu_position' => 20,
	) );

	register_taxonomy( 'goal', array( 'trainer', 'program' ), array(
		'labels' => array( 'name' => 'Hedefler', 'singular_name' => 'Hedef', 'menu_name' => 'Hedefler' ),
		'public' => true, 'hierarchical' => true, 'show_in_rest' => true, 'rewrite' => array( 'slug' => 'hedef' ),
	) );
	register_taxonomy( 'program_type', array( 'program' ), array(
		'labels' => array( 'name' => 'Antrenman Türleri', 'singular_name' => 'Antrenman Türü' ),
		'public' => true, 'hierarchical' => true, 'show_in_rest' => true, 'rewrite' => array( 'slug' => 'antrenman-turu' ),
	) );
	register_taxonomy( 'facility_group', array( 'facility' ), array(
		'labels' => array( 'name' => 'Olanak Grupları', 'singular_name' => 'Olanak Grubu' ),
		'public' => false, 'show_ui' => true, 'hierarchical' => true, 'show_in_rest' => true,
	) );

	add_image_size( 'atlas-card', 640, 480, true );
	add_image_size( 'atlas-portrait', 600, 720, true );
}

/* ---------------------------------------------------------------- Alan tanımları */
function atlas_fields( $type ) {
	$days = atlas_day_names();
	switch ( $type ) {
		case 'trainer':
			$f = array(
				array( 'key' => 'legal_name', 'label' => 'Resmi ad-soyad', 'type' => 'text' ),
				array( 'key' => 'title', 'label' => 'Unvan', 'type' => 'text' ),
				array( 'key' => 'expertise', 'label' => 'Uzmanlık alanları (virgülle)', 'type' => 'text' ),
				array( 'key' => 'experience', 'label' => 'Deneyim (yıl)', 'type' => 'number' ),
				array( 'key' => 'price', 'label' => 'Seans ücreti (₺ / 60 dk)', 'type' => 'number' ),
				array( 'key' => 'level', 'label' => 'Çalıştığı seviye', 'type' => 'select', 'options' => array( 'tum' => 'Tüm seviyeler', 'baslangic' => 'Başlangıç', 'orta' => 'Orta', 'ileri' => 'İleri' ) ),
				array( 'key' => 'education', 'label' => 'Eğitim (satır başına bir kayıt)', 'type' => 'textarea' ),
				array( 'key' => 'certificates', 'label' => 'Sertifika ve belgeler (satır: Belge | Kurum | Yıl)', 'type' => 'textarea' ),
				array( 'key' => 'languages', 'label' => 'Diller', 'type' => 'text' ),
				array( 'key' => 'email', 'label' => 'E-posta', 'type' => 'text' ),
				array( 'key' => 'phone', 'label' => 'Telefon', 'type' => 'text' ),
			);
			foreach ( $days as $n => $d ) {
				$f[] = array( 'key' => 'av_' . $n, 'label' => $d . ' çalışma saatleri (örn. 09:00-17:00, boş = kapalı)', 'type' => 'text' );
			}
			return $f;
		case 'program':
			return array(
				array( 'key' => 'trainers', 'label' => 'Eğitmen(ler)', 'type' => 'cpt_multi', 'post_type' => 'trainer' ),
				array( 'key' => 'price', 'label' => 'Seans ücreti (₺)', 'type' => 'number' ),
				array( 'key' => 'duration', 'label' => 'Süre (dakika)', 'type' => 'number' ),
				array( 'key' => 'capacity', 'label' => 'Kontenjan (grup için)', 'type' => 'number' ),
				array( 'key' => 'level', 'label' => 'Seviye', 'type' => 'text' ),
				array( 'key' => 'schedule', 'label' => 'Gün ve saatler (satır: "Pazartesi 19:00")', 'type' => 'textarea' ),
				array( 'key' => 'scope', 'label' => 'Kapsam (satır başına bir madde)', 'type' => 'textarea' ),
				array( 'key' => 'content', 'label' => 'Eğitim içeriği (satır başına bir madde)', 'type' => 'textarea' ),
			);
		case 'pt_package':
			return array(
				array( 'key' => 'sessions', 'label' => 'Seans sayısı', 'type' => 'number' ),
				array( 'key' => 'price', 'label' => 'Paket toplam ücreti (₺)', 'type' => 'number' ),
				array( 'key' => 'validity', 'label' => 'Geçerlilik (gün)', 'type' => 'number' ),
				array( 'key' => 'features', 'label' => 'Özellikler (satır başına bir madde)', 'type' => 'textarea' ),
				array( 'key' => 'popular', 'label' => 'Popüler olarak işaretle', 'type' => 'checkbox' ),
			);
		case 'hall':
			return array(
				array( 'key' => 'capacity', 'label' => 'Kapasite (kişi)', 'type' => 'number' ),
				array( 'key' => 'area', 'label' => 'Alan (m²)', 'type' => 'number' ),
				array( 'key' => 'price', 'label' => 'Saatlik kira (₺)', 'type' => 'number' ),
				array( 'key' => 'open', 'label' => 'Çalışma saatleri (örn. 08:00-22:00)', 'type' => 'text' ),
				array( 'key' => 'features', 'label' => 'Donanım ve özellikler (satır başına bir madde)', 'type' => 'textarea' ),
				array( 'key' => 'gallery', 'label' => 'Galeri görsel ID’leri (virgülle)', 'type' => 'text' ),
			);
		case 'facility':
			return array(
				array( 'key' => 'icon', 'label' => 'Simge', 'type' => 'select', 'options' => array( 'locker' => 'Dolap/Soyunma', 'shower' => 'Duş', 'parking' => 'Otopark', 'cafe' => 'Kafe' ) ),
				array( 'key' => 'hours', 'label' => 'Çalışma saatleri', 'type' => 'text' ),
				array( 'key' => 'details', 'label' => 'Ayrıntılar (satır başına bir madde)', 'type' => 'textarea' ),
			);
		case 'membership_plan':
			return array(
				array( 'key' => 'price', 'label' => 'Ücret (₺)', 'type' => 'number' ),
				array( 'key' => 'months', 'label' => 'Süre (ay)', 'type' => 'number' ),
				array( 'key' => 'features', 'label' => 'Özellikler (satır başına bir madde)', 'type' => 'textarea' ),
				array( 'key' => 'popular', 'label' => 'Popüler olarak işaretle', 'type' => 'checkbox' ),
			);
	}
	return array();
}

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'trainer' => 'Antrenör Bilgileri', 'program' => 'Program Bilgileri', 'pt_package' => 'Paket Bilgileri', 'hall' => 'Salon Bilgileri', 'facility' => 'Olanak Bilgileri', 'membership_plan' => 'Plan Bilgileri' ) as $t => $title ) {
		add_meta_box( 'atlas_' . $t, $title, function ( $post ) use ( $t ) { atlas_render_fields( $post, atlas_fields( $t ) ); }, $t, 'normal', 'high' );
	}
	add_meta_box( 'atlas_reservation', 'Rezervasyon Ayrıntıları', 'atlas_render_reservation_box', 'reservation', 'normal', 'high' );
} );

function atlas_render_fields( $post, $fields ) {
	wp_nonce_field( 'atlas_save', 'atlas_nonce' );
	echo '<table class="form-table" role="presentation">';
	foreach ( $fields as $f ) {
		$v   = get_post_meta( $post->ID, '_atlas_' . $f['key'], true );
		$id  = 'atlas_f_' . $f['key'];
		$nm  = 'atlas[' . $f['key'] . ']';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label></th><td>';
		switch ( $f['type'] ) {
			case 'textarea':
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '">' . esc_textarea( $v ) . '</textarea>';
				break;
			case 'number':
				echo '<input type="number" step="any" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '" value="' . esc_attr( $v ) . '">';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '">';
				foreach ( $f['options'] as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $v, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
				echo '</select>';
				break;
			case 'checkbox':
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '" value="1"' . checked( $v, '1', false ) . '>';
				break;
			case 'cpt_multi':
				$sel   = is_array( $v ) ? array_map( 'intval', $v ) : array();
				$posts = get_posts( array( 'post_type' => $f['post_type'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
				echo '<select multiple size="6" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '[]">';
				foreach ( $posts as $p ) { echo '<option value="' . (int) $p->ID . '"' . selected( in_array( $p->ID, $sel, true ), true, false ) . '>' . esc_html( $p->post_title ) . '</option>'; }
				echo '</select>';
				break;
			default:
				echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['atlas_nonce'] ) || ! wp_verify_nonce( $_POST['atlas_nonce'], 'atlas_save' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$in = isset( $_POST['atlas'] ) ? wp_unslash( $_POST['atlas'] ) : array();
	if ( $post->post_type === 'reservation' ) { $fields = atlas_reservation_fields(); } else { $fields = atlas_fields( $post->post_type ); }
	foreach ( $fields as $f ) {
		$k   = $f['key'];
		$raw = isset( $in[ $k ] ) ? $in[ $k ] : '';
		switch ( $f['type'] ) {
			case 'number':    $val = ( $raw === '' ) ? '' : (float) $raw; break;
			case 'textarea':  $val = sanitize_textarea_field( $raw ); break;
			case 'checkbox':  $val = $raw ? '1' : '0'; break;
			case 'cpt_multi': $val = is_array( $raw ) ? array_map( 'intval', $raw ) : array(); break;
			default:          $val = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, '_atlas_' . $k, $val );
	}
}, 10, 2 );

/* ---------------------------------------------------------------- Rezervasyon yönetimi */
function atlas_reservation_fields() {
	return array(
		array( 'key' => 'res_type', 'label' => 'Tür', 'type' => 'select', 'options' => array( 'pt' => 'Bireysel PT', 'group' => 'Grup dersi', 'hall' => 'Salon kiralama' ) ),
		array( 'key' => 'target_id', 'label' => 'Hedef (antrenör/program/salon) ID', 'type' => 'number' ),
		array( 'key' => 'date', 'label' => 'Tarih (YYYY-AA-GG)', 'type' => 'text' ),
		array( 'key' => 'time', 'label' => 'Başlangıç saati (SS:DD)', 'type' => 'text' ),
		array( 'key' => 'end', 'label' => 'Bitiş saati (SS:DD)', 'type' => 'text' ),
		array( 'key' => 'name', 'label' => 'Ad soyad', 'type' => 'text' ),
		array( 'key' => 'email', 'label' => 'E-posta', 'type' => 'text' ),
		array( 'key' => 'phone', 'label' => 'Telefon', 'type' => 'text' ),
		array( 'key' => 'note', 'label' => 'Not', 'type' => 'textarea' ),
		array( 'key' => 'status', 'label' => 'Durum', 'type' => 'select', 'options' => array( 'beklemede' => 'Beklemede', 'onaylandi' => 'Onaylandı', 'iptal' => 'İptal' ) ),
	);
}
function atlas_render_reservation_box( $post ) { atlas_render_fields( $post, atlas_reservation_fields() ); }

add_filter( 'manage_reservation_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Referans', 'atlas_when' => 'Tarih / Saat', 'atlas_type' => 'Tür', 'atlas_target' => 'Hedef', 'atlas_who' => 'Müşteri', 'atlas_status' => 'Durum' );
} );
add_action( 'manage_reservation_posts_custom_column', function ( $col, $id ) {
	$types = array( 'pt' => 'Bireysel PT', 'group' => 'Grup dersi', 'hall' => 'Salon kiralama' );
	switch ( $col ) {
		case 'atlas_when':   echo esc_html( atlas_meta( $id, 'date' ) . ' ' . atlas_meta( $id, 'time' ) . '–' . atlas_meta( $id, 'end' ) ); break;
		case 'atlas_type':   echo esc_html( $types[ atlas_meta( $id, 'res_type' ) ] ?? '' ); break;
		case 'atlas_target': echo esc_html( get_the_title( (int) atlas_meta( $id, 'target_id' ) ) ); break;
		case 'atlas_who':    echo esc_html( atlas_meta( $id, 'name' ) . ' · ' . atlas_meta( $id, 'phone' ) ); break;
		case 'atlas_status':
			$s = atlas_meta( $id, 'status', 'beklemede' );
			echo '<strong>' . esc_html( array( 'beklemede' => 'Beklemede', 'onaylandi' => 'Onaylandı', 'iptal' => 'İptal' )[ $s ] ?? $s ) . '</strong>';
			break;
	}
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( $post->post_type !== 'reservation' ) { return $a; }
	foreach ( array( 'onaylandi' => 'Onayla', 'iptal' => 'İptal et' ) as $s => $l ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=atlas_res_status&id=' . $post->ID . '&s=' . $s ), 'atlas_res_' . $post->ID );
		$a[ 'atlas_' . $s ] = '<a href="' . esc_url( $url ) . '">' . esc_html( $l ) . '</a>';
	}
	return $a;
}, 10, 2 );
add_action( 'admin_post_atlas_res_status', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	if ( ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'atlas_res_' . $id ) ) { wp_die( 'Yetkisiz işlem.' ); }
	$s = in_array( $_GET['s'] ?? '', array( 'onaylandi', 'iptal' ), true ) ? $_GET['s'] : 'beklemede';
	update_post_meta( $id, '_atlas_status', $s );
	$mail = atlas_meta( $id, 'email' );
	if ( $mail ) {
		wp_mail( $mail, 'Atlas Spor rezervasyon durumunuz: ' . ( $s === 'onaylandi' ? 'Onaylandı' : 'İptal edildi' ), "Rezervasyon referansınız: RZV-" . str_pad( $id, 5, '0', STR_PAD_LEFT ) . "\nTarih: " . atlas_meta( $id, 'date' ) . ' ' . atlas_meta( $id, 'time' ) );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=reservation' ) );
	exit;
} );

/* ---------------------------------------------------------------- Üye rolü */
function atlas_register_member_role() {
	add_role( 'atlas_member', 'Atlas Üyesi', array( 'read' => true ) );
}
add_action( 'init', function () { if ( ! get_role( 'atlas_member' ) ) { atlas_register_member_role(); } } );
