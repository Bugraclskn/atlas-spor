<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'ATLAS_THEME_VER', '1.0.3' );

/* Eklenti etkin değilse tema kırılmasın */
if ( ! function_exists( 'atlas_page_url' ) ) { function atlas_page_url( $key ) { return home_url( '/' ); } }
if ( ! function_exists( 'atlas_meta' ) ) { function atlas_meta( $id, $key, $default = '' ) { return $default; } }
if ( ! function_exists( 'atlas_lines' ) ) { function atlas_lines( $t ) { return array(); } }
if ( ! function_exists( 'atlas_money' ) ) { function atlas_money( $n ) { return $n . ' ₺'; } }
if ( ! function_exists( 'atlas_icon' ) ) { function atlas_icon( $n ) { return ''; } }

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'atlas-spor', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 60, 'width' => 220, 'flex-width' => true ) );
	register_nav_menus( array( 'primary' => 'Ana Menü (3 seviyeli)', 'footer' => 'Alt Menü' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'atlas-theme', get_template_directory_uri() . '/assets/theme.css', array( 'atlas-spor' ), ATLAS_THEME_VER );
	wp_enqueue_script( 'atlas-theme', get_template_directory_uri() . '/assets/theme.js', array(), ATLAS_THEME_VER, true );
	wp_localize_script( 'atlas-theme', 'ATLAS_A11Y_NAV', array(
		'home'     => home_url( '/' ),
		'booking'  => atlas_page_url( 'booking' ),
		'trainers' => atlas_page_url( 'trainers' ),
		'halls'    => atlas_page_url( 'halls' ),
		'plans'    => atlas_page_url( 'plans' ),
		'panel'    => atlas_page_url( 'panel' ),
		'lab'      => atlas_page_url( 'lab' ),
		'matcher'  => atlas_page_url( 'matcher' ),
		'tools'    => atlas_page_url( 'tools' ),
	) );
}, 20 );

/* Erişilebilirlik ayarlarını sayfa çizilmeden uygula (titreme olmasın) */
add_action( 'wp_head', function () { ?>
<script>try{var s=JSON.parse(localStorage.getItem('atlasA11y')||'{}'),h=document.documentElement;['contrast','gray','links','readable','spacing','nomotion','cursor','dark'].forEach(function(k){if(s[k])h.classList.add('a11y-'+k)});if(s.size){h.style.fontSize=(100+s.size*12.5)+'%'}}catch(e){}</script>
<?php }, 1 );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

add_filter( 'language_attributes', function ( $o ) { return $o; } );

/* Menü: ek sınıflar ve yedek menü */
add_filter( 'nav_menu_link_attributes', function ( $atts, $item, $args, $depth ) {
	if ( $args->theme_location === 'primary' && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) { $atts['aria-haspopup'] = 'true'; }
	return $atts;
}, 10, 4 );

