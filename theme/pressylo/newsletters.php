<?php
/**
 * Newsletters: sign up, confirm and leave.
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
		'title'       => esc_html( $pressylo_daily_page['title'] ),
		'description' => 'sign-up' === $pressylo_daily_page['part'] ? '<p>' . esc_html__( 'Our best stories, in your mailbox.', 'pressylo-daily' ) . '</p>' : '',
	)
);
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<?php
	/** The plugin Pressylo prints forms and words here. */
	do_action( 'pressylo_newsletter_panel' );
	?>
</div>
<?php
get_footer();
