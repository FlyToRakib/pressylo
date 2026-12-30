<?php
/**
 * Header and footer around our own simple pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Newer themes consist of blocks and have no header.php.
 */
final class PageFrame {

	/**
	 * Everything before the page.
	 */
	public static function open(): void {
		if ( ! wp_is_block_theme() ) {
			get_header();
			return;
		}
		// Blocks must be made before the head, because it prints their styles.
		$header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<?php wp_head(); ?>
		</head>
		<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
		<div class="wp-site-blocks">
		<?php
		echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Blocks of the theme.
	}

	/**
	 * Everything after it.
	 */
	public static function close(): void {
		if ( ! wp_is_block_theme() ) {
			get_footer();
			return;
		}
		echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Blocks of the theme.
		?>
		</div>
		<?php wp_footer(); ?>
		</body>
		</html>
		<?php
	}
}
