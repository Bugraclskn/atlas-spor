<?php get_header(); while ( have_posts() ) : the_post(); $id = get_the_ID();
	atlas_page_hero( get_the_title(), atlas_meta( $id, 'title', 'Antrenör' ) ); ?>
<div class="wrap trainer">
	<aside class="trainer__side">
		<div class="trainer__photo"><?php echo has_post_thumbnail() ? get_the_post_thumbnail( $id, 'atlas-portrait', array( 'alt' => get_the_title() . ' portre fotoğrafı' ) ) : ''; ?></div>
		<dl class="facts">
			<?php if ( atlas_meta( $id, 'legal_name' ) ) : ?><div><dt>Resmi ad</dt><dd><?php echo esc_html( atlas_meta( $id, 'legal_name' ) ); ?></dd></div><?php endif; ?>
			<div><dt>Uzmanlık alanı</dt><dd><?php echo esc_html( atlas_meta( $id, 'expertise' ) ); ?></dd></div>
			<div><dt>Deneyim</dt><dd><?php echo (int) atlas_meta( $id, 'experience' ); ?> yıl</dd></div>
			<?php if ( atlas_meta( $id, 'languages' ) ) : ?><div><dt>Diller</dt><dd><?php echo esc_html( atlas_meta( $id, 'languages' ) ); ?></dd></div><?php endif; ?>
			<div><dt>Seans ücreti</dt><dd><?php echo esc_html( atlas_money( atlas_meta( $id, 'price', 0 ) ) ); ?> / 60 dk</dd></div>
		</dl>
		<a class="btn btn--block" href="<?php echo atlas_book_link( 'pt', $id ); ?>">Randevu Al</a>
	</aside>
	<div class="trainer__main prose">
		<section aria-labelledby="t-about"><h2 id="t-about">Özgeçmiş</h2><?php the_content(); ?></section>
		<?php $edu = atlas_lines( atlas_meta( $id, 'education' ) ); if ( $edu ) : ?>
		<section aria-labelledby="t-edu"><h2 id="t-edu">Eğitim</h2><ul class="atlas-list"><?php foreach ( $edu as $l ) { echo '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; } ?></ul></section>
		<?php endif; ?>
		<?php $certs = atlas_lines( atlas_meta( $id, 'certificates' ) ); if ( $certs ) : ?>
		<section aria-labelledby="t-cert"><h2 id="t-cert">Sertifika ve Belgeler</h2>
			<div class="atlas-table-wrap"><table class="atlas-table"><caption class="screen-reader-text">Sertifikalar</caption><thead><tr><th scope="col">Belge</th><th scope="col">Kurum</th><th scope="col">Yıl</th></tr></thead><tbody>
			<?php foreach ( $certs as $c ) { $p = array_map( 'trim', explode( '|', $c ) ); echo '<tr><th scope="row">' . esc_html( $p[0] ) . '</th><td>' . esc_html( $p[1] ?? '' ) . '</td><td>' . esc_html( $p[2] ?? '' ) . '</td></tr>'; } ?>
			</tbody></table></div></section>
		<?php endif; ?>
		<?php
		$progs = get_posts( array( 'post_type' => 'program', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$mine = array_filter( $progs, function ( $p ) use ( $id ) { return in_array( $id, array_map( 'intval', (array) atlas_meta( $p->ID, 'trainers', array() ) ), true ); } );
		if ( $mine ) : ?>
		<section aria-labelledby="t-prog"><h2 id="t-prog">Verdiği Programlar</h2><ul class="chips"><?php foreach ( $mine as $p ) { echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></li>'; } ?></ul></section>
		<?php endif; ?>
		<section aria-labelledby="t-cal"><h2 id="t-cal">Online Takvim</h2><?php echo do_shortcode( '[atlas_calendar type="pt" id="' . (int) $id . '" title="' . esc_attr( get_the_title() ) . ' — haftalık müsaitlik"]' ); ?></section>
	</div>
</div>
<?php endwhile; get_footer();
