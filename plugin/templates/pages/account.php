<?php
/**
 * The page of a reader, for themes without a page of their own.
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
	<?php if ( $pressylo_page['tabs'] ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Your account', 'pressylo' ); ?>">
			<ul>
				<?php foreach ( $pressylo_page['tabs'] as $pressylo_tab ) : ?>
					<li><a href="<?php echo esc_url( $pressylo_tab['url'] ); ?>"<?php echo $pressylo_tab['is_current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pressylo_tab['name'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<?php
	/** This action is documented in docs/developer-guide.md */
	do_action( 'pressylo_account_panel' );
	?>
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
	<?php endif; ?>
</main>
<?php
Pressylo\Theme\PageFrame::close();
