<?php
/**
 * Special coverage, for themes without a page of their own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_page    = pressylo_get_page();
$pressylo_package = $pressylo_page['package'];
Pressylo\Theme\PageFrame::open();
?>
<main id="content" class="pressylo-page">
	<h1><?php echo esc_html( $pressylo_page['title'] ); ?></h1>
	<?php if ( $pressylo_package ) : ?>
		<?php echo wp_kses_post( wpautop( esc_html( $pressylo_package['introduction'] ) ) ); ?>
		<?php if ( $pressylo_package['timeline'] ) : ?>
			<h2><?php esc_html_e( 'Timeline', 'pressylo' ); ?></h2>
			<dl>
				<?php foreach ( $pressylo_package['timeline'] as $pressylo_moment ) : ?>
					<dt><?php echo esc_html( $pressylo_moment['moment'] ); ?></dt>
					<dd><?php echo esc_html( $pressylo_moment['text'] ); ?></dd>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
		<ol>
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<li>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_ATOM ) ); ?>"><?php echo esc_html( (string) get_the_date() ); ?></time>
				</li>
			<?php endwhile; ?>
		</ol>
	<?php elseif ( $pressylo_page['packages'] ) : ?>
		<ul>
			<?php foreach ( $pressylo_page['packages'] as $pressylo_package ) : ?>
				<li>
					<h2><a href="<?php echo esc_url( $pressylo_package['url'] ); ?>"><?php echo esc_html( $pressylo_package['title'] ); ?></a></h2>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'There is nothing here yet.', 'pressylo' ); ?></p>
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
