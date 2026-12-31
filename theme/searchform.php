<?php
/**
 * Search field. With "has_choices" also section and days, without scripts.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_has_choices = ! empty( $args['has_choices'] );
?>
<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<div class="search-form">
		<label>
			<span class="screen-reader-text"><?php esc_html_e( 'Search for', 'pressylo-daily' ); ?></span>
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Search', 'pressylo-daily' ); ?>">
		</label>
		<button type="submit" class="search-submit"><?php esc_html_e( 'Search', 'pressylo-daily' ); ?></button>
	</div>
	<?php
	if ( $pressylo_daily_has_choices ) {
		get_template_part( 'template-parts/site/search-choices' );
	}
	?>
</form>
