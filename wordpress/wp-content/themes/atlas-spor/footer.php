</main>
<footer class="site-footer" id="site-footer" role="contentinfo" tabindex="-1">
	<div class="wrap footer-grid">
		<div>
			<p class="brand brand--footer"><svg viewBox="0 0 48 48" aria-hidden="true" focusable="false" class="brand__mark"><rect width="48" height="48" rx="12" fill="#c6f432"/><path d="M8 34 24 9l16 25h-6.2L24 18.6 14.2 34H8zm10 0 6-9.5 6 9.5h-4.6L24 30.3 22.6 34H18z" fill="#0b1b2b"/></svg><span class="brand__text"><strong>ATLAS</strong> SPOR</span></p>
			<p>PT eğitmenleri, grup dersleri, kiralık salonlar ve tam donanımlı tesis olanaklarıyla Bursa’nın çok katmanlı spor kompleksi.</p>
		</div>
		<nav aria-label="Hızlı bağlantılar">
			<h2>Hızlı Erişim</h2>
			<ul>
				<li><a href="<?php echo esc_url( atlas_page_url( 'pt' ) ); ?>">PT Eğitmenleri</a></li>
				<li><a href="<?php echo esc_url( atlas_page_url( 'trainers' ) ); ?>">Antrenörler</a></li>
				<li><a href="<?php echo esc_url( atlas_page_url( 'halls' ) ); ?>">Salon &amp; Kiralama</a></li>
				<li><a href="<?php echo esc_url( atlas_page_url( 'facilities' ) ); ?>">Tesis Olanakları</a></li>
				<li><a href="<?php echo esc_url( atlas_page_url( 'plans' ) ); ?>">Üyelik</a></li>
			</ul>
		</nav>
		<nav aria-label="Kurumsal">
			<h2>Kurumsal</h2>
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'fallback_cb' => false, 'depth' => 1 ) ); ?>
		</nav>
		<div>
			<h2>İletişim</h2>
			<address>
				Atlas Spor Kompleksi<br>Spor Caddesi No: 12, Nilüfer / Bursa<br>
				<a href="tel:+902240000000">0 (224) 000 00 00</a><br>
				<a href="mailto:info@atlasspor.example">info@atlasspor.example</a>
			</address>
		</div>
	</div>
	<div class="wrap footer-bottom">
		<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Atlas Spor Kompleksi. Tüm hakları saklıdır.</p>
		<p><a href="<?php echo esc_url( atlas_page_url( 'a11y' ) ); ?>">Erişilebilirlik</a> · <a href="<?php echo esc_url( atlas_page_url( 'kvkk' ) ); ?>">Gizlilik &amp; KVKK</a></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
