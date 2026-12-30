<?php
/**
 * The newest articles, for themes without a page of their own.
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
	<nav aria-label="<?php esc_attr_e( 'Kinds of articles', 'pressylo' ); ?>">
		<ul>
			<?php foreach ( $pressylo_page['formats'] as $pressylo_format ) : ?>
				<li><a href="<?php echo esc_url( $pressylo_format['url'] ); ?>"<?php echo $pressylo_format['key'] === $pressylo_page['format'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pressylo_format['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php if ( have_posts() ) : ?>
		<ul>
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<li>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_ATOM ) ); ?>"><?php echo esc_html( (string) get_the_date() ); ?></time>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'There is nothing here yet.', 'pressylo' ); ?></p>
	<?php endif; ?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
