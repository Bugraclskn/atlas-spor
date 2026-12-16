<?php $sid = 's-' . uniqid(); ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $sid ); ?>" class="screen-reader-text">Ara</label>
	<input id="<?php echo esc_attr( $sid ); ?>" type="search" name="s" placeholder="Antrenör, program, salon…" value="<?php echo esc_attr( get_search_query() ); ?>">
	<button type="submit" class="btn btn--sm">Ara</button>
</form>
