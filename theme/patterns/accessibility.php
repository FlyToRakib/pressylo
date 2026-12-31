<?php
/**
 * Title: Accessibility statement
 * Slug: pressylo-daily/accessibility
 * Description: What works for everybody and what does not yet.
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
<p><?php esc_html_e( 'Everybody should be able to read this website.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What works', 'pressylo-daily' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'All pages can be used with the keyboard.', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Text can be made larger without losing anything.', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Colors have enough contrast, in light and dark.', 'pressylo-daily' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What does not work yet', 'pressylo-daily' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Name here what you know, for example older videos without subtitles.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Tell us', 'pressylo-daily' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Did something stop you? Please write to us. We answer within a few days.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'mailto:' . antispambot( (string) get_option( 'admin_email' ) ) ); ?>"><?php esc_html_e( 'Write an email', 'pressylo-daily' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
