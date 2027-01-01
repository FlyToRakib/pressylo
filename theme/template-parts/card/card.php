<?php
/**
 * An article in a list.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array  $article     From pressylo_daily_get_article().
 *     @type string $kind        "lead", "standard", "compact", "headline" or "list".
 *     @type bool   $has_intro   Whether the standfirst is shown.
 *     @type bool   $has_section Whether the section is named.
 *     @type bool   $is_first    Whether its picture is the first large one of the page.
 *     @type string $level       "h2" or "h3".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_article = $args['article'];
$pressylo_daily_kind    = $args['kind'];
$pressylo_daily_level   = 'h2' === ( $args['level'] ?? '' ) ? 'h2' : 'h3';
$pressylo_daily_picture = 'headline' === $pressylo_daily_kind ? 0 : $pressylo_daily_article['image_id'];
$pressylo_daily_badge   = in_array( $pressylo_daily_article['format'], array( 'video', 'audio', 'gallery' ), true );
$pressylo_daily_is_live = ! empty( $pressylo_daily_article['is_live'] );
$pressylo_daily_sizes   = array(
	'lead'     => '(min-width: 1200px) 680px, (min-width: 900px) 62vw, 100vw',
	'standard' => '(min-width: 1200px) 400px, (min-width: 600px) 50vw, 116px',
	'compact'  => '116px',
	'list'     => '(min-width: 600px) 240px, 100vw',
);
?>
<article class="pressylo-daily-card pressylo-daily-card--<?php echo esc_attr( $pressylo_daily_kind . ( $pressylo_daily_picture ? '' : ' has-no-picture' ) ); ?>">
	<?php if ( $pressylo_daily_picture ) : ?>
		<div class="pressylo-daily-picture">
			<?php pressylo_daily_show_picture( $pressylo_daily_picture, 'lead' === $pressylo_daily_kind ? 'pressylo-daily-lead' : 'pressylo-daily-card', $pressylo_daily_sizes[ $pressylo_daily_kind ], ! empty( $args['is_first'] ) ); ?>
			<?php if ( $pressylo_daily_badge && 'compact' !== $pressylo_daily_kind ) : ?>
				<span class="pressylo-daily-badge">
					<?php
					$pressylo_daily_count = 'gallery' === $pressylo_daily_article['format'] ? count( $pressylo_daily_article['lead_media']['attachment_ids'] ?? array() ) : 0;
					/* translators: %s: number of pictures in a photo gallery. */
					echo esc_html( $pressylo_daily_count ? sprintf( _n( '%s picture', '%s pictures', $pressylo_daily_count, 'pressylo-daily' ), pressylo_daily_write_digits( number_format_i18n( $pressylo_daily_count ) ) ) : $pressylo_daily_article['label'] );
					?>
				</span>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( 'list' === $pressylo_daily_kind ) : ?>
		<div class="pressylo-daily-card__words">
	<?php endif; ?>
	<?php if ( '' !== $pressylo_daily_article['label'] && ( ! $pressylo_daily_badge || ! $pressylo_daily_picture || 'compact' === $pressylo_daily_kind ) ) : ?>
		<span class="pressylo-daily-meta pressylo-daily-label<?php echo $pressylo_daily_is_live ? ' pressylo-daily-label--live' : ''; ?>"><?php echo esc_html( $pressylo_daily_article['label'] ); ?></span>
	<?php endif; ?>
	<<?php echo esc_html( $pressylo_daily_level ); ?> class="pressylo-daily-card__title"><a href="<?php echo esc_url( $pressylo_daily_article['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_article['front_headline'] ); ?></a></<?php echo esc_html( $pressylo_daily_level ); ?>>
	<?php if ( ! empty( $args['has_intro'] ) && '' !== $pressylo_daily_article['standfirst'] ) : ?>
		<p class="pressylo-daily-card__intro"><?php echo esc_html( wp_trim_words( $pressylo_daily_article['standfirst'], 40 ) ); ?></p>
	<?php endif; ?>
	<div class="pressylo-daily-meta">
		<?php if ( ! empty( $args['has_section'] ) && '' !== $pressylo_daily_article['section']['name'] ) : ?>
			<span class="pressylo-daily-label"><?php echo esc_html( $pressylo_daily_article['section']['name'] ); ?></span>
		<?php endif; ?>
		<?php pressylo_daily_show_time( $pressylo_daily_article['published_at'] ); ?>
	</div>
	<?php if ( 'list' === $pressylo_daily_kind ) : ?>
		</div>
	<?php endif; ?>
</article>
