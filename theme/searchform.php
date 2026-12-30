<?php
/**
 * Search field.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label>
		<span class="screen-reader-text"><?php esc_html_e( 'Search for', 'pressylo-daily' ); ?></span>
		<input type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Search', 'pressylo-daily' ); ?>">
	</label>
	<button type="submit" class="search-submit"><?php esc_html_e( 'Search', 'pressylo-daily' ); ?></button>
</form>
