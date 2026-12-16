<?php get_header(); ?>
<section class="hero" aria-labelledby="hero-h">
	<div class="wrap hero__in">
		<div class="hero__copy">
			<p class="kicker">Bursa’nın çok katmanlı spor kompleksi</p>
			<h1 id="hero-h">Gücünü keşfet.<br><span>Hedefine ulaş.</span></h1>
			<p class="hero__lead">Uzman PT eğitmenleri, kontenjanlı grup dersleri, kiralanabilir salonlar ve tam donanımlı tesis olanakları. Online takvimden saniyeler içinde randevunu al.</p>
			<div class="hero__cta">
				<a class="btn" href="<?php echo esc_url( atlas_page_url( 'booking' ) ); ?>">Online Randevu Al</a>
				<a class="btn btn--light" href="<?php echo esc_url( atlas_page_url( 'matcher' ) ); ?>">Antrenörünü Bul →</a>
			</div>
		</div>
		<div class="hero__card" aria-label="Kompleks özeti">
			<?php echo do_shortcode( '[atlas_stats]' ); ?>
			<?php echo do_shortcode( '[atlas_load_widget]' ); ?>
		</div>
	</div>
</section>

<section class="section" aria-labelledby="svc-h">
	<div class="wrap">
		<header class="section__head"><p class="kicker">Hizmetlerimiz</p><h2 id="svc-h">Her hedef için doğru yol</h2></header>
		<ul class="svc-grid">
			<li><a href="<?php echo esc_url( atlas_page_url( 'individual' ) ); ?>"><span class="svc__n">01</span><strong>Bireysel Antrenman</strong><span>Size özel program, birebir takip.</span></a></li>
			<li><a href="<?php echo esc_url( atlas_page_url( 'group' ) ); ?>"><span class="svc__n">02</span><strong>Grupsal Antrenman</strong><span>HIIT, Pilates, Yoga, Spinning ve daha fazlası.</span></a></li>
			<li><a href="<?php echo esc_url( atlas_page_url( 'packages' ) ); ?>"><span class="svc__n">03</span><strong>PT Paketleri &amp; Ücretler</strong><span>Şeffaf seans ücretleri, avantajlı paketler.</span></a></li>
			<li><a href="<?php echo esc_url( atlas_page_url( 'halls' ) ); ?>"><span class="svc__n">04</span><strong>Salon &amp; Kiralama</strong><span>Saatlik online salon rezervasyonu.</span></a></li>
			<li><a href="<?php echo esc_url( atlas_page_url( 'facilities' ) ); ?>"><span class="svc__n">05</span><strong>Tesis Olanakları</strong><span>Soyunma odası, duş, otopark ve kafe.</span></a></li>
			<li><a href="<?php echo esc_url( atlas_page_url( 'plans' ) ); ?>"><span class="svc__n">06</span><strong>Üyelik</strong><span>Esnek planlar, dondurma ve online üye paneli.</span></a></li>
		</ul>
	</div>
</section>

<section class="section section--alt" aria-labelledby="tr-h">
	<div class="wrap">
		<header class="section__head"><p class="kicker">Antrenörler</p><h2 id="tr-h">Alanında uzman ekip</h2>
			<a class="link-more" href="<?php echo esc_url( atlas_page_url( 'trainers' ) ); ?>">Tüm antrenörler →</a></header>
		<?php echo do_shortcode( '[atlas_trainers count="4"]' ); ?>
	</div>
</section>

<section class="section section--dark" aria-labelledby="diff-h">
	<div class="wrap diff">
		<div>
			<p class="kicker">Atlas Lab · Farklılığımız</p>
			<h2 id="diff-h">Sana en uygun antrenörü algoritma bulsun</h2>
			<p>5 kısa soruyla hedefin, seviyen, bütçen ve zamanına göre en uyumlu antrenör ve paketi öneriyoruz. Ayrıca VKİ, kalori, 1RM ve nabız hesaplayıcılarıyla ve üye panelindeki ilerleme günlüğüyle gelişimini takip et.</p>
			<div class="hero__cta">
				<a class="btn" href="<?php echo esc_url( atlas_page_url( 'matcher' ) ); ?>">Akıllı Eşleştirme</a>
				<a class="btn btn--light" href="<?php echo esc_url( atlas_page_url( 'tools' ) ); ?>">Hesaplayıcılar</a>
			</div>
		</div>
		<ul class="diff__list">
			<li><strong>Akıllı eşleştirme</strong> hedef, seviye, bütçe ve zamana göre puanlama</li>
			<li><strong>Canlı doluluk</strong> salonların bugünkü doluluk oranı</li>
			<li><strong>Online takvim</strong> her antrenör ve salon için haftalık müsaitlik</li>
			<li><strong>İlerleme günlüğü</strong> kilo ve bel ölçümü grafiği</li>
		</ul>
	</div>
</section>

<section class="section" aria-labelledby="hall-h">
	<div class="wrap">
		<header class="section__head"><p class="kicker">Salon &amp; Kiralama</p><h2 id="hall-h">Etkinliğin için doğru salon</h2>
			<a class="link-more" href="<?php echo esc_url( atlas_page_url( 'halls' ) ); ?>">Tüm salonlar →</a></header>
		<?php echo do_shortcode( '[atlas_floorplan]' ); ?>
		<?php echo do_shortcode( '[atlas_halls]' ); ?>
	</div>
</section>

<section class="section section--alt" aria-labelledby="pk-h">
	<div class="wrap">
		<header class="section__head"><p class="kicker">PT Paketleri</p><h2 id="pk-h">Seans başına daha az öde</h2></header>
		<?php echo do_shortcode( '[atlas_packages]' ); ?>
	</div>
</section>

<section class="section" aria-labelledby="fac-h">
	<div class="wrap">
		<header class="section__head"><p class="kicker">Tesis Olanakları</p><h2 id="fac-h">Antrenman öncesi ve sonrası konfor</h2></header>
		<?php echo do_shortcode( '[atlas_facilities]' ); ?>
	</div>
</section>

<section class="section cta" aria-labelledby="cta-h">
	<div class="wrap cta__in">
		<h2 id="cta-h">İlk seansın için yer ayırt</h2>
		<p>Online takvimden saat seç, onay e-postanı bekle. Üyelik planlarımızı incelemeyi unutma.</p>
		<div class="hero__cta"><a class="btn" href="<?php echo esc_url( atlas_page_url( 'booking' ) ); ?>">Randevu Al</a><a class="btn btn--ghost-dark" href="<?php echo esc_url( atlas_page_url( 'plans' ) ); ?>">Üyelik Planları</a></div>
	</div>
</section>
<?php get_footer();
