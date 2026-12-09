<?php get_header(); while ( have_posts() ) : the_post();
	$parent = $post->post_parent ? get_the_title( $post->post_parent ) : '';
	atlas_page_hero( get_the_title(), $parent ?: 'Atlas Spor', has_excerpt() ? get_the_excerpt() : '' ); ?>
<div class="wrap content content--page">
	<?php
	$has_sub = get_pages( array( 'child_of' => ( $post->post_parent ? array_reverse( get_post_ancestors( $post->ID ) )[0] : $post->ID ), 'number' => 1 ) );
	if ( $has_sub ) : ?><aside class="content__side"><?php atlas_subnav(); ?></aside><?php endif; ?>
	<article class="content__main prose<?php echo $has_sub ? '' : ' prose--wide'; ?>"><?php the_content(); ?></article>
</div>
<?php endwhile; get_footer();
