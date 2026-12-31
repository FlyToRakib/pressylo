<?php
/**
 * Title: Contact
 * Slug: pressylo-daily/contact
 * Description: Ways to reach the newsroom.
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
<p><?php esc_html_e( 'Do you have a question or did you find a mistake? Write to us.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Newsroom', 'pressylo-daily' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'News, mistakes and letters to the editor.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Ads', 'pressylo-daily' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Prices, sizes and free places.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Privacy', 'pressylo-daily' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Questions about your data.', 'pressylo-daily' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'mailto:' . antispambot( (string) get_option( 'admin_email' ) ) ); ?>"><?php esc_html_e( 'Write an email', 'pressylo-daily' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
