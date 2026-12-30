<?php
/**
 * The page of a reader: sign in, lists and own data.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page = pressylo_daily_ask_plugin( 'page' );

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title' => esc_html( $pressylo_daily_page['title'] ),
		'links' => $pressylo_daily_page['tabs'],
	)
);
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<?php
	/** The plugin Pressylo prints forms and words here. */
	do_action( 'pressylo_account_panel' );
	?>
</div>
<?php
if ( have_posts() ) {
	get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
}
get_footer();
