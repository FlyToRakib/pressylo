<?php
/**
 * Title: Advertise with us
 * Slug: pressylo-daily/advertise
 * Description: For companies that want to place an ad.
 * Categories: pressylo-daily
 * Post Types: page
 * Block Types: core/post-content
 * Viewport Width: 800
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Reach people who read us every day. Your ad stands beside news that we have checked.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What we offer', 'pressylo-daily' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'Ads on the front page, in sections and inside articles', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Paid articles, always labelled as such', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'A line in our newsletters', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Our rules', 'pressylo-daily' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We label every ad. Advertisers have no say in what we report.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'mailto:' . antispambot( (string) get_option( 'admin_email' ) ) ); ?>"><?php esc_html_e( 'Ask for prices', 'pressylo-daily' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
