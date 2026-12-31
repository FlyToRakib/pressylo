<?php
/**
 * News tips. No ads, no counting and nothing from other servers.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page = pressylo_daily_ask_plugin( 'page' );

get_header();
get_template_part( 'template-parts/site/page-head', null, array( 'title' => esc_html( $pressylo_daily_page['title'] ) ) );
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<?php
	/** The plugin Pressylo prints words and the form here. */
	do_action( 'pressylo_tips_panel' );
	?>
</div>
<?php
get_footer();
