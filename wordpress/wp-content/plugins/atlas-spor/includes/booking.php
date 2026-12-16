<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------- REST */
add_action( 'rest_api_init', function () {
	register_rest_route( 'atlas/v1', '/slots', array(
		'methods' => 'GET', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			return rest_ensure_response( atlas_slots( sanitize_key( $r['type'] ), (int) $r['id'], sanitize_text_field( $r['date'] ) ) );
		},
	) );
	register_rest_route( 'atlas/v1', '/range', array(
		'methods' => 'GET', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			$type = sanitize_key( $r['type'] );
			$id   = (int) $r['id'];
			$from = sanitize_text_field( $r['from'] );
			$days = min( 14, max( 1, (int) ( $r['days'] ?: 7 ) ) );
			$tz   = wp_timezone();
			$d    = DateTime::createFromFormat( 'Y-m-d', $from, $tz ) ?: new DateTime( 'today', $tz );
			$out  = array();
			for ( $i = 0; $i < $days; $i++ ) {
				$out[] = array( 'date' => $d->format( 'Y-m-d' ), 'dow' => (int) $d->format( 'N' ), 'slots' => atlas_slots( $type, $id, $d->format( 'Y-m-d' ) ) );
				$d->modify( '+1 day' );
			}
			return rest_ensure_response( $out );
		},
	) );
	register_rest_route( 'atlas/v1', '/reserve', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'atlas_rest_reserve',
	) );
} );

function atlas_can_book() {
	if ( ! is_user_logged_in() ) {
		return array( false, 'login', 'Bireysel PT, grup dersi ve salon rezervasyonu yalnızca üyelerimiz içindir. Devam etmek için giriş yapın veya üye olun.' );
	}
	$uid = get_current_user_id();
	if ( atlas_is_member( $uid ) ) {
		$st = get_user_meta( $uid, 'atlas_status', true ) ?: 'yok';
		if ( in_array( $st, array( 'yok', 'iptal', 'donduruldu' ), true ) ) {
			$msg = ( $st === 'donduruldu' )
				? 'Üyeliğiniz şu an dondurulmuş durumda. Ders veya salon ayırtmak için üye panelinden dondurmayı kaldırın.'
				: 'Ders veya salon rezervasyonu yapabilmek için aktif veya beklemede bir üyelik planınız olmalıdır.';
			return array( false, 'plan', $msg );
		}
	}
	return array( true, '', '' );
}

