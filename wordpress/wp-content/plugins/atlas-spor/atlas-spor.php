<?php
/**
 * Plugin Name: Atlas Spor Çekirdek
 * Description: Atlas Spor Kompleksi için PT eğitmenleri, antrenörler, salon kiralama, tesis olanakları, online randevu/rezervasyon, üyelik işlemleri ve farklılık araçları (akıllı eşleştirme + sağlık hesaplayıcıları).
 * Version: 1.0.0
 * Author: Atlas Spor
 * Text Domain: atlas-spor
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'ATLAS_VER', '1.0.2' );
define( 'ATLAS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATLAS_URL', plugin_dir_url( __FILE__ ) );

require_once ATLAS_DIR . 'includes/helpers.php';
require_once ATLAS_DIR . 'includes/cpt.php';
require_once ATLAS_DIR . 'includes/slots.php';
require_once ATLAS_DIR . 'includes/booking.php';
require_once ATLAS_DIR . 'includes/shortcodes.php';
require_once ATLAS_DIR . 'includes/membership.php';
require_once ATLAS_DIR . 'includes/innovations.php';

register_activation_hook( __FILE__, function () {
	atlas_register_cpts();
	atlas_register_member_role();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'atlas-spor', ATLAS_URL . 'assets/atlas.css', array(), ATLAS_VER );
	wp_enqueue_script( 'atlas-spor', ATLAS_URL . 'assets/atlas.js', array(), ATLAS_VER, true );
	wp_localize_script( 'atlas-spor', 'ATLAS', array(
		'rest'       => esc_url_raw( rest_url( 'atlas/v1/' ) ),
		'nonce'      => wp_create_nonce( 'atlas_reserve' ),
		'restNonce'  => wp_create_nonce( 'wp_rest' ),
		'bookingUrl' => atlas_page_url( 'booking' ),
		'packagesUrl' => atlas_page_url( 'packages' ),
		'trainers'   => atlas_matcher_data(),
		'user'       => atlas_current_user_prefill(),
		'i18n'       => array(
			'loading' => 'Yükleniyor…',
			'noSlots' => 'Bu tarihte uygun saat bulunmuyor.',
			'full'    => 'Dolu',
			'left'    => 'kontenjan',
			'pickSlot'=> 'Lütfen bir saat seçin.',
			'error'   => 'Bir hata oluştu, lütfen tekrar deneyin.',
		),
	) );
} );
