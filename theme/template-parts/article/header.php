<?php
/**
 * Headline, standfirst, authors, times and tools of an article.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type array $article From pressylo_daily_get_article().
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_article = $args['article'];
?>
<header class="pressylo-daily-article-head-area">
	<div class="pressylo-daily-wide">
		<div class="pressylo-daily-article-head">
			<?php pressylo_daily_show_breadcrumbs(); ?>
			<?php if ( '' !== $pressylo_daily_article['label'] ) : ?>
				<strong class="pressylo-daily-kicker<?php echo empty( $pressylo_daily_article['is_live'] ) ? '' : ' pressylo-daily-label--live'; ?>"><?php echo esc_html( $pressylo_daily_article['label'] ); ?></strong>
			<?php endif; ?>
			<?php if ( ! empty( $pressylo_daily_article['sponsor']['name'] ) ) : ?>
				<span class="pressylo-daily-kicker"><?php echo esc_html( $pressylo_daily_article['sponsor']['name'] ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $pressylo_daily_article['kicker'] ) : ?>
				<span class="pressylo-daily-kicker"><?php echo esc_html( $pressylo_daily_article['kicker'] ); ?></span>
			<?php endif; ?>
			<h1><?php the_title(); ?></h1>
			<?php
			if ( 'live_blog' === $pressylo_daily_article['format'] ) {
				pressylo_daily_show_ad( 'sponsor_line' );
			}
			?>
			<?php if ( '' !== $pressylo_daily_article['standfirst'] ) : ?>
				<p class="pressylo-daily-standfirst"><?php echo esc_html( $pressylo_daily_article['standfirst'] ); ?></p>
			<?php endif; ?>
			<?php
			if ( ! $pressylo_daily_article['is_retracted'] ) {
				get_template_part( 'template-parts/article/format-box', null, $args );
			}
			?>
			<?php if ( $pressylo_daily_article['has_paid_links'] ) : ?>
				<p class="pressylo-daily-note"><?php esc_html_e( 'Some links in this text are paid. We get money when you buy something there. This does not change what we write.', 'pressylo-daily' ); ?></p>
			<?php endif; ?>
			<?php if ( $pressylo_daily_article['is_ai_labelled'] ) : ?>
				<p class="pressylo-daily-note"><?php esc_html_e( 'Artificial intelligence helped with this text. An editor has checked it.', 'pressylo-daily' ); ?></p>
			<?php endif; ?>
			<?php get_template_part( 'template-parts/article/byline', null, $args ); ?>
		</div>
	</div>
</header>
