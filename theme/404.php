<?php
/**
 * An address without a page.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="pressylo-daily-wide pressylo-daily-page-head">
	<h1><?php esc_html_e( 'This page does not exist', 'pressylo-daily' ); ?></h1>
	<p class="pressylo-daily-page-head__text"><?php esc_html_e( 'Perhaps the address has a mistake, or the page was removed. The search helps.', 'pressylo-daily' ); ?></p>
	<?php get_search_form(); ?>
</div>
<div class="pressylo-daily-wide pressylo-daily-block"><?php pressylo_daily_show_most_read(); ?></div>
<?php
get_footer();
