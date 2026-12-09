<?php get_header(); atlas_page_hero( 'Arama sonuçları', 'Arama', '“' . get_search_query() . '” için sonuçlar' ); ?>
<div class="wrap content"><div class="prose">
<?php get_search_form(); if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article class="entry"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html( get_the_excerpt() ); ?></p></article>
<?php endwhile; the_posts_pagination(); else : ?><p>Sonuç bulunamadı. Farklı bir anahtar sözcük deneyin.</p><?php endif; ?>
</div></div>
<?php get_footer();
