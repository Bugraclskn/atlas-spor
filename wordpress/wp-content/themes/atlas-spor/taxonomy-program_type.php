<?php get_header(); $term = get_queried_object();
atlas_page_hero( $term->name, 'Antrenman Türü', $term->description ); ?>
<div class="wrap content">
	<?php echo do_shortcode( '[atlas_programs type="' . esc_attr( $term->slug ) . '"]' ); ?>
</div>
<?php get_footer();
