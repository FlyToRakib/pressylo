<?php
/**
 * What the search has found.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_words = trim( get_search_query( false ) );
$pressylo_daily_found = (int) $GLOBALS['wp_query']->found_posts;

get_header();
?>
<header class="pressylo-daily-wide pressylo-daily-page-head">
	<h1>
		<?php
		/* translators: %s: what was searched. */
		echo esc_html( '' === $pressylo_daily_words ? __( 'Search', 'pressylo-daily' ) : sprintf( __( 'Search: %s', 'pressylo-daily' ), $pressylo_daily_words ) );
		?>
	</h1>
	<?php get_template_part( 'template-parts/site/search-choices' ); ?>
	<?php if ( '' !== $pressylo_daily_words ) : ?>
		<p class="pressylo-daily-page-head__text">
			<?php
			/* translators: %s: number of articles. */
			echo esc_html( sprintf( _n( '%s article found', '%s articles found', $pressylo_daily_found, 'pressylo-daily' ), pressylo_daily_write_digits( number_format_i18n( $pressylo_daily_found ) ) ) );
			?>
		</p>
	<?php endif; ?>
</header>
<?php
get_template_part(
	'template-parts/site/list',
	null,
	array(
		'has_section' => true,
		'empty'       => __( 'Nothing was found. Please try fewer or other words.', 'pressylo-daily' ),
	)
);
get_footer();
