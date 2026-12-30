<?php
/**
 * Newsletters, for themes without a page of their own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_page = pressylo_get_page();
Pressylo\Theme\PageFrame::open();
?>
<main id="content" class="pressylo-page">
	<h1><?php echo esc_html( $pressylo_page['title'] ); ?></h1>
	<?php
	/** This action is documented in docs/developer-guide.md */
	do_action( 'pressylo_newsletter_panel' );
	?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
