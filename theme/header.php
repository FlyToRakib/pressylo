<?php
/**
 * Beginning of every page.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'pressylo-daily' ); ?></a>
<?php
pressylo_daily_show_ad( 'header_top' );

/** Before the header of the website. */
do_action( 'pressylo_daily_before_header' );

get_template_part( 'template-parts/site/masthead' );
get_template_part( 'template-parts/site/breaking' );

/** After the header of the website. */
do_action( 'pressylo_daily_after_header' );

pressylo_daily_show_ad( 'below_header' );
?>
<main id="content" tabindex="-1">
