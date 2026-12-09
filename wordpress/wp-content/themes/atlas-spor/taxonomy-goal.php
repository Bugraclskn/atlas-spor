<?php get_header(); $term = get_queried_object();
atlas_page_hero( $term->name, 'Hedef', $term->description ); ?>
<div class="wrap content">
	<h2>Bu hedef için antrenörler</h2>
	<?php echo do_shortcode( '[atlas_trainers goal="' . esc_attr( $term->slug ) . '"]' ); ?>
	<h2 style="margin-top:3rem">Bu hedef için programlar</h2>
	<div class="atlas-grid atlas-grid--3">
	<?php $q = new WP_Query( array( 'post_type' => 'program', 'posts_per_page' => -1, 'tax_query' => array( array( 'taxonomy' => 'goal', 'field' => 'term_id', 'terms' => $term->term_id ) ) ) );
	if ( $q->have_posts() ) : while ( $q->have_posts() ) : $q->the_post(); ?>
		<article class="atlas-card"><div class="atlas-card__body"><p class="atlas-eyebrow"><?php echo (int) atlas_meta( get_the_ID(), 'duration', 60 ); ?> dk</p><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html( get_the_excerpt() ); ?></p></div></article>
	<?php endwhile; wp_reset_postdata(); else : echo '<p>Bu hedef için henüz program yok.</p>'; endif; ?>
	</div>
</div>
<?php get_footer();
