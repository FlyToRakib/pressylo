<?php
/**
 * Topics of an article and who wrote it.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array $article From pressylo_daily_get_article().
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_authors = array_filter( array_map( static fn( array $author ): array => pressylo_daily_get_author_profile( $author['id'] ), pressylo_daily_get_byline( $args['article']['id'] ) ), static fn( array $author ): bool => '' !== trim( $author['biography'] ?? '' ) );
$pressylo_daily_topics  = get_the_tag_list( '<ul class="pressylo-daily-plain-list pressylo-daily-tags"><li>', '</li><li>', '</li></ul>' );
?>
<div class="pressylo-daily-article-end">
	<?php if ( is_string( $pressylo_daily_topics ) && '' !== $pressylo_daily_topics ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Topics of this article', 'pressylo-daily' ); ?>"><?php echo wp_kses_post( $pressylo_daily_topics ); ?></nav>
	<?php endif; ?>
	<?php foreach ( $pressylo_daily_authors as $pressylo_daily_author ) : ?>
		<section class="pressylo-daily-about-author">
			<?php
			if ( $pressylo_daily_author['photo_id'] ) {
				pressylo_daily_show_picture( $pressylo_daily_author['photo_id'], 'pressylo-daily-square', '64px' );
			}
			?>
			<div>
				<h2><a href="<?php echo esc_url( $pressylo_daily_author['url'] ); ?>"><?php echo esc_html( $pressylo_daily_author['name'] ); ?></a></h2>
				<?php if ( '' !== $pressylo_daily_author['job_title'] ) : ?>
					<p class="pressylo-daily-meta"><?php echo esc_html( $pressylo_daily_author['job_title'] ); ?></p>
				<?php endif; ?>
				<p><?php echo esc_html( wp_trim_words( $pressylo_daily_author['biography'], 50 ) ); ?></p>
			</div>
		</section>
	<?php endforeach; ?>
</div>
