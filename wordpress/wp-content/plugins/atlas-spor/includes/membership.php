<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------- Üyelik: yardımcılar */
function atlas_msg_map() {
	return array(
		'ok_register' => array( 'ok', 'Üyeliğiniz oluşturuldu, hoş geldiniz!' ),
		'ok_plan'     => array( 'ok', 'Üyelik planınız kaydedildi. Ödeme tesis kasasında tamamlandığında üyeliğiniz aktifleşecektir.' ),
		'ok_profile'  => array( 'ok', 'Profil bilgileriniz güncellendi.' ),
		'ok_progress' => array( 'ok', 'Ölçümünüz kaydedildi.' ),
		'ok_freeze'   => array( 'ok', 'Üyeliğiniz donduruldu. Açtığınızda bitiş tarihiniz dondurulan gün kadar uzayacaktır.' ),
		'ok_unfreeze' => array( 'ok', 'Üyeliğiniz yeniden aktif; bitiş tarihiniz güncellendi.' ),
		'ok_cancel'   => array( 'ok', 'Üyeliğiniz iptal edildi.' ),
		'ok_resx'     => array( 'ok', 'Rezervasyonunuz iptal edildi.' ),
		'err_fields'  => array( 'err', 'Lütfen tüm zorunlu alanları doldurun.' ),
		'err_email'   => array( 'err', 'Geçerli bir e-posta adresi girin.' ),
		'err_exists'  => array( 'err', 'Bu e-posta adresiyle zaten bir üyelik var. Lütfen giriş yapın.' ),
		'err_pass'    => array( 'err', 'Şifre en az 8 karakter olmalı ve iki şifre aynı olmalıdır.' ),
		'err_kvkk'    => array( 'err', 'Devam etmek için KVKK aydınlatma metnini onaylayın.' ),
		'err_login'   => array( 'err', 'E-posta veya şifre hatalı.' ),
		'err_nonce'   => array( 'err', 'Oturum süreniz doldu. Lütfen tekrar deneyin.' ),
		'err_generic' => array( 'err', 'İşlem tamamlanamadı.' ),
	);
}
function atlas_flash() {
	$k = isset( $_GET['atlas_m'] ) ? sanitize_key( $_GET['atlas_m'] ) : '';
	$m = atlas_msg_map();
	if ( ! $k || ! isset( $m[ $k ] ) ) { return ''; }
	list( $t, $txt ) = $m[ $k ];
	return '<p class="atlas-alert atlas-alert--' . esc_attr( $t ) . '" role="' . ( $t === 'ok' ? 'status' : 'alert' ) . '">' . esc_html( $txt ) . '</p>';
}
function atlas_go( $page_key, $msg, $extra = array() ) {
	wp_safe_redirect( add_query_arg( array_merge( array( 'atlas_m' => $msg ), $extra ), atlas_page_url( $page_key ) ) . '#main' );
	exit;
}
function atlas_is_member( $uid = 0 ) {
	$u = $uid ? get_userdata( $uid ) : wp_get_current_user();
	return $u && in_array( 'atlas_member', (array) $u->roles, true );
}
function atlas_member_status_label( $s ) {
	return array( 'aktif' => 'Aktif', 'beklemede' => 'Ödeme bekleniyor', 'donduruldu' => 'Dondurulmuş', 'iptal' => 'İptal', 'yok' => 'Plan seçilmedi' )[ $s ] ?? $s;
}

/* Üyeler yönetim paneline giremez, admin çubuğu gizlenir */
add_filter( 'show_admin_bar', function ( $show ) { return atlas_is_member() ? false : $show; } );
add_action( 'admin_init', function () {
	if ( atlas_is_member() && ! current_user_can( 'edit_posts' ) && ! wp_doing_ajax() && ( ! defined( 'DOING_CRON' ) ) ) {
		$self = basename( $_SERVER['PHP_SELF'] ?? '' );
		if ( $self !== 'admin-post.php' ) { wp_safe_redirect( atlas_page_url( 'panel' ) ); exit; }
	}
} );

