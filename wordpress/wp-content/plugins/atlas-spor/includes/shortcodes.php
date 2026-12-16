<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function atlas_book_link( $type, $id, $extra = array() ) {
	return esc_url( add_query_arg( array_merge( array( 'type' => $type, 'target' => $id ), $extra ), atlas_page_url( 'booking' ) ) . '#atlas-booking' );
}

function atlas_trainer_goals( $id ) {
	$t = wp_get_post_terms( $id, 'goal', array( 'fields' => 'slugs' ) );
	return is_wp_error( $t ) ? array() : $t;
}

function atlas_card_trainer( $t ) {
	$id  = $t->ID;
	$exp = atlas_meta( $id, 'experience' );
	ob_start(); ?>
	<article class="atlas-card atlas-card--trainer">
		<a class="atlas-card__img" href="<?php echo esc_url( get_permalink( $id ) ); ?>" tabindex="-1" aria-hidden="true"><?php echo atlas_thumb( $id, 'atlas-portrait', array( 'alt' => '', 'loading' => 'lazy' ) ); ?></a>
		<div class="atlas-card__body">
			<p class="atlas-eyebrow"><?php echo esc_html( atlas_meta( $id, 'title' ) ); ?></p>
			<h3><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( $t->post_title ); ?></a></h3>
			<ul class="atlas-tags" aria-label="Uzmanlık alanları">
				<?php foreach ( array_slice( array_map( 'trim', explode( ',', atlas_meta( $id, 'expertise' ) ) ), 0, 3 ) as $x ) { if ( $x ) { echo '<li>' . esc_html( $x ) . '</li>'; } } ?>
			</ul>
			<p class="atlas-meta"><?php if ( $exp ) { echo '<span>' . (int) $exp . ' yıl deneyim</span>'; } ?> <span><?php echo esc_html( atlas_money( atlas_meta( $id, 'price', 0 ) ) ); ?> / seans</span></p>
			<div class="atlas-card__actions">
				<a class="atlas-btn atlas-btn--sm" href="<?php echo atlas_book_link( 'pt', $id ); ?>">Randevu Al</a>
				<a class="atlas-btn atlas-btn--ghost atlas-btn--sm" href="<?php echo esc_url( get_permalink( $id ) ); ?>">Profil &amp; Takvim</a>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

add_shortcode( 'atlas_trainers', function ( $a ) {
	$a = shortcode_atts( array( 'count' => -1, 'goal' => '' ), $a );
	$args = array( 'post_type' => 'trainer', 'numberposts' => (int) $a['count'], 'orderby' => 'menu_order title', 'order' => 'ASC' );
	if ( $a['goal'] ) { $args['tax_query'] = array( array( 'taxonomy' => 'goal', 'field' => 'slug', 'terms' => $a['goal'] ) ); }
	$out = '<div class="atlas-grid atlas-grid--trainers">';
	foreach ( get_posts( $args ) as $t ) { $out .= atlas_card_trainer( $t ); }
	return $out . '</div>';
} );

add_shortcode( 'atlas_programs', function ( $a ) {
	$a = shortcode_atts( array( 'type' => 'bireysel', 'count' => -1 ), $a );
	$ps = get_posts( array( 'post_type' => 'program', 'numberposts' => (int) $a['count'], 'orderby' => 'title', 'order' => 'ASC',
		'tax_query' => array( array( 'taxonomy' => 'program_type', 'field' => 'slug', 'terms' => $a['type'] ) ) ) );
	$out = '<div class="atlas-grid atlas-grid--3">';
	foreach ( $ps as $p ) {
		$tr = (array) atlas_meta( $p->ID, 'trainers', array() );
		$names = array_map( 'get_the_title', $tr );
		$out .= '<article class="atlas-card"><a class="atlas-card__img" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">' . atlas_thumb( $p->ID, 'atlas-card', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</a><div class="atlas-card__body">';
		$out .= '<p class="atlas-eyebrow">' . esc_html( atlas_meta( $p->ID, 'duration', 60 ) ) . ' dk · ' . esc_html( atlas_meta( $p->ID, 'level', 'Tüm seviyeler' ) ) . '</p>';
		$out .= '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></h3><p>' . esc_html( wp_trim_words( $p->post_excerpt ?: wp_strip_all_tags( $p->post_content ), 22 ) ) . '</p>';
		if ( $names ) { $out .= '<p class="atlas-meta"><span>Eğitmen: ' . esc_html( implode( ', ', $names ) ) . '</span></p>'; }
		$out .= '<p class="atlas-price">' . esc_html( atlas_money( atlas_meta( $p->ID, 'price', 0 ) ) ) . ' <small>/ seans</small></p>';
		$out .= '<div class="atlas-card__actions">';
		$out .= ( $a['type'] === 'grup' ) ? '<a class="atlas-btn atlas-btn--sm" href="' . atlas_book_link( 'group', $p->ID ) . '">Derse Katıl</a>' : '<a class="atlas-btn atlas-btn--sm" href="' . atlas_page_url( 'trainer-pick' ) . '">Antrenör Seç</a>';
		$out .= '<a class="atlas-btn atlas-btn--ghost atlas-btn--sm" href="' . esc_url( get_permalink( $p ) ) . '">Ayrıntılar</a></div></div></article>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_packages', function () {
	$ps = get_posts( array( 'post_type' => 'pt_package', 'numberposts' => -1, 'meta_key' => '_atlas_sessions', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	$out = '<div class="atlas-grid atlas-grid--4">';
	foreach ( $ps as $p ) {
		$s = max( 1, (int) atlas_meta( $p->ID, 'sessions', 1 ) ); $pr = (float) atlas_meta( $p->ID, 'price', 0 );
		$out .= '<article class="atlas-price-card' . ( atlas_meta( $p->ID, 'popular' ) === '1' ? ' is-popular' : '' ) . '">';
		if ( atlas_meta( $p->ID, 'popular' ) === '1' ) { $out .= '<span class="atlas-badge">En Çok Tercih Edilen</span>'; }
		$out .= '<h3>' . esc_html( $p->post_title ) . '</h3><p class="atlas-price-big">' . esc_html( atlas_money( $pr ) ) . '</p>';
		$out .= '<p class="atlas-meta"><span>' . $s . ' seans</span><span>Seans başı ' . esc_html( atlas_money( $pr / $s ) ) . '</span><span>' . (int) atlas_meta( $p->ID, 'validity', 60 ) . ' gün geçerli</span></p><ul class="atlas-list">';
		foreach ( atlas_lines( atlas_meta( $p->ID, 'features' ) ) as $l ) { $out .= '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul><a class="atlas-btn" href="' . esc_url( atlas_page_url( 'trainer-pick' ) ) . '">Antrenörünü Seç</a></article>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_session_prices', function () {
	$ts = get_posts( array( 'post_type' => 'trainer', 'numberposts' => -1, 'meta_key' => '_atlas_price', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	$out = '<div class="atlas-table-wrap"><table class="atlas-table"><caption>Antrenör bazlı seans ücretleri (60 dakika)</caption><thead><tr><th scope="col">Antrenör</th><th scope="col">Uzmanlık</th><th scope="col">Seans ücreti</th><th scope="col"><span class="screen-reader-text">İşlem</span></th></tr></thead><tbody>';
	foreach ( $ts as $t ) {
		$out .= '<tr><th scope="row"><a href="' . esc_url( get_permalink( $t ) ) . '">' . esc_html( $t->post_title ) . '</a></th><td>' . esc_html( atlas_meta( $t->ID, 'expertise' ) ) . '</td><td>' . esc_html( atlas_money( atlas_meta( $t->ID, 'price', 0 ) ) ) . '</td><td><a class="atlas-btn atlas-btn--sm" href="' . atlas_book_link( 'pt', $t->ID ) . '">Randevu</a></td></tr>';
	}
	return $out . '</tbody></table></div>';
} );

add_shortcode( 'atlas_training_details', function () {
	$ps = get_posts( array( 'post_type' => 'program', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$out = '<div class="atlas-accordion">';
	foreach ( $ps as $p ) {
		$types = wp_get_post_terms( $p->ID, 'program_type', array( 'fields' => 'names' ) );
		$out .= '<details class="atlas-acc"><summary><span>' . esc_html( $p->post_title ) . '</span><em>' . esc_html( implode( ', ', $types ) ) . ' · ' . (int) atlas_meta( $p->ID, 'duration', 60 ) . ' dk</em></summary><div class="atlas-acc__body">';
		$out .= '<div class="atlas-cols-3"><div><h4>Kapsam</h4><ul class="atlas-list">';
		foreach ( atlas_lines( atlas_meta( $p->ID, 'scope' ) ) as $l ) { $out .= '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul></div><div><h4>İçerik</h4><ul class="atlas-list">';
		foreach ( atlas_lines( atlas_meta( $p->ID, 'content' ) ) as $l ) { $out .= '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul></div><div><h4>Günler &amp; Saatler</h4><ul class="atlas-list">';
		$sch = atlas_lines( atlas_meta( $p->ID, 'schedule' ) );
		if ( ! $sch ) { $out .= '<li>' . atlas_icon( 'clock' ) . 'Antrenör takvimine göre, randevu ile</li>'; }
		foreach ( $sch as $l ) { $out .= '<li>' . atlas_icon( 'clock' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul></div></div><p><a class="atlas-btn atlas-btn--sm" href="' . esc_url( get_permalink( $p ) ) . '">Program sayfası</a></p></div></details>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_trainer_picker', function () {
	$ts = get_posts( array( 'post_type' => 'trainer', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$goals = atlas_goal_label_list();
	ob_start(); ?>
	<div class="atlas-picker" id="atlas-picker">
		<form class="atlas-picker__filters" aria-label="Antrenör filtreleri" onsubmit="return false">
			<div class="atlas-field"><label for="pk-goal">Hedefiniz</label><select id="pk-goal"><option value="">Tümü</option><?php foreach ( $goals as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select></div>
			<div class="atlas-field"><label for="pk-level">Seviyeniz</label><select id="pk-level"><option value="">Tümü</option><option value="baslangic">Başlangıç</option><option value="orta">Orta</option><option value="ileri">İleri</option></select></div>
			<div class="atlas-field"><label for="pk-price">En yüksek seans ücreti</label><select id="pk-price"><option value="">Sınırsız</option><option value="600">600 ₺</option><option value="800">800 ₺</option><option value="1000">1.000 ₺</option></select></div>
			<div class="atlas-field"><label for="pk-sort">Sıralama</label><select id="pk-sort"><option value="name">İsme göre</option><option value="price">Ücret (artan)</option><option value="exp">Deneyim (çok→az)</option></select></div>
		</form>
		<p class="atlas-picker__count" aria-live="polite"></p>
		<div class="atlas-grid atlas-grid--trainers" id="pk-list">
			<?php foreach ( $ts as $t ) :
				$goal = implode( ' ', atlas_trainer_goals( $t->ID ) ); ?>
				<div class="atlas-pick-item" data-goals="<?php echo esc_attr( $goal ); ?>" data-level="<?php echo esc_attr( atlas_meta( $t->ID, 'level', 'tum' ) ); ?>" data-price="<?php echo (int) atlas_meta( $t->ID, 'price', 0 ); ?>" data-exp="<?php echo (int) atlas_meta( $t->ID, 'experience', 0 ); ?>" data-name="<?php echo esc_attr( $t->post_title ); ?>">
					<?php echo atlas_card_trainer( $t ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'atlas_halls', function () {
	$hs = get_posts( array( 'post_type' => 'hall', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$out = '<div class="atlas-grid atlas-grid--2">';
	foreach ( $hs as $h ) {
		$load = atlas_hall_load_today( $h->ID );
		$out .= '<article class="atlas-card atlas-card--hall"><a class="atlas-card__img" href="' . esc_url( get_permalink( $h ) ) . '" tabindex="-1" aria-hidden="true">' . atlas_thumb( $h->ID, 'atlas-card', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</a><div class="atlas-card__body">';
		$out .= '<p class="atlas-eyebrow">' . (int) atlas_meta( $h->ID, 'area' ) . ' m² · ' . (int) atlas_meta( $h->ID, 'capacity' ) . ' kişi</p><h3><a href="' . esc_url( get_permalink( $h ) ) . '">' . esc_html( $h->post_title ) . '</a></h3>';
		$out .= '<p>' . esc_html( wp_trim_words( $h->post_excerpt ?: wp_strip_all_tags( $h->post_content ), 24 ) ) . '</p>';
		if ( $load ) { $out .= '<div class="atlas-meter" role="img" aria-label="7 günlük doluluk yüzde ' . (int) $load['pct'] . '"><span style="width:' . (int) $load['pct'] . '%"></span></div><p class="atlas-meta"><span>7 günlük doluluk: %' . (int) $load['pct'] . '</span></p>'; }
		$out .= '<p class="atlas-price">' . esc_html( atlas_money( atlas_meta( $h->ID, 'price', 0 ) ) ) . ' <small>/ saat</small></p>';
		$out .= '<div class="atlas-card__actions"><a class="atlas-btn atlas-btn--sm" href="' . atlas_book_link( 'hall', $h->ID ) . '">Rezervasyon Yap</a><a class="atlas-btn atlas-btn--ghost atlas-btn--sm" href="' . esc_url( get_permalink( $h ) ) . '">Ayrıntılar</a></div></div></article>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_facilities', function ( $a ) {
	$a = shortcode_atts( array( 'group' => '' ), $a );
	$args = array( 'post_type' => 'facility', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' );
	if ( $a['group'] ) { $args['tax_query'] = array( array( 'taxonomy' => 'facility_group', 'field' => 'slug', 'terms' => $a['group'] ) ); }
	$out = '<div class="atlas-grid atlas-grid--2">';
	foreach ( get_posts( $args ) as $f ) {
		$out .= '<article class="atlas-fac"><div class="atlas-fac__icon">' . atlas_icon( atlas_meta( $f->ID, 'icon', 'check' ) ) . '</div><div><h3>' . esc_html( $f->post_title ) . '</h3>';
		if ( $f->post_content ) { $out .= wpautop( wp_kses_post( $f->post_content ) ); }
		if ( atlas_meta( $f->ID, 'hours' ) ) { $out .= '<p class="atlas-meta"><span>' . atlas_icon( 'clock' ) . esc_html( atlas_meta( $f->ID, 'hours' ) ) . '</span></p>'; }
		$out .= '<ul class="atlas-list">';
		foreach ( atlas_lines( atlas_meta( $f->ID, 'details' ) ) as $l ) { $out .= '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul></div></article>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_plans', function () {
	$ps = get_posts( array( 'post_type' => 'membership_plan', 'numberposts' => -1, 'meta_key' => '_atlas_price', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	$out = '<div class="atlas-grid atlas-grid--4">';
	foreach ( $ps as $p ) {
		$pop = atlas_meta( $p->ID, 'popular' ) === '1';
		$out .= '<article class="atlas-price-card' . ( $pop ? ' is-popular' : '' ) . '">' . ( $pop ? '<span class="atlas-badge">Önerilen</span>' : '' );
		$out .= '<h3>' . esc_html( $p->post_title ) . '</h3><p class="atlas-price-big">' . esc_html( atlas_money( atlas_meta( $p->ID, 'price', 0 ) ) ) . '</p><p class="atlas-meta"><span>' . (int) atlas_meta( $p->ID, 'months', 1 ) . ' ay</span></p><ul class="atlas-list">';
		foreach ( atlas_lines( atlas_meta( $p->ID, 'features' ) ) as $l ) { $out .= '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; }
		$out .= '</ul>';
		if ( is_user_logged_in() ) {
			$out .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'atlas_plan', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="atlas_plan_select"><input type="hidden" name="plan" value="' . (int) $p->ID . '"><button class="atlas-btn" type="submit">Planı Seç</button></form>';
		} else {
			$out .= '<a class="atlas-btn" href="' . esc_url( add_query_arg( 'plan', $p->ID, atlas_page_url( 'register' ) ) ) . '">Üye Ol</a>';
		}
		$out .= '</article>';
	}
	return $out . '</div>';
} );

add_shortcode( 'atlas_stats', function () {
	$n = function ( $pt ) { return (int) wp_count_posts( $pt )->publish; };
	$items = array(
		array( $n( 'trainer' ), 'Uzman Antrenör' ),
		array( $n( 'program' ), 'Antrenman Programı' ),
		array( $n( 'hall' ), 'Kiralık Salon' ),
		array( 12, 'Yıllık Deneyim' ),
	);
	$out = '<ul class="atlas-stats">';
	foreach ( $items as $i ) { $out .= '<li><strong data-count="' . (int) $i[0] . '">' . (int) $i[0] . '</strong><span>' . esc_html( $i[1] ) . '</span></li>'; }
	return $out . '</ul>';
} );

add_shortcode( 'atlas_load_widget', function () {
	$hs = get_posts( array( 'post_type' => 'hall', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$out = '<div class="atlas-load"><h3>Salon Doluluğu · Önümüzdeki 7 Gün</h3><ul>';
	foreach ( $hs as $h ) {
		$l = atlas_hall_load_today( $h->ID ); $pct = $l ? (int) $l['pct'] : 0;
		$out .= '<li><span>' . esc_html( $h->post_title ) . '</span><div class="atlas-meter" role="img" aria-label="' . esc_attr( $h->post_title . ' doluluk yüzde ' . $pct ) . '"><span style="width:' . $pct . '%"></span></div><b>%' . $pct . '</b></li>';
	}
	return $out . '</ul></div>';
} );

/* ---------------------------------------------------------------- Farklılık: eşleştirme sihirbazı */
function atlas_matcher_data() {
	static $cache = null;
	if ( $cache !== null ) { return $cache; }
	$cache = array();
	if ( ! post_type_exists( 'trainer' ) ) { return $cache; }
	foreach ( get_posts( array( 'post_type' => 'trainer', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $t ) {
		$time = array( 'sabah' => false, 'ogle' => false, 'aksam' => false );
		for ( $d = 1; $d <= 7; $d++ ) {
			foreach ( atlas_parse_ranges( atlas_meta( $t->ID, 'av_' . $d ) ) as $r ) {
				if ( $r[0] < 12 * 60 ) { $time['sabah'] = true; }
				if ( $r[0] < 17 * 60 && $r[1] > 12 * 60 ) { $time['ogle'] = true; }
				if ( $r[1] > 17 * 60 ) { $time['aksam'] = true; }
			}
		}
		$prog = array();
		foreach ( get_posts( array( 'post_type' => 'program', 'numberposts' => -1 ) ) as $p ) {
			if ( in_array( $t->ID, array_map( 'intval', (array) atlas_meta( $p->ID, 'trainers', array() ) ), true ) ) { $prog[] = array( 'id' => $p->ID, 'name' => $p->post_title, 'type' => has_term( 'grup', 'program_type', $p ) ? 'group' : 'pt', 'url' => get_permalink( $p ) ); }
		}
		$cache[] = array(
			'id' => $t->ID, 'name' => $t->post_title, 'title' => atlas_meta( $t->ID, 'title' ), 'goals' => atlas_trainer_goals( $t->ID ),
			'level' => atlas_meta( $t->ID, 'level', 'tum' ), 'price' => (int) atlas_meta( $t->ID, 'price', 0 ), 'exp' => (int) atlas_meta( $t->ID, 'experience', 0 ),
			'time' => $time, 'url' => get_permalink( $t ), 'img' => get_the_post_thumbnail_url( $t, 'atlas-portrait' ), 'programs' => $prog,
			'book' => html_entity_decode( atlas_book_link( 'pt', $t->ID ) ),
		);
	}
	return $cache;
}

add_shortcode( 'atlas_matcher', function () {
	$goals = atlas_goal_label_list();
	ob_start(); ?>
	<section class="atlas-matcher" id="atlas-matcher" aria-labelledby="matcher-h">
		<h2 id="matcher-h" class="screen-reader-text">Akıllı Antrenör Eşleştirme</h2>
		<form novalidate>
			<fieldset><legend>1. Birincil hedefiniz nedir?</legend>
				<div class="atlas-choice atlas-choice--wrap">
				<?php foreach ( $goals as $k => $l ) { echo '<label><input type="radio" name="m_goal" value="' . esc_attr( $k ) . '"> <span><strong>' . esc_html( $l ) . '</strong></span></label>'; } ?>
				</div></fieldset>
			<fieldset><legend>2. Spor deneyiminiz</legend>
				<div class="atlas-choice atlas-choice--wrap">
					<label><input type="radio" name="m_level" value="baslangic"> <span><strong>Yeni başlıyorum</strong></span></label>
					<label><input type="radio" name="m_level" value="orta"> <span><strong>Düzenli spor yapıyorum</strong></span></label>
					<label><input type="radio" name="m_level" value="ileri"> <span><strong>İleri seviyeyim</strong></span></label>
				</div></fieldset>
			<fieldset><legend>3. Çalışma tercihiniz</legend>
				<div class="atlas-choice atlas-choice--wrap">
					<label><input type="radio" name="m_mode" value="pt"> <span><strong>Birebir (PT)</strong></span></label>
					<label><input type="radio" name="m_mode" value="group"> <span><strong>Grup dersi</strong></span></label>
				</div></fieldset>
			<fieldset><legend>4. Seans başına bütçeniz</legend>
				<div class="atlas-choice atlas-choice--wrap">
					<label><input type="radio" name="m_budget" value="600"> <span><strong>600 ₺’ye kadar</strong></span></label>
					<label><input type="radio" name="m_budget" value="800"> <span><strong>800 ₺’ye kadar</strong></span></label>
					<label><input type="radio" name="m_budget" value="9999"> <span><strong>Fark etmez</strong></span></label>
				</div></fieldset>
			<fieldset><legend>5. Tercih ettiğiniz zaman</legend>
				<div class="atlas-choice atlas-choice--wrap">
					<label><input type="radio" name="m_time" value="sabah"> <span><strong>Sabah</strong></span></label>
					<label><input type="radio" name="m_time" value="ogle"> <span><strong>Öğle</strong></span></label>
					<label><input type="radio" name="m_time" value="aksam"> <span><strong>Akşam</strong></span></label>
				</div></fieldset>
			<button type="submit" class="atlas-btn">Eşleşmelerimi Göster</button>
		</form>
		<div id="atlas-match-results" class="atlas-match-results" aria-live="polite" tabindex="-1"></div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ---------------------------------------------------------------- Farklılık: sağlık hesaplayıcıları */
add_shortcode( 'atlas_tools', function () {
	ob_start(); ?>
	<div class="atlas-tools" id="atlas-tools">
		<section class="atlas-tool" data-tool="bmi" aria-labelledby="t-bmi">
			<h3 id="t-bmi">Vücut Kitle İndeksi (VKİ)</h3>
			<div class="atlas-grid-2"><div class="atlas-field"><label for="bmi-h">Boy (cm)</label><input id="bmi-h" type="number" min="100" max="230" inputmode="numeric"></div>
			<div class="atlas-field"><label for="bmi-w">Kilo (kg)</label><input id="bmi-w" type="number" min="30" max="300" step="0.1" inputmode="decimal"></div></div>
			<button type="button" class="atlas-btn atlas-btn--sm" data-calc="bmi">Hesapla</button><p class="atlas-tool__out" aria-live="polite"></p>
		</section>
		<section class="atlas-tool" data-tool="kcal" aria-labelledby="t-kcal">
			<h3 id="t-kcal">Günlük Kalori İhtiyacı</h3>
			<div class="atlas-grid-2">
				<div class="atlas-field"><label for="k-sex">Cinsiyet</label><select id="k-sex"><option value="f">Kadın</option><option value="m">Erkek</option></select></div>
				<div class="atlas-field"><label for="k-age">Yaş</label><input id="k-age" type="number" min="14" max="90"></div>
				<div class="atlas-field"><label for="k-h">Boy (cm)</label><input id="k-h" type="number" min="100" max="230"></div>
				<div class="atlas-field"><label for="k-w">Kilo (kg)</label><input id="k-w" type="number" min="30" max="300" step="0.1"></div>
				<div class="atlas-field"><label for="k-act">Aktivite</label><select id="k-act"><option value="1.2">Hareketsiz</option><option value="1.375">Haftada 1–3 gün</option><option value="1.55" selected>Haftada 3–5 gün</option><option value="1.725">Haftada 6–7 gün</option></select></div>
			</div>
			<button type="button" class="atlas-btn atlas-btn--sm" data-calc="kcal">Hesapla</button><p class="atlas-tool__out" aria-live="polite"></p>
		</section>
		<section class="atlas-tool" data-tool="rm" aria-labelledby="t-rm">
			<h3 id="t-rm">Tek Tekrar Maksimum (1RM)</h3>
			<div class="atlas-grid-2"><div class="atlas-field"><label for="rm-w">Kaldırılan ağırlık (kg)</label><input id="rm-w" type="number" min="1" step="0.5"></div>
			<div class="atlas-field"><label for="rm-r">Tekrar sayısı</label><input id="rm-r" type="number" min="1" max="20"></div></div>
			<button type="button" class="atlas-btn atlas-btn--sm" data-calc="rm">Hesapla</button><p class="atlas-tool__out" aria-live="polite"></p>
		</section>
		<section class="atlas-tool" data-tool="hr" aria-labelledby="t-hr">
			<h3 id="t-hr">Hedef Nabız Bölgeleri</h3>
			<div class="atlas-grid-2"><div class="atlas-field"><label for="hr-a">Yaş</label><input id="hr-a" type="number" min="10" max="90"></div>
			<div class="atlas-field"><label for="hr-r">Dinlenik nabız (isteğe bağlı)</label><input id="hr-r" type="number" min="30" max="120"></div></div>
			<button type="button" class="atlas-btn atlas-btn--sm" data-calc="hr">Hesapla</button><p class="atlas-tool__out" aria-live="polite"></p>
		</section>
		<p class="atlas-note">Bu araçlar bilgilendirme amaçlıdır; tıbbi tanı veya tedavi yerine geçmez. Sağlık sorunlarınız varsa programa başlamadan önce hekiminize danışın.</p>
	</div>
	<?php
	return ob_get_clean();
} );

/* ---------------------------------------------------------------- İletişim formu */
add_shortcode( 'atlas_contact', function () {
	$msg = isset( $_GET['atlas_msg'] ) ? sanitize_key( $_GET['atlas_msg'] ) : '';
	ob_start();
	if ( $msg === 'sent' ) { echo '<p class="atlas-alert atlas-alert--ok" role="status">Mesajınız iletildi. En kısa sürede dönüş yapacağız.</p>'; }
	if ( $msg === 'err' )  { echo '<p class="atlas-alert atlas-alert--err" role="alert">Lütfen tüm alanları doğru doldurun.</p>'; } ?>
	<form class="atlas-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'atlas_contact' ); ?><input type="hidden" name="action" value="atlas_contact">
		<div class="atlas-grid-2">
			<div class="atlas-field"><label for="c-name">Ad soyad</label><input id="c-name" name="name" required autocomplete="name"></div>
			<div class="atlas-field"><label for="c-email">E-posta</label><input id="c-email" type="email" name="email" required autocomplete="email"></div>
		</div>
		<div class="atlas-field"><label for="c-msg">Mesajınız</label><textarea id="c-msg" name="message" rows="5" required></textarea></div>
		<div class="atlas-hp" aria-hidden="true"><label>Web sitesi <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
		<button class="atlas-btn" type="submit">Gönder</button>
	</form>
	<?php
	return ob_get_clean();
} );
add_action( 'admin_post_nopriv_atlas_contact', 'atlas_handle_contact' );
add_action( 'admin_post_atlas_contact', 'atlas_handle_contact' );
function atlas_handle_contact() {
	$back = wp_get_referer() ?: home_url( '/' );
	$back = remove_query_arg( 'atlas_msg', $back );
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_contact' ) || ! empty( $_POST['website'] ) ) { wp_safe_redirect( add_query_arg( 'atlas_msg', 'err', $back ) ); exit; }
	$n = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); $e = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); $m = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	if ( mb_strlen( $n ) < 3 || ! is_email( $e ) || mb_strlen( $m ) < 5 ) { wp_safe_redirect( add_query_arg( 'atlas_msg', 'err', $back ) ); exit; }
	wp_mail( get_option( 'admin_email' ), 'Atlas Spor — İletişim formu: ' . $n, $m . "\n\n" . $n . ' <' . $e . '>', array( 'Reply-To: ' . $e ) );
	wp_safe_redirect( add_query_arg( 'atlas_msg', 'sent', $back ) . '#main' );
	exit;
}

/* ---------------------------------------------------------------- Alt sayfa kartları */
add_shortcode( 'atlas_children', function () {
	$kids = get_pages( array( 'child_of' => get_the_ID(), 'parent' => get_the_ID(), 'sort_column' => 'menu_order,post_title' ) );
	if ( ! $kids ) { return ''; }
	$out = '<ul class="svc-grid">';
	foreach ( $kids as $i => $k ) {
		$out .= '<li><a href="' . esc_url( get_permalink( $k ) ) . '"><span class="svc__n">' . str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) . '</span><strong>' . esc_html( $k->post_title ) . '</strong><span>' . esc_html( $k->post_excerpt ) . '</span></a></li>';
	}
	return $out . '</ul>';
} );
