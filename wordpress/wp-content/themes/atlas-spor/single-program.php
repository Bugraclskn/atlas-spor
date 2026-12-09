<?php get_header(); while ( have_posts() ) : the_post(); $id = get_the_ID();
	$is_group = has_term( 'grup', 'program_type', $id );
	atlas_page_hero( get_the_title(), $is_group ? 'Grupsal Antrenman' : 'Bireysel Antrenman', has_excerpt() ? get_the_excerpt() : '' ); ?>
<div class="wrap hall">
	<div class="hall__grid">
		<div class="prose">
			<?php if ( has_post_thumbnail() ) { echo '<div class="program__img">' . get_the_post_thumbnail( $id, 'large', array( 'alt' => '' ) ) . '</div>'; } ?>
			<?php the_content(); ?>
			<div class="atlas-cols-3">
				<div><h3>Kapsam</h3><ul class="atlas-list"><?php foreach ( atlas_lines( atlas_meta( $id, 'scope' ) ) as $l ) { echo '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; } ?></ul></div>
				<div><h3>İçerik</h3><ul class="atlas-list"><?php foreach ( atlas_lines( atlas_meta( $id, 'content' ) ) as $l ) { echo '<li>' . atlas_icon( 'check' ) . esc_html( $l ) . '</li>'; } ?></ul></div>
				<div><h3>Günler &amp; Saatler</h3><ul class="atlas-list"><?php $s = atlas_lines( atlas_meta( $id, 'schedule' ) ); if ( ! $s ) { echo '<li>' . atlas_icon( 'clock' ) . 'Antrenör takvimine göre, randevu ile</li>'; } foreach ( $s as $l ) { echo '<li>' . atlas_icon( 'clock' ) . esc_html( $l ) . '</li>'; } ?></ul></div>
			</div>
			<?php $tr = array_filter( (array) atlas_meta( $id, 'trainers', array() ) ); if ( $tr ) : ?>
			<h2>Eğitmenler</h2><ul class="chips"><?php foreach ( $tr as $t ) { echo '<li><a href="' . esc_url( get_permalink( $t ) ) . '">' . esc_html( get_the_title( $t ) ) . '</a></li>'; } ?></ul>
			<?php endif; ?>
		</div>
		<aside class="hall__box">
			<p class="atlas-price"><?php echo esc_html( atlas_money( atlas_meta( $id, 'price', 0 ) ) ); ?> <small>/ seans</small></p>
			<dl class="facts"><div><dt>Süre</dt><dd><?php echo (int) atlas_meta( $id, 'duration', 60 ); ?> dakika</dd></div><div><dt>Seviye</dt><dd><?php echo esc_html( atlas_meta( $id, 'level', 'Tüm seviyeler' ) ); ?></dd></div><?php if ( $is_group ) : ?><div><dt>Kontenjan</dt><dd><?php echo (int) atlas_meta( $id, 'capacity', 12 ); ?> kişi</dd></div><?php endif; ?></dl>
			<?php if ( $is_group ) : ?><a class="btn btn--block" href="<?php echo atlas_book_link( 'group', $id ); ?>">Derse Katıl</a>
			<?php else : ?><a class="btn btn--block" href="<?php echo esc_url( atlas_page_url( 'trainer-pick' ) ); ?>">Antrenör Seç</a><?php endif; ?>
		</aside>
	</div>
	<?php if ( $is_group ) : ?><section aria-labelledby="p-cal"><h2 id="p-cal">Ders Takvimi</h2><?php echo do_shortcode( '[atlas_calendar type="group" id="' . (int) $id . '" title="' . esc_attr( get_the_title() ) . ' — ders programı"]' ); ?></section><?php endif; ?>
</div>
<?php endwhile; get_footer();