function atlas_rest_reserve( WP_REST_Request $r ) {
	list( $allowed, $reason, $reason_msg ) = atlas_can_book();
	if ( ! $allowed ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => $reason_msg ), $reason === 'login' ? 401 : 403 );
	}
	if ( ! wp_verify_nonce( (string) $r->get_param( 'nonce' ), 'atlas_reserve' ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Oturum süreniz doldu, sayfayı yenileyip tekrar deneyin.' ), 403 );
	}
	if ( $r->get_param( 'website' ) ) { // honeypot
		return new WP_REST_Response( array( 'ok' => true, 'ref' => 'RZV-00000' ), 200 );
	}
	$type  = sanitize_key( $r->get_param( 'type' ) );
	$id    = (int) $r->get_param( 'target' );
	$date  = sanitize_text_field( $r->get_param( 'date' ) );
	$time  = sanitize_text_field( $r->get_param( 'time' ) );
	$name  = sanitize_text_field( $r->get_param( 'name' ) );
	$email = sanitize_email( $r->get_param( 'email' ) );
	$phone = sanitize_text_field( $r->get_param( 'phone' ) );
	$note  = sanitize_textarea_field( $r->get_param( 'note' ) );

	if ( ! in_array( $type, array( 'pt', 'group', 'hall' ), true ) || ! $id ) { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Lütfen bir hizmet seçin.' ), 422 ); }
	if ( mb_strlen( $name ) < 3 )                       { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Lütfen ad ve soyadınızı yazın.' ), 422 ); }
	if ( ! is_email( $email ) )                         { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Geçerli bir e-posta adresi girin.' ), 422 ); }
	if ( ! preg_match( '/^[0-9+\s()-]{10,18}$/', $phone ) ) { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Geçerli bir telefon numarası girin.' ), 422 ); }
	if ( ! $r->get_param( 'kvkk' ) )                    { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Devam etmek için KVKK aydınlatma metnini onaylayın.' ), 422 ); }

	$found = null;
	foreach ( atlas_slots( $type, $id, $date ) as $s ) { if ( $s['time'] === $time ) { $found = $s; break; } }
	if ( ! $found || ! $found['available'] ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Seçtiğiniz saat artık uygun değil. Lütfen başka bir saat seçin.' ), 409 );
	}

	$labels = array( 'pt' => 'Bireysel PT', 'group' => 'Grup dersi', 'hall' => 'Salon kiralama' );
	$pid = wp_insert_post( array(
		'post_type' => 'reservation', 'post_status' => 'publish',
		'post_title' => $labels[ $type ] . ' — ' . get_the_title( $id ) . ' — ' . $date . ' ' . $time . ' — ' . $name,
	) );
	if ( is_wp_error( $pid ) ) { return new WP_REST_Response( array( 'ok' => false, 'message' => 'Kayıt oluşturulamadı.' ), 500 ); }
	$meta = array( 'res_type' => $type, 'target_id' => $id, 'date' => $date, 'time' => $time, 'end' => $found['end'], 'name' => $name, 'email' => $email, 'phone' => $phone, 'note' => $note, 'status' => 'beklemede', 'user_id' => get_current_user_id() );
	foreach ( $meta as $k => $v ) { update_post_meta( $pid, '_atlas_' . $k, $v ); }

	$ref = 'RZV-' . str_pad( $pid, 5, '0', STR_PAD_LEFT );
	$body = "Merhaba $name,\n\nRezervasyon talebiniz alındı.\nReferans: $ref\nHizmet: {$labels[$type]} — " . get_the_title( $id ) . "\nTarih/Saat: $date {$found['time']}–{$found['end']}\nDurum: Onay bekliyor\n\nAtlas Spor Kompleksi";
	wp_mail( $email, 'Atlas Spor — Rezervasyon talebiniz alındı (' . $ref . ')', $body );
	wp_mail( get_option( 'admin_email' ), 'Yeni rezervasyon: ' . $ref, $body . "\n\nTelefon: $phone\nNot: $note" );

	return new WP_REST_Response( array( 'ok' => true, 'ref' => $ref, 'message' => 'Rezervasyon talebiniz alındı. Onay bilgisi e-posta ile iletilecektir.' ), 200 );
}

/* ---------------------------------------------------------------- Kısa kodlar */
add_shortcode( 'atlas_booking', function () {
	list( $allowed, $reason, $reason_msg ) = atlas_can_book();
	if ( ! $allowed ) {
		$keep = array();
		foreach ( array( 'type', 'target', 'date', 'time' ) as $qk ) {
			if ( isset( $_GET[ $qk ] ) && $_GET[ $qk ] !== '' ) {
				$keep[ $qk ] = sanitize_text_field( wp_unslash( $_GET[ $qk ] ) );
			}
		}
		$req_uri = add_query_arg( $keep, atlas_page_url( 'booking' ) );
		ob_start(); ?>
		<div class="atlas-form--card atlas-booking-gate" id="atlas-booking" role="region" aria-label="Üyelik gerekli">
			<p class="atlas-alert atlas-alert--err" role="alert"><?php echo esc_html( $reason_msg ); ?></p>
			<div class="atlas-actions">
				<?php if ( $reason === 'login' ) : ?>
					<a class="atlas-btn" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $req_uri ), atlas_page_url( 'login' ) ) ); ?>">Üye Girişi Yap</a>
					<a class="atlas-btn atlas-btn--ghost" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $req_uri ), atlas_page_url( 'register' ) ) ); ?>">Üye Ol</a>
				<?php else : ?>
					<a class="atlas-btn" href="<?php echo esc_url( atlas_page_url( 'plans' ) ); ?>">Üyelik Planı Seç</a>
					<a class="atlas-btn atlas-btn--ghost" href="<?php echo esc_url( atlas_page_url( 'panel' ) ); ?>">Üye Paneline Git</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
	$trainers = get_posts( array( 'post_type' => 'trainer', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$programs = get_posts( array( 'post_type' => 'program', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'program_type', 'field' => 'slug', 'terms' => 'grup' ) ) ) );
	$halls    = get_posts( array( 'post_type' => 'hall', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$opts = array( 'pt' => array(), 'group' => array(), 'hall' => array() );
	foreach ( $trainers as $t ) { $opts['pt'][]    = array( $t->ID, $t->post_title . ' — ' . atlas_money( atlas_meta( $t->ID, 'price', 0 ) ) . ' / seans' ); }
	foreach ( $programs as $p ) { $opts['group'][] = array( $p->ID, $p->post_title ); }
	foreach ( $halls as $h )    { $opts['hall'][]  = array( $h->ID, $h->post_title . ' — ' . atlas_money( atlas_meta( $h->ID, 'price', 0 ) ) . ' / saat' ); }
	ob_start(); ?>
	<form class="atlas-booking" id="atlas-booking" novalidate data-options="<?php echo esc_attr( wp_json_encode( $opts ) ); ?>">
		<ol class="atlas-steps" aria-label="Rezervasyon adımları">
			<li class="is-current" data-step="1"><span>1</span> Hizmet</li>
			<li data-step="2"><span>2</span> Tarih &amp; Saat</li>
			<li data-step="3"><span>3</span> Bilgileriniz</li>
		</ol>

		<fieldset class="atlas-step" data-step="1">
			<legend>1. Hizmet seçin</legend>
			<div class="atlas-choice" role="radiogroup" aria-label="Hizmet türü">
				<label><input type="radio" name="type" value="pt" checked> <span><strong>Bireysel PT</strong><small>Size özel birebir seans</small></span></label>
				<label><input type="radio" name="type" value="group"> <span><strong>Grup Dersi</strong><small>Kontenjanlı sınıf dersleri</small></span></label>
				<label><input type="radio" name="type" value="hall"> <span><strong>Salon Kiralama</strong><small>Saatlik salon rezervasyonu</small></span></label>
			</div>
			<div class="atlas-field">
				<label for="atlas-target" id="atlas-target-label">Antrenör</label>
				<select id="atlas-target" name="target" required></select>
			</div>
			<button type="button" class="atlas-btn" data-next="2">Devam et</button>
		</fieldset>

		<fieldset class="atlas-step" data-step="2" hidden>
			<legend>2. Tarih ve saat</legend>
			<div class="atlas-field">
				<label for="atlas-date">Tarih</label>
				<input type="date" id="atlas-date" name="date" required min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+60 days' ) ) ); ?>">
			</div>
			<div id="atlas-slots" class="atlas-slots" role="radiogroup" aria-label="Uygun saatler" aria-live="polite"></div>
			<input type="hidden" name="time" id="atlas-time">
			<div class="atlas-actions">
				<button type="button" class="atlas-btn atlas-btn--ghost" data-prev="1">Geri</button>
				<button type="button" class="atlas-btn" data-next="3">Devam et</button>
			</div>
		</fieldset>

		<fieldset class="atlas-step" data-step="3" hidden>
			<legend>3. İletişim bilgileriniz</legend>
			<div class="atlas-grid-2">
				<div class="atlas-field"><label for="atlas-name">Ad soyad</label><input type="text" id="atlas-name" name="name" autocomplete="name" required></div>
				<div class="atlas-field"><label for="atlas-email">E-posta</label><input type="email" id="atlas-email" name="email" autocomplete="email" required></div>
				<div class="atlas-field"><label for="atlas-phone">Telefon</label><input type="tel" id="atlas-phone" name="phone" autocomplete="tel" placeholder="05xx xxx xx xx" required></div>
				<div class="atlas-field"><label for="atlas-note">Not (isteğe bağlı)</label><input type="text" id="atlas-note" name="note"></div>
			</div>
			<div class="atlas-hp" aria-hidden="true"><label>Web sitesi <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<label class="atlas-check"><input type="checkbox" name="kvkk" value="1" required> <span><a href="<?php echo esc_url( atlas_page_url( 'kvkk' ) ); ?>" target="_blank" rel="noopener">KVKK aydınlatma metnini</a> okudum, onaylıyorum.</span></label>
			<div id="atlas-summary" class="atlas-summary" aria-live="polite"></div>
			<div class="atlas-actions">
				<button type="button" class="atlas-btn atlas-btn--ghost" data-prev="2">Geri</button>
				<button type="submit" class="atlas-btn">Rezervasyonu Gönder</button>
			</div>
		</fieldset>
		<div id="atlas-result" class="atlas-result" role="alert" aria-live="assertive" hidden></div>
	</form>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'atlas_calendar', function ( $a ) {
	$a = shortcode_atts( array( 'type' => 'pt', 'id' => 0, 'title' => 'Online Takvim' ), $a );
	if ( ! $a['id'] ) { return ''; }
	ob_start(); ?>
	<section class="atlas-cal" data-type="<?php echo esc_attr( $a['type'] ); ?>" data-id="<?php echo (int) $a['id']; ?>" aria-label="<?php echo esc_attr( $a['title'] ); ?>">
		<div class="atlas-cal__bar">
			<h3><?php echo esc_html( $a['title'] ); ?></h3>
			<div class="atlas-cal__nav">
				<button type="button" class="atlas-btn atlas-btn--ghost atlas-btn--sm" data-cal="prev" aria-label="Önceki hafta">‹ Önceki</button>
				<span class="atlas-cal__range" aria-live="polite"></span>
				<button type="button" class="atlas-btn atlas-btn--ghost atlas-btn--sm" data-cal="next" aria-label="Sonraki hafta">Sonraki ›</button>
			</div>
		</div>
		<div class="atlas-cal__grid" role="group" aria-label="Haftalık uygunluk takvimi"></div>
		<p class="atlas-cal__legend"><span class="dot dot--free"></span> Uygun <span class="dot dot--full"></span> Dolu — saate tıklayarak rezervasyon sayfasına geçin<?php if ( ! is_user_logged_in() ) { echo ' (rezervasyon için üye girişi gerekir)'; } ?>.</p>
	</section>
	<?php
	return ob_get_clean();
} );
