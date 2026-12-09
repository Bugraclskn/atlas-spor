<?php get_header(); atlas_page_hero( 'Sayfa bulunamadı', '404', 'Aradığınız sayfa taşınmış ya da kaldırılmış olabilir.' ); ?>
<div class="wrap content"><div class="prose"><?php get_search_form(); ?><p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana sayfaya dön</a></p></div></div>
<?php get_footer();
