<?php get_header(); while ( have_posts() ) : the_post(); $id = get_the_ID();
	atlas_page_hero( get_the_title(), 'Salon & Kiralama', has_excerpt() ? get_the_excerpt() : '' ); ?>
<div class="wrap hall">
	<div class="hall__gallery">
		<?php
		$ids = array_filter( array_map( 'intval', explode( ',', atlas_meta( $id, 'gallery' ) ) ) );
		if ( has_post_thumbnail() ) { array_unshift( $ids, get_post_thumbnail_id() ); }
		$ids = array_values( array_unique( $ids ) );
		foreach ( $ids as $i => $aid ) { echo '<figure class="' . ( $i === 0 ? 'is-main' : '' ) . '">' . wp_get_attachment_image( $aid, $i === 0 ? 'large' : 'atlas-card', false, array( 'alt' => get_the_title() . ' fotoğraf ' . ( $i + 1 ) ) ) . '</figure>'; }
		?>
	</div>
	<div class="hall__grid">
		<div class="prose">
			<h2>Salon Hakkında</h2><?php the_content(); ?>
			<h2>Donanım ve Özellikler</h2>
			<ul class="atlas-list"><?php foreach ( atlas_lines( atlas_meta( $id, 'features' ) ) as $l ) { echo '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; } ?></ul>
		</div>
		<aside class="hall__box">
			<p class="atlas-price"><?php echo esc_html( atlas_money( atlas_meta( $id, 'price', 0 ) ) ); ?> <small>/ saat</small></p>
			<dl class="facts"><div><dt>Kapasite</dt><dd><?php echo (int) atlas_meta( $id, 'capacity' ); ?> kişi</dd></div><div><dt>Alan</dt><dd><?php echo (int) atlas_meta( $id, 'area' ); ?> m²</dd></div><div><dt>Saatler</dt><dd><?php echo esc_html( atlas_meta( $id, 'open', '08:00-22:00' ) ); ?></dd></div></dl>
			<a class="btn btn--block" href="<?php echo atlas_book_link( 'hall', $id ); ?>">Rezervasyon Yap</a>
		</aside>
	</div>
	<section aria-labelledby="h-cal"><h2 id="h-cal">Rezervasyon Takvimi</h2><?php echo do_shortcode( '[atlas_calendar type="hall" id="' . (int) $id . '" title="' . esc_attr( get_the_title() ) . ' — haftalık doluluk"]' ); ?></section>
</div>
<?php endwhile; get_footer();
