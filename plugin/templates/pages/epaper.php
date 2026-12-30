<?php
/**
 * The e-paper, for themes without a page of their own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_page    = pressylo_get_page();
$pressylo_edition = $pressylo_page['edition'];
Pressylo\Theme\PageFrame::open();
?>
<main id="content" class="pressylo-page">
	<h1><?php echo esc_html( $pressylo_page['title'] ); ?></h1>
	<?php if ( $pressylo_edition ) : ?>
		<?php if ( $pressylo_edition['pdf_url'] ) : ?>
			<p><a href="<?php echo esc_url( $pressylo_edition['pdf_url'] ); ?>"><?php esc_html_e( 'Open the PDF', 'pressylo' ); ?></a></p>
		<?php endif; ?>
		<?php foreach ( $pressylo_edition['pages'] as $pressylo_item ) : ?>
			<p>
				<a href="<?php echo esc_url( $pressylo_item['url'] ); ?>">
					<?php /* translators: %d: number of a page. */ ?>
					<img src="<?php echo esc_url( $pressylo_item['url'] ); ?>" alt="<?php echo esc_attr( sprintf( __( 'Page %d', 'pressylo' ), $pressylo_item['number'] ) ); ?>" width="<?php echo (int) $pressylo_item['width']; ?>" height="<?php echo (int) $pressylo_item['height']; ?>" loading="lazy">
				</a>
			</p>
		<?php endforeach; ?>
	<?php elseif ( $pressylo_page['editions'] ) : ?>
		<ul>
			<?php foreach ( $pressylo_page['editions'] as $pressylo_edition ) : ?>
				<li><a href="<?php echo esc_url( $pressylo_edition['url'] ); ?>"><?php echo esc_html( $pressylo_edition['title'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<ul>
			<?php foreach ( $pressylo_page['months'] as $pressylo_month ) : ?>
				<li><a href="<?php echo esc_url( $pressylo_month['url'] ); ?>"><?php echo esc_html( "{$pressylo_month['label']} {$pressylo_month['year']}" ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'There is nothing here yet.', 'pressylo' ); ?></p>
	<?php endif; ?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
