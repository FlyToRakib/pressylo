<?php
/**
 * All corrections, for themes without a page of their own.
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
	<?php if ( $pressylo_page['corrections'] ) : ?>
		<ul>
			<?php foreach ( $pressylo_page['corrections'] as $pressylo_correction ) : ?>
				<li>
					<h2><a href="<?php echo esc_url( $pressylo_correction['url'] ); ?>"><?php echo wp_kses_post( $pressylo_correction['headline'] ); ?></a></h2>
					<p>
						<strong><?php echo esc_html( $pressylo_correction['label'] ); ?></strong>
						<time datetime="<?php echo esc_attr( $pressylo_correction['published_at'] ); ?>"><?php echo esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $pressylo_correction['published_at'] ) ) ); ?></time>
					</p>
					<?php echo wp_kses_post( $pressylo_correction['body_html'] ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'There are no corrections.', 'pressylo' ); ?></p>
	<?php endif; ?>
	<?php if ( $pressylo_page['has_more'] || get_query_var( 'paged' ) > 1 ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Pages', 'pressylo' ); ?>">
			<?php if ( get_query_var( 'paged' ) > 1 ) : ?>
				<a href="<?php echo esc_url( get_pagenum_link( (int) get_query_var( 'paged' ) - 1 ) ); ?>"><?php esc_html_e( 'Newer', 'pressylo' ); ?></a>
			<?php endif; ?>
			<?php if ( $pressylo_page['has_more'] ) : ?>
				<a href="<?php echo esc_url( get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) + 1 ) ); ?>"><?php esc_html_e( 'Older', 'pressylo' ); ?></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
