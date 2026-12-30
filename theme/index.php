<?php
/**
 * Shows any page until Phase 6 adds the real templates.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) {
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php
		the_content();
		wp_link_pages();
		?>
	</article>
	<?php
}

the_posts_pagination();
get_footer();
