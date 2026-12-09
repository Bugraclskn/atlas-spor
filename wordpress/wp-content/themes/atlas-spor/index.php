<?php get_header(); atlas_page_hero( is_home() ? 'Duyurular' : 'Atlas Spor' ); ?>
<div class="wrap content"><div class="prose">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article <?php post_class( 'entry' ); ?>><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
<?php endwhile; the_posts_pagination( array( 'prev_text' => 'Önceki', 'next_text' => 'Sonraki' ) ); else : ?>
	<p>İçerik bulunamadı.</p>
<?php endif; ?>
</div></div>
<?php get_footer();