/* ---------------------------------------------------------------- Kayıt */
add_shortcode( 'atlas_register', function () {
	if ( is_user_logged_in() ) { return '<p class="atlas-alert atlas-alert--ok">Zaten giriş yaptınız. <a href="' . esc_url( atlas_page_url( 'panel' ) ) . '">Üye paneline git</a></p>'; }
	$plans = get_posts( array( 'post_type' => 'membership_plan', 'numberposts' => -1, 'meta_key' => '_atlas_price', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	$sel = (int) ( $_GET['plan'] ?? 0 );
	$redir = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
	ob_start();
	echo atlas_flash(); ?>
	<form class="atlas-form atlas-form--card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'atlas_register' ); ?><input type="hidden" name="action" value="atlas_register"><?php if ( $redir ) { echo '<input type="hidden" name="redirect_to" value="' . esc_attr( $redir ) . '">'; } ?>
		<div class="atlas-grid-2">
			<div class="atlas-field"><label for="r-name">Ad soyad *</label><input id="r-name" name="name" required autocomplete="name"></div>
			<div class="atlas-field"><label for="r-email">E-posta *</label><input id="r-email" type="email" name="email" required autocomplete="email"></div>
			<div class="atlas-field"><label for="r-phone">Telefon *</label><input id="r-phone" type="tel" name="phone" required autocomplete="tel"></div>
			<div class="atlas-field"><label for="r-birth">Doğum tarihi</label><input id="r-birth" type="date" name="birth" autocomplete="bday"></div>
			<div class="atlas-field"><label for="r-pass">Şifre * <small>(en az 8 karakter)</small></label><input id="r-pass" type="password" name="pass" minlength="8" required autocomplete="new-password"></div>
			<div class="atlas-field"><label for="r-pass2">Şifre tekrar *</label><input id="r-pass2" type="password" name="pass2" minlength="8" required autocomplete="new-password"></div>
			<div class="atlas-field"><label for="r-goal">Hedefiniz</label><select id="r-goal" name="goal"><option value="">Seçiniz</option><?php foreach ( atlas_goal_label_list() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select></div>
			<div class="atlas-field"><label for="r-plan">Üyelik planı</label><select id="r-plan" name="plan"><option value="0">Daha sonra seçeceğim</option><?php foreach ( $plans as $p ) { echo '<option value="' . (int) $p->ID . '"' . selected( $sel, $p->ID, false ) . '>' . esc_html( $p->post_title . ' — ' . atlas_money( atlas_meta( $p->ID, 'price', 0 ) ) ) . '</option>'; } ?></select></div>
		</div>
		<div class="atlas-hp" aria-hidden="true"><label>Web sitesi <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
		<label class="atlas-check"><input type="checkbox" name="kvkk" value="1" required> <span><a href="<?php echo esc_url( atlas_page_url( 'kvkk' ) ); ?>" target="_blank" rel="noopener">KVKK aydınlatma metnini</a> okudum, kabul ediyorum. *</span></label>
		<button class="atlas-btn" type="submit">Üyeliği Oluştur</button>
		<p class="atlas-note">Zaten üye misiniz? <a href="<?php echo esc_url( atlas_page_url( 'login' ) ); ?>">Giriş yapın</a>.</p>
	</form>
	<?php
	return ob_get_clean();
} );

add_action( 'admin_post_nopriv_atlas_register', 'atlas_handle_register' );
add_action( 'admin_post_atlas_register', function () { wp_safe_redirect( atlas_page_url( 'panel' ) ); exit; } );
function atlas_handle_register() {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_register' ) ) { atlas_go( 'register', 'err_nonce' ); }
	if ( ! empty( $_POST['website'] ) ) { atlas_go( 'register', 'err_generic' ); }
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$pass  = (string) wp_unslash( $_POST['pass'] ?? '' );
	$pass2 = (string) wp_unslash( $_POST['pass2'] ?? '' );
	if ( mb_strlen( $name ) < 3 || $phone === '' ) { atlas_go( 'register', 'err_fields' ); }
	if ( ! is_email( $email ) ) { atlas_go( 'register', 'err_email' ); }
	if ( email_exists( $email ) ) { atlas_go( 'register', 'err_exists' ); }
	if ( strlen( $pass ) < 8 || $pass !== $pass2 ) { atlas_go( 'register', 'err_pass' ); }
	if ( empty( $_POST['kvkk'] ) ) { atlas_go( 'register', 'err_kvkk' ); }

	$base = sanitize_user( current( explode( '@', $email ) ), true ) ?: 'uye'; $login = $base; $i = 1;
	while ( username_exists( $login ) ) { $login = $base . ( ++$i ); }
	$uid = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $pass, 'user_email' => $email, 'display_name' => $name, 'first_name' => $name, 'role' => 'atlas_member' ) );
	if ( is_wp_error( $uid ) ) { atlas_go( 'register', 'err_generic' ); }
	update_user_meta( $uid, 'atlas_member_no', 'ATL-' . str_pad( $uid, 6, '0', STR_PAD_LEFT ) );
	update_user_meta( $uid, 'atlas_phone', $phone );
	update_user_meta( $uid, 'atlas_birth', sanitize_text_field( wp_unslash( $_POST['birth'] ?? '' ) ) );
	update_user_meta( $uid, 'atlas_goal', sanitize_key( $_POST['goal'] ?? '' ) );
	update_user_meta( $uid, 'atlas_status', 'yok' );
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true );
	$plan = (int) ( $_POST['plan'] ?? 0 );
	if ( $plan ) { atlas_apply_plan( $uid, $plan ); }
	wp_mail( $email, 'Atlas Spor’a hoş geldiniz', "Merhaba $name,\n\nÜyelik kaydınız oluşturuldu. Üye numaranız: " . get_user_meta( $uid, 'atlas_member_no', true ) );
	$redir = ! empty( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
	if ( $redir && $plan ) { wp_safe_redirect( $redir ); exit; }
	atlas_go( 'panel', 'ok_register' );
}

function atlas_apply_plan( $uid, $plan_id ) {
	if ( get_post_type( $plan_id ) !== 'membership_plan' ) { return false; }
	$months = max( 1, (int) atlas_meta( $plan_id, 'months', 1 ) );
	$cur_end = get_user_meta( $uid, 'atlas_end', true );
	$same    = (int) get_user_meta( $uid, 'atlas_plan_id', true ) === (int) $plan_id;
	$start   = ( $same && $cur_end && $cur_end > wp_date( 'Y-m-d' ) ) ? $cur_end : wp_date( 'Y-m-d' );
	update_user_meta( $uid, 'atlas_plan_id', $plan_id );
	update_user_meta( $uid, 'atlas_start', $start );
	update_user_meta( $uid, 'atlas_end', wp_date( 'Y-m-d', strtotime( "$start +$months months" ) ) );
	update_user_meta( $uid, 'atlas_status', 'beklemede' );
	return true;
}

add_action( 'admin_post_atlas_plan_select', function () {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_plan' ) ) { atlas_go( 'panel', 'err_nonce' ); }
	atlas_apply_plan( get_current_user_id(), (int) ( $_POST['plan'] ?? 0 ) );
	atlas_go( 'panel', 'ok_plan' );
} );

/* ---------------------------------------------------------------- Giriş */
add_shortcode( 'atlas_login', function () {
	if ( is_user_logged_in() ) { return '<p class="atlas-alert atlas-alert--ok">Giriş yaptınız. <a href="' . esc_url( atlas_page_url( 'panel' ) ) . '">Üye paneline git</a></p>'; }
	$redir = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
	ob_start();
	echo atlas_flash(); ?>
	<form class="atlas-form atlas-form--card atlas-form--narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'atlas_login' ); ?><input type="hidden" name="action" value="atlas_login"><?php if ( $redir ) { echo '<input type="hidden" name="redirect_to" value="' . esc_attr( $redir ) . '">'; } ?>
		<div class="atlas-field"><label for="l-email">E-posta</label><input id="l-email" type="email" name="email" required autocomplete="username"></div>
		<div class="atlas-field"><label for="l-pass">Şifre</label><input id="l-pass" type="password" name="pass" required autocomplete="current-password"></div>
		<label class="atlas-check"><input type="checkbox" name="remember" value="1"> <span>Beni hatırla</span></label>
		<button class="atlas-btn" type="submit">Giriş Yap</button>
		<p class="atlas-note"><a href="<?php echo esc_url( wp_lostpassword_url( atlas_page_url( 'login' ) ) ); ?>">Şifremi unuttum</a> · <a href="<?php echo esc_url( atlas_page_url( 'register' ) ); ?>">Üye ol</a></p>
	</form>
	<?php
	return ob_get_clean();
} );

add_action( 'admin_post_atlas_login', function () {
	wp_safe_redirect( current_user_can( 'edit_posts' ) ? admin_url() : atlas_page_url( 'panel' ) );
	exit;
} );
add_action( 'admin_post_nopriv_atlas_login', function () {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_login' ) ) { atlas_go( 'login', 'err_nonce' ); }
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$u = get_user_by( 'email', $email );
	$res = wp_signon( array( 'user_login' => $u ? $u->user_login : $email, 'user_password' => (string) wp_unslash( $_POST['pass'] ?? '' ), 'remember' => ! empty( $_POST['remember'] ) ), is_ssl() );
	if ( is_wp_error( $res ) ) { atlas_go( 'login', 'err_login' ); }
	if ( user_can( $res, 'edit_posts' ) ) { wp_safe_redirect( admin_url() ); exit; }
	$redir = ! empty( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
	wp_safe_redirect( $redir ?: ( atlas_page_url( 'panel' ) . '#main' ) );
	exit;
} );
add_filter( 'logout_redirect', function () { return home_url( '/' ); } );

/* ---------------------------------------------------------------- Üye paneli */
add_shortcode( 'atlas_member_panel', function () {
	if ( ! is_user_logged_in() ) {
		return '<p class="atlas-alert atlas-alert--err" role="alert">Bu sayfayı görmek için giriş yapmalısınız. <a href="' . esc_url( atlas_page_url( 'login' ) ) . '">Giriş yap</a> veya <a href="' . esc_url( atlas_page_url( 'register' ) ) . '">üye ol</a>.</p>';
	}
	$u   = wp_get_current_user(); $uid = $u->ID;
	$status = get_user_meta( $uid, 'atlas_status', true ) ?: 'yok';
	$plan_id = (int) get_user_meta( $uid, 'atlas_plan_id', true );
	$end = get_user_meta( $uid, 'atlas_end', true );
	$left = ( $end && $status === 'aktif' ) ? max( 0, (int) floor( ( strtotime( $end ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS ) ) : null;
	$act = admin_url( 'admin-post.php' );
	$plans = get_posts( array( 'post_type' => 'membership_plan', 'numberposts' => -1, 'meta_key' => '_atlas_price', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	ob_start();
	echo atlas_flash(); ?>
	<div class="atlas-panel">
		<nav class="atlas-panel__nav" aria-label="Üye paneli bölümleri">
			<a href="#p-overview">Genel Bakış</a><a href="#p-res">Randevularım</a><a href="#p-progress">İlerleme Günlüğüm</a><a href="#p-profile">Profil</a><a href="#p-membership">Üyelik İşlemleri</a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Çıkış Yap</a>
		</nav>
		<div class="atlas-panel__main">
			<section id="p-overview" aria-labelledby="po-h">
				<h2 id="po-h">Merhaba, <?php echo esc_html( $u->display_name ); ?></h2>
				<?php
				$member_no = get_user_meta( $uid, 'atlas_member_no', true ) ?: ( 'ATL-' . str_pad( $uid, 6, '0', STR_PAD_LEFT ) );
				$checkins  = (int) get_user_meta( $uid, 'atlas_checkins', true );
				$qr_payload = 'ATLAS|' . $member_no . '|' . strtoupper( $status );
				?>
				<div class="atlas-memcard-wrap">
					<div class="atlas-memcard">
						<div><span>ÜYE NO</span><strong><?php echo esc_html( $member_no ); ?></strong></div>
						<div><span>PLAN</span><strong><?php echo $plan_id ? esc_html( get_the_title( $plan_id ) ) : '—'; ?></strong></div>
						<div><span>DURUM</span><strong><?php echo esc_html( atlas_member_status_label( $status ) ); ?></strong></div>
						<div><span>BİTİŞ</span><strong><?php echo $end ? esc_html( wp_date( 'd.m.Y', strtotime( $end ) ) ) : '—'; ?></strong></div>
						<?php if ( $left !== null ) { echo '<div><span>KALAN</span><strong>' . (int) $left . ' gün</strong></div>'; } ?>
						<div><span>KATILIM</span><strong><?php echo (int) $checkins; ?> giriş</strong></div>
					</div>
					<div class="atlas-qr-card">
						<?php echo function_exists( 'atlas_qr_svg' ) ? atlas_qr_svg( $qr_payload, 132, $member_no . ' turnike QR kodu' ) : ''; ?>
						<div>
							<strong>Dijital Turnike Kartı</strong>
							<small>Tesis girişinde turnikeye okutun: <code><?php echo esc_html( $member_no ); ?></code></small>
						</div>
					</div>
				</div>
				<?php if ( function_exists( 'atlas_member_badges' ) ) : ?>
				<div class="atlas-badges" aria-label="Kazanılan rozetler">
					<?php foreach ( atlas_member_badges( $uid ) as $bd ) : ?>
						<div class="atlas-badge-item<?php echo $bd['earned'] ? ' is-earned' : ''; ?>">
							<span class="atlas-badge-icon" aria-hidden="true"><?php echo $bd['earned'] ? '★' : '☆'; ?></span>
							<div><strong><?php echo esc_html( $bd['title'] ); ?></strong><small><?php echo esc_html( $bd['desc'] ); ?></small></div>
						</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</section>

			<section id="p-res" aria-labelledby="pr-h"><h2 id="pr-h">Randevularım</h2>
				<?php
				$rs = get_posts( array( 'post_type' => 'reservation', 'post_status' => 'any', 'numberposts' => 30, 'meta_key' => '_atlas_date', 'orderby' => 'meta_value', 'order' => 'DESC', 'meta_query' => array( array( 'key' => '_atlas_user_id', 'value' => $uid ) ) ) );
				if ( ! $rs ) { echo '<p>Henüz bir rezervasyonunuz yok. <a href="' . esc_url( atlas_page_url( 'booking' ) ) . '">Randevu alın</a>.</p>'; } else {
					$types = array( 'pt' => 'Bireysel PT', 'group' => 'Grup dersi', 'hall' => 'Salon' );
					echo '<div class="atlas-table-wrap"><table class="atlas-table"><caption class="screen-reader-text">Rezervasyon listesi</caption><thead><tr><th scope="col">Referans</th><th scope="col">Tür</th><th scope="col">Hedef</th><th scope="col">Tarih/Saat</th><th scope="col">Durum</th><th scope="col"><span class="screen-reader-text">İşlem</span></th></tr></thead><tbody>';
					foreach ( $rs as $r ) {
						$s = atlas_meta( $r->ID, 'status', 'beklemede' );
						$ci = atlas_meta( $r->ID, 'checkin' ) === '1';
						$ref = 'RZV-' . str_pad( $r->ID, 5, '0', STR_PAD_LEFT );
						$target_name = get_the_title( (int) atlas_meta( $r->ID, 'target_id' ) );
						$rdate = atlas_meta( $r->ID, 'date' );
						$rtime = atlas_meta( $r->ID, 'time' );
						$rend  = atlas_meta( $r->ID, 'end' ) ?: $rtime;
						$st_lbl = array( 'beklemede' => 'Beklemede', 'onaylandi' => 'Onaylandı', 'iptal' => 'İptal' )[ $s ] ?? $s;
						echo '<tr><th scope="row">' . esc_html( $ref ) . '</th><td>' . esc_html( $types[ atlas_meta( $r->ID, 'res_type' ) ] ?? '' ) . '</td><td>' . esc_html( $target_name ) . '</td><td>' . esc_html( $rdate . ' ' . $rtime ) . '</td><td>' . esc_html( $st_lbl ) . ( $ci ? ' <span class="atlas-ci-tag">✓ Katıldı</span>' : '' ) . '</td><td class="atlas-res-actions">';
						if ( $s !== 'iptal' ) {
							$ics_ev = wp_json_encode( array( 'title' => 'Atlas Spor: ' . $target_name, 'date' => $rdate, 'time' => $rtime, 'end' => $rend, 'desc' => 'Referans: ' . $ref ) );
							echo '<button type="button" class="atlas-btn atlas-btn--ghost atlas-btn--sm" data-ics=\'' . esc_attr( $ics_ev ) . '\'>.ics</button> ';
						}
						if ( $s !== 'iptal' && $rdate >= wp_date( 'Y-m-d' ) ) {
							echo '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'atlas_res_cancel', 'id' => $r->ID ), $act ), 'atlas_rc_' . $r->ID ) ) . '">İptal et</a>';
						}
						echo '</td></tr>';
					}
					echo '</tbody></table></div>';
				} ?>
			</section>

			<section id="p-progress" aria-labelledby="pp-h"><h2 id="pp-h">İlerleme Günlüğüm</h2>
				<?php echo atlas_progress_chart( $uid ); ?>
				<form class="atlas-form" method="post" action="<?php echo esc_url( $act ); ?>">
					<?php wp_nonce_field( 'atlas_progress' ); ?><input type="hidden" name="action" value="atlas_progress_add">
					<div class="atlas-grid-3">
						<div class="atlas-field"><label for="pg-d">Tarih</label><input id="pg-d" type="date" name="date" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required></div>
						<div class="atlas-field"><label for="pg-w">Kilo (kg)</label><input id="pg-w" type="number" step="0.1" min="30" max="300" name="weight" required></div>
						<div class="atlas-field"><label for="pg-b">Bel çevresi (cm)</label><input id="pg-b" type="number" step="0.1" min="30" max="250" name="waist"></div>
					</div>
					<button class="atlas-btn atlas-btn--sm" type="submit">Ölçüm Ekle</button>
				</form>
			</section>

			<section id="p-profile" aria-labelledby="pf-h"><h2 id="pf-h">Profil Bilgileri</h2>
				<form class="atlas-form" method="post" action="<?php echo esc_url( $act ); ?>">
					<?php wp_nonce_field( 'atlas_profile' ); ?><input type="hidden" name="action" value="atlas_profile_save">
					<div class="atlas-grid-2">
						<div class="atlas-field"><label for="pf-n">Ad soyad</label><input id="pf-n" name="name" value="<?php echo esc_attr( $u->display_name ); ?>" required></div>
						<div class="atlas-field"><label for="pf-p">Telefon</label><input id="pf-p" name="phone" type="tel" value="<?php echo esc_attr( get_user_meta( $uid, 'atlas_phone', true ) ); ?>"></div>
						<div class="atlas-field"><label for="pf-g">Hedef</label><select id="pf-g" name="goal"><option value="">Seçiniz</option><?php $g = get_user_meta( $uid, 'atlas_goal', true ); foreach ( atlas_goal_label_list() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $g, $k, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></div>
						<div class="atlas-field"><label for="pf-pw">Yeni şifre <small>(değiştirmek istemiyorsanız boş bırakın)</small></label><input id="pf-pw" type="password" name="pass" minlength="8" autocomplete="new-password"></div>
					</div>
					<button class="atlas-btn atlas-btn--sm" type="submit">Kaydet</button>
				</form>
			</section>

			<section id="p-membership" aria-labelledby="pm-h"><h2 id="pm-h">Üyelik İşlemleri</h2>
				<form class="atlas-form" method="post" action="<?php echo esc_url( $act ); ?>">
					<?php wp_nonce_field( 'atlas_plan' ); ?><input type="hidden" name="action" value="atlas_plan_select">
					<div class="atlas-field"><label for="pm-plan">Plan seç / yenile</label>
						<select id="pm-plan" name="plan"><?php foreach ( $plans as $p ) { echo '<option value="' . (int) $p->ID . '"' . selected( $plan_id, $p->ID, false ) . '>' . esc_html( $p->post_title . ' — ' . atlas_money( atlas_meta( $p->ID, 'price', 0 ) ) . ' (' . (int) atlas_meta( $p->ID, 'months', 1 ) . ' ay)' ) . '</option>'; } ?></select></div>
					<button class="atlas-btn atlas-btn--sm" type="submit">Planı Kaydet</button>
				</form>
				<div class="atlas-actions">
					<?php if ( $status === 'aktif' ) : ?>
						<form method="post" action="<?php echo esc_url( $act ); ?>"><?php wp_nonce_field( 'atlas_mem' ); ?><input type="hidden" name="action" value="atlas_member_action"><input type="hidden" name="do" value="freeze"><button class="atlas-btn atlas-btn--ghost atlas-btn--sm" type="submit">Üyeliği Dondur</button></form>
					<?php elseif ( $status === 'donduruldu' ) : ?>
						<form method="post" action="<?php echo esc_url( $act ); ?>"><?php wp_nonce_field( 'atlas_mem' ); ?><input type="hidden" name="action" value="atlas_member_action"><input type="hidden" name="do" value="unfreeze"><button class="atlas-btn atlas-btn--sm" type="submit">Dondurmayı Kaldır</button></form>
					<?php endif; ?>
					<?php if ( in_array( $status, array( 'aktif', 'beklemede', 'donduruldu' ), true ) ) : ?>
						<form method="post" action="<?php echo esc_url( $act ); ?>" onsubmit="return confirm('Üyeliğinizi iptal etmek istediğinize emin misiniz?');"><?php wp_nonce_field( 'atlas_mem' ); ?><input type="hidden" name="action" value="atlas_member_action"><input type="hidden" name="do" value="cancel"><button class="atlas-btn atlas-btn--danger atlas-btn--sm" type="submit">Üyeliği İptal Et</button></form>
					<?php endif; ?>
				</div>
			</section>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

function atlas_progress_chart( $uid ) {
	$log = get_user_meta( $uid, 'atlas_progress', true );
	if ( ! is_array( $log ) || count( $log ) < 2 ) { return '<p>Grafik için en az iki ölçüm ekleyin.</p>'; }
	usort( $log, function ( $a, $b ) { return strcmp( $a['d'], $b['d'] ); } );
	$ws = array_column( $log, 'w' ); $min = floor( min( $ws ) - 1 ); $max = ceil( max( $ws ) + 1 ); $n = count( $log );
	$W = 640; $H = 220; $pl = 44; $pr = 16; $pt = 16; $pb = 34; $pts = array(); $dots = '';
	foreach ( $log as $i => $e ) {
		$x = $pl + ( $W - $pl - $pr ) * ( $n > 1 ? $i / ( $n - 1 ) : 0 ); $y = $pt + ( $H - $pt - $pb ) * ( 1 - ( $e['w'] - $min ) / max( 1, $max - $min ) );
		$pts[] = round( $x, 1 ) . ',' . round( $y, 1 );
		$dots .= '<circle cx="' . round( $x, 1 ) . '" cy="' . round( $y, 1 ) . '" r="4"><title>' . esc_html( $e['d'] . ': ' . $e['w'] . ' kg' ) . '</title></circle>';
	}
	$desc = 'Kilo değişimi: ' . $log[0]['w'] . ' kg → ' . end( $log )['w'] . ' kg, ' . $n . ' ölçüm.';
	return '<figure class="atlas-chart"><svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . esc_attr( $desc ) . '"><line x1="' . $pl . '" y1="' . ( $H - $pb ) . '" x2="' . ( $W - $pr ) . '" y2="' . ( $H - $pb ) . '"/><line x1="' . $pl . '" y1="' . $pt . '" x2="' . $pl . '" y2="' . ( $H - $pb ) . '"/><text x="4" y="' . ( $pt + 8 ) . '">' . $max . '</text><text x="4" y="' . ( $H - $pb ) . '">' . $min . '</text><polyline points="' . implode( ' ', $pts ) . '" fill="none"/>' . $dots . '<text x="' . $pl . '" y="' . ( $H - 10 ) . '">' . esc_html( wp_date( 'd.m.Y', strtotime( $log[0]['d'] ) ) ) . '</text><text x="' . ( $W - $pr ) . '" y="' . ( $H - 10 ) . '" text-anchor="end">' . esc_html( wp_date( 'd.m.Y', strtotime( end( $log )['d'] ) ) ) . '</text></svg><figcaption>' . esc_html( $desc ) . '</figcaption></figure>';
}

add_action( 'admin_post_atlas_progress_add', function () {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_progress' ) ) { atlas_go( 'panel', 'err_nonce' ); }
	$uid = get_current_user_id(); $log = get_user_meta( $uid, 'atlas_progress', true ); $log = is_array( $log ) ? $log : array();
	$d = sanitize_text_field( $_POST['date'] ?? '' ); $w = (float) ( $_POST['weight'] ?? 0 );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || $w < 30 || $w > 300 ) { atlas_go( 'panel', 'err_fields' ); }
	$log[] = array( 'd' => $d, 'w' => round( $w, 1 ), 'b' => (float) ( $_POST['waist'] ?? 0 ) );
	update_user_meta( $uid, 'atlas_progress', array_slice( $log, -60 ) );
	atlas_go( 'panel', 'ok_progress', array() );
} );

add_action( 'admin_post_atlas_profile_save', function () {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_profile' ) ) { atlas_go( 'panel', 'err_nonce' ); }
	$uid = get_current_user_id(); $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	if ( mb_strlen( $name ) < 3 ) { atlas_go( 'panel', 'err_fields' ); }
	$args = array( 'ID' => $uid, 'display_name' => $name, 'first_name' => $name );
	$pass = (string) wp_unslash( $_POST['pass'] ?? '' );
	if ( $pass !== '' ) { if ( strlen( $pass ) < 8 ) { atlas_go( 'panel', 'err_pass' ); } $args['user_pass'] = $pass; }
	wp_update_user( $args );
	update_user_meta( $uid, 'atlas_phone', sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
	update_user_meta( $uid, 'atlas_goal', sanitize_key( $_POST['goal'] ?? '' ) );
	if ( $pass !== '' ) { wp_set_auth_cookie( $uid, true ); }
	atlas_go( 'panel', 'ok_profile' );
} );

add_action( 'admin_post_atlas_member_action', function () {
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'atlas_mem' ) ) { atlas_go( 'panel', 'err_nonce' ); }
	$uid = get_current_user_id(); $do = sanitize_key( $_POST['do'] ?? '' ); $st = get_user_meta( $uid, 'atlas_status', true );
	if ( $do === 'freeze' && $st === 'aktif' ) {
		update_user_meta( $uid, 'atlas_status', 'donduruldu' ); update_user_meta( $uid, 'atlas_freeze_start', wp_date( 'Y-m-d' ) ); atlas_go( 'panel', 'ok_freeze' );
	}
	if ( $do === 'unfreeze' && $st === 'donduruldu' ) {
		$freeze_start = get_user_meta( $uid, 'atlas_freeze_start', true );
		$freeze_ts = $freeze_start ? strtotime( $freeze_start ) : false;
		$days = $freeze_ts ? min( 30, max( 0, (int) floor( ( strtotime( wp_date( 'Y-m-d' ) ) - $freeze_ts ) / DAY_IN_SECONDS ) ) ) : 0;
		$cur_end = get_user_meta( $uid, 'atlas_end', true );
		if ( $cur_end && strtotime( $cur_end ) ) {
			update_user_meta( $uid, 'atlas_end', wp_date( 'Y-m-d', strtotime( $cur_end . " +$days days" ) ) );
		}
		update_user_meta( $uid, 'atlas_status', 'aktif' ); atlas_go( 'panel', 'ok_unfreeze' );
	}
	if ( $do === 'cancel' ) { update_user_meta( $uid, 'atlas_status', 'iptal' ); atlas_go( 'panel', 'ok_cancel' ); }
	atlas_go( 'panel', 'err_generic' );
} );

add_action( 'admin_post_atlas_res_cancel', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'atlas_rc_' . $id ) || (int) atlas_meta( $id, 'user_id' ) !== get_current_user_id() ) { atlas_go( 'panel', 'err_nonce' ); }
	update_post_meta( $id, '_atlas_status', 'iptal' );
	atlas_go( 'panel', 'ok_resx' );
} );

/* ---------------------------------------------------------------- Yönetici: kullanıcı profilinde üyelik alanları */
add_action( 'show_user_profile', 'atlas_user_fields' );
add_action( 'edit_user_profile', 'atlas_user_fields' );
function atlas_user_fields( $u ) {
	if ( ! current_user_can( 'edit_users' ) || ! atlas_is_member( $u->ID ) ) { return; }
	$plans = get_posts( array( 'post_type' => 'membership_plan', 'numberposts' => -1 ) ); ?>
	<h2>Atlas Üyelik</h2>
	<table class="form-table" role="presentation">
		<tr><th>Üye no</th><td><?php echo esc_html( get_user_meta( $u->ID, 'atlas_member_no', true ) ); ?></td></tr>
		<tr><th><label for="atlas_status">Üyelik durumu</label></th><td><select name="atlas_status" id="atlas_status"><?php foreach ( array( 'yok', 'beklemede', 'aktif', 'donduruldu', 'iptal' ) as $s ) { echo '<option value="' . esc_attr( $s ) . '"' . selected( get_user_meta( $u->ID, 'atlas_status', true ), $s, false ) . '>' . esc_html( atlas_member_status_label( $s ) ) . '</option>'; } ?></select></td></tr>
		<tr><th><label for="atlas_plan_id">Plan</label></th><td><select name="atlas_plan_id" id="atlas_plan_id"><option value="0">—</option><?php foreach ( $plans as $p ) { echo '<option value="' . (int) $p->ID . '"' . selected( (int) get_user_meta( $u->ID, 'atlas_plan_id', true ), $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>'; } ?></select></td></tr>
		<tr><th><label for="atlas_end">Bitiş tarihi</label></th><td><input type="date" name="atlas_end" id="atlas_end" value="<?php echo esc_attr( get_user_meta( $u->ID, 'atlas_end', true ) ); ?>"></td></tr>
	</table>
	<?php
}
add_action( 'personal_options_update', 'atlas_user_fields_save' );
add_action( 'edit_user_profile_update', 'atlas_user_fields_save' );
function atlas_user_fields_save( $uid ) {
	if ( ! current_user_can( 'edit_users' ) || ! isset( $_POST['atlas_status'] ) ) { return; }
	update_user_meta( $uid, 'atlas_status', sanitize_key( $_POST['atlas_status'] ) );
	update_user_meta( $uid, 'atlas_plan_id', (int) $_POST['atlas_plan_id'] );
	update_user_meta( $uid, 'atlas_end', sanitize_text_field( $_POST['atlas_end'] ) );
}
