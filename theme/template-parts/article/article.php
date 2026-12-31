<?php
/**
 * An article from its headline to its topics.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array $article From pressylo_daily_get_article(). Empty for other kinds of posts.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_article = $args['article'] ? $args['article'] : pressylo_daily_make_article( (int) get_the_ID() );
$pressylo_daily_kind    = array(
	'opinion'   => 'opinion',
	'editorial' => 'opinion',
	'sponsored' => 'sponsored',
)[ $pressylo_daily_article['is_sponsored'] ? 'sponsored' : $pressylo_daily_article['format'] ] ?? 'standard';
$pressylo_daily_outline = post_password_required() || $pressylo_daily_article['is_retracted'] ? array() : pressylo_daily_ask_plugin( 'article_outline' );
$pressylo_daily_parts   = array( 'article' => $pressylo_daily_article );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( "pressylo-daily-article pressylo-daily-article--{$pressylo_daily_kind}" ); ?><?php pressylo_daily_show_language( $pressylo_daily_article['language'] ?? '' ); ?>>
	<div class="pressylo-daily-wide pressylo-daily-article-grid">
		<?php
		get_template_part( 'template-parts/article/header', null, $pressylo_daily_parts );
		if ( ! post_password_required() && ! $pressylo_daily_article['is_retracted'] ) {
			get_template_part( 'template-parts/article/lead-media', null, $pressylo_daily_parts );
			pressylo_daily_show_ad( 'article_top' );
		}
		?>
		<?php if ( count( $pressylo_daily_outline ) >= 3 ) : ?>
			<details class="pressylo-daily-contents" open>
				<summary><?php esc_html_e( 'In this article', 'pressylo-daily' ); ?></summary>
				<nav aria-label="<?php esc_attr_e( 'In this article', 'pressylo-daily' ); ?>">
					<ul class="pressylo-daily-plain-list">
						<?php foreach ( $pressylo_daily_outline as $pressylo_daily_heading ) : ?>
							<li><a href="#<?php echo esc_attr( $pressylo_daily_heading['id'] ); ?>"><?php echo esc_html( $pressylo_daily_heading['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			</details>
		<?php endif; ?>
		<div class="pressylo-daily-text entry-content">
			<?php
			get_template_part( 'template-parts/article/corrections' );
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="pressylo-daily-pages" aria-label="' . esc_attr__( 'Pages of this article', 'pressylo-daily' ) . '">',
					'after'  => '</nav>',
				)
			);
			get_template_part( 'template-parts/article/series', null, array( 'id' => $pressylo_daily_article['id'] ) );
			pressylo_daily_show_ad( 'article_end' );
			get_template_part( 'template-parts/article/end', null, $pressylo_daily_parts );
			?>
		</div>
		<aside class="pressylo-daily-article-side" aria-label="<?php esc_attr_e( 'More from us', 'pressylo-daily' ); ?>">
			<?php pressylo_daily_show_ad( 'article_side' ); ?>
			<section><?php pressylo_daily_show_most_read(); ?></section>
			<?php dynamic_sidebar( 'article-side' ); ?>
		</aside>
	</div>
</article>
