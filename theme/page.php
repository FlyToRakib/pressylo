<?php
/**
 * A page, such as "About us".
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'pressylo-daily-wide pressylo-daily-page' ); ?>>
		<header class="pressylo-daily-page-head">
			<?php
			if ( ! is_front_page() ) {
				pressylo_daily_show_breadcrumbs();
			}
			the_title( '<h1>', '</h1>' );
			?>
		</header>
		<div class="pressylo-daily-text">
			<?php
			if ( has_post_thumbnail() ) {
				echo '<figure>';
				pressylo_daily_show_picture( (int) get_post_thumbnail_id(), 'large', '(min-width: 720px) 720px, 100vw', true, true );
				pressylo_daily_show_caption( (int) get_post_thumbnail_id() );
				echo '</figure>';
			}
			the_content();
			wp_link_pages();
			?>
		</div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		echo '<div class="pressylo-daily-block pressylo-daily-wide">';
		comments_template();
		echo '</div>';
	}
endwhile;
get_footer();
