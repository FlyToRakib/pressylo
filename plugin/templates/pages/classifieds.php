<?php
/**
 * Classifieds, for themes without a page of their own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_page   = pressylo_get_page();
$pressylo_notice = $pressylo_page['notice'];
Pressylo\Theme\PageFrame::open();
?>
<main id="content" class="pressylo-page">
	<h1><?php echo esc_html( $pressylo_page['title'] ); ?></h1>
	<?php if ( $pressylo_page['is_new'] ) : ?>
		<?php
		/** This action is documented in docs/developer-guide.md */
		do_action( 'pressylo_classified_form' );
		?>
	<?php elseif ( $pressylo_notice ) : ?>
		<?php echo wp_kses_post( wpautop( esc_html( $pressylo_notice['text'] ) ) ); ?>
		<?php if ( $pressylo_notice['price'] ) : ?>
			<p><?php echo esc_html( $pressylo_notice['price'] ); ?></p>
		<?php endif; ?>
		<h2><?php esc_html_e( 'Contact', 'pressylo' ); ?></h2>
		<?php echo wp_kses_post( make_clickable( wpautop( esc_html( $pressylo_notice['contact'] ) ) ) ); ?>
	<?php else : ?>
		<p><a href="<?php echo esc_url( $pressylo_page['new_url'] ); ?>"><?php esc_html_e( 'Place a notice', 'pressylo' ); ?></a></p>
		<ul>
			<?php foreach ( $pressylo_page['categories'] as $pressylo_category ) : ?>
				<li><a href="<?php echo esc_url( $pressylo_category['url'] ); ?>"><?php echo esc_html( $pressylo_category['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<ul>
			<?php foreach ( $pressylo_page['notices'] as $pressylo_notice ) : ?>
				<li><a href="<?php echo esc_url( $pressylo_notice['url'] ); ?>"><?php echo esc_html( $pressylo_notice['title'] ); ?></a> – <?php echo esc_html( $pressylo_notice['category_label'] ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( ! $pressylo_page['notices'] ) : ?>
			<p><?php esc_html_e( 'There is nothing here yet.', 'pressylo' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