function atlas_breadcrumbs() {
	$crumbs = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Ana Sayfa</a>' );
	if ( is_page() ) {
		$anc = array_reverse( get_post_ancestors( get_the_ID() ) );
		foreach ( $anc as $a ) { $crumbs[] = '<a href="' . esc_url( get_permalink( $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a>'; }
	} elseif ( is_singular( 'trainer' ) ) {
		$crumbs[] = '<a href="' . esc_url( atlas_page_url( 'trainers' ) ) . '">Antrenörler</a>';
	} elseif ( is_singular( 'hall' ) ) {
		$crumbs[] = '<a href="' . esc_url( atlas_page_url( 'halls' ) ) . '">Salonlar</a>';
	} elseif ( is_singular( 'program' ) ) {
		$crumbs[] = '<a href="' . esc_url( atlas_page_url( 'pt' ) ) . '">PT Eğitmenleri</a>';
	} elseif ( is_tax() ) {
		$tax = get_taxonomy( get_queried_object()->taxonomy ?? '' );
		$crumbs[] = '<span>' . esc_html( $tax ? $tax->labels->name : 'Kategori' ) . '</span>';
	}
	$crumbs[] = '<span aria-current="page">' . esc_html( is_tax() ? single_term_title( '', false ) : ( is_search() ? 'Arama sonuçları' : ( is_404() ? 'Sayfa bulunamadı' : get_the_title() ) ) ) . '</span>';
	return '<nav class="breadcrumbs" aria-label="Sayfa yolu"><ol><li>' . implode( '</li><li>', $crumbs ) . '</li></ol></nav>';
}

function atlas_page_hero( $title, $kicker = '', $sub = '' ) {
	echo '<header class="page-hero"><div class="wrap">' . atlas_breadcrumbs();
	if ( $kicker ) { echo '<p class="kicker">' . esc_html( $kicker ) . '</p>'; }
	echo '<h1>' . esc_html( $title ) . '</h1>';
	if ( $sub ) { echo '<p class="page-hero__sub">' . esc_html( $sub ) . '</p>'; }
	echo '</div></header>';
}

/* Alt sayfa gezinmesi: kardeş/alt sayfalar */
function atlas_subnav() {
	if ( ! is_page() ) { return; }
	$id   = get_the_ID();
	$root = array_reverse( get_post_ancestors( $id ) );
	$root = $root ? $root[0] : $id;
	$pages = get_pages( array( 'child_of' => $root, 'sort_column' => 'menu_order,post_title', 'parent' => -1 ) );
	if ( ! $pages ) { return; }
	echo '<nav class="subnav" aria-label="Bu bölümdeki sayfalar"><h2>' . esc_html( get_the_title( $root ) ) . '</h2><ul>';
	$tree = function ( $parent ) use ( &$tree, $pages, $id ) {
		$out = '';
		foreach ( $pages as $p ) {
			if ( (int) $p->post_parent !== (int) $parent ) { continue; }
			$cur = (int) $p->ID === (int) $id;
			$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '>' . esc_html( $p->post_title ) . '</a>';
			$sub = $tree( $p->ID );
			if ( $sub ) { $out .= '<ul>' . $sub . '</ul>'; }
			$out .= '</li>';
		}
		return $out;
	};
	echo $tree( $root ) . '</ul></nav>';
}

add_filter( 'excerpt_length', function () { return 24; } );
add_filter( 'excerpt_more', function () { return '…'; } );

/* Erişilebilirlik araç çubuğu */
add_action( 'wp_footer', function () { ?>
<div class="a11y" id="a11y">
	<button type="button" class="a11y__toggle" aria-expanded="false" aria-controls="a11y-panel">
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm9 7h-6v13h-2v-6h-2v6H9V9H3V7h18v2z"/></svg>
		<span>Erişilebilirlik</span>
	</button>
	<div class="a11y__panel" id="a11y-panel" role="region" aria-label="Erişilebilirlik ayarları" hidden>
		<h2>Erişilebilirlik Ayarları</h2>
		<div class="a11y__row">
			<span id="a11y-size-l">Yazı boyutu</span>
			<div role="group" aria-labelledby="a11y-size-l">
				<button type="button" data-a11y="size-" aria-label="Yazıyı küçült">A−</button>
				<button type="button" data-a11y="size+" aria-label="Yazıyı büyüt">A+</button>
			</div>
		</div>
		<div class="a11y__grid">
			<button type="button" data-a11y="contrast" aria-pressed="false">Yüksek kontrast</button>
			<button type="button" data-a11y="dark" aria-pressed="false">Koyu tema</button>
			<button type="button" data-a11y="gray" aria-pressed="false">Gri tonlama</button>
			<button type="button" data-a11y="links" aria-pressed="false">Bağlantıları vurgula</button>
			<button type="button" data-a11y="readable" aria-pressed="false">Okunaklı yazı tipi</button>
			<button type="button" data-a11y="spacing" aria-pressed="false">Satır ve harf aralığı</button>
			<button type="button" data-a11y="nomotion" aria-pressed="false">Animasyonları durdur</button>
			<button type="button" data-a11y="cursor" aria-pressed="false">Büyük imleç</button>
			<button type="button" data-a11y="speak" aria-pressed="false">Sayfayı sesli oku</button>
			<button type="button" data-a11y="voice" aria-pressed="false">Sesli komut</button>
		</div>
		<p class="a11y__status" id="a11y-status" aria-live="polite" hidden></p>
		<div class="a11y__foot">
			<button type="button" data-a11y="reset">Sıfırla</button>
			<a href="<?php echo esc_url( atlas_page_url( 'a11y' ) ); ?>">Erişilebilirlik beyanı</a>
		</div>
	</div>
</div>
<?php } );
