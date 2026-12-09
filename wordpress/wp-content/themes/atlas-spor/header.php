<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b1b2b">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<ul class="skip-links">
	<li><a href="#main">İçeriğe geç</a></li>
	<li><a href="#primary-nav">Ana menüye geç</a></li>
	<li><a href="#site-footer">Alt bilgiye geç</a></li>
</ul>
<div class="topbar">
	<div class="wrap topbar__in">
		<p>Nilüfer / Bursa &nbsp;·&nbsp; Hafta içi 06:30–23:00 · Hafta sonu 08:00–21:00</p>
		<p><a href="tel:+902240000000">0 (224) 000 00 00</a> &nbsp;·&nbsp; <a href="mailto:info@atlasspor.example">info@atlasspor.example</a></p>
	</div>
</div>
<header class="site-header" role="banner">
	<div class="wrap site-header__in">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php bloginfo( 'name' ); ?> — Ana sayfa">
			<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false" class="brand__mark"><rect width="48" height="48" rx="12" fill="#c6f432"/><path d="M8 34 24 9l16 25h-6.2L24 18.6 14.2 34H8zm10 0 6-9.5 6 9.5h-4.6L24 30.3 22.6 34H18z" fill="#0b1b2b"/></svg>
			<span class="brand__text"><strong>ATLAS</strong> SPOR</span>
		</a>
		<button type="button" class="nav-toggle" aria-expanded="false" aria-controls="primary-nav"><span class="nav-toggle__bars" aria-hidden="true"></span><span class="screen-reader-text">Menü</span></button>
		<nav id="primary-nav" class="primary-nav" aria-label="Ana menü">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'depth' => 3, 'fallback_cb' => false ) ); ?>
		</nav>
		<div class="site-header__actions">
			<?php if ( is_user_logged_in() ) : ?>
				<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( atlas_page_url( 'panel' ) ); ?>">Üye Paneli</a>
			<?php else : ?>
				<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( atlas_page_url( 'login' ) ); ?>">Giriş</a>
			<?php endif; ?>
			<a class="btn btn--sm" href="<?php echo esc_url( atlas_page_url( 'booking' ) ); ?>">Randevu Al</a>
		</div>
	</div>
</header>
<main id="main" tabindex="-1">
