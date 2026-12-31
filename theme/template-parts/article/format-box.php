<?php
/**
 * Rating of a review, claim and result of a fact check, person of an interview.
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

$pressylo_daily_format = $args['article']['format'];
$pressylo_daily_fields = $args['article']['format_fields'];
$pressylo_daily_result = $args['article']['verdict'] ?? '';

if ( 'review' === $pressylo_daily_format && ( ! empty( $pressylo_daily_fields['reviewed_item'] ) || ! empty( $pressylo_daily_fields['rating'] ) ) ) :
	$pressylo_daily_rating = min( 5, (float) ( $pressylo_daily_fields['rating'] ?? 0 ) );
	?>
	<div class="pressylo-daily-format-box">
		<?php if ( ! empty( $pressylo_daily_fields['reviewed_item'] ) ) : ?>
			<strong><?php echo esc_html( $pressylo_daily_fields['reviewed_item'] ); ?></strong>
		<?php endif; ?>
		<?php if ( $pressylo_daily_rating > 0 ) : ?>
			<span class="pressylo-daily-stars" style="--pressylo-daily-stars:<?php echo esc_attr( (string) round( $pressylo_daily_rating * 20 ) ); ?>%" aria-hidden="true">★★★★★</span>
			<span>
				<?php
				/* translators: %s: number of stars. */
				echo esc_html( sprintf( __( '%s of 5 stars', 'pressylo-daily' ), pressylo_daily_write_digits( number_format_i18n( $pressylo_daily_rating, floor( $pressylo_daily_rating ) === $pressylo_daily_rating ? 0 : 1 ) ) ) );
				?>
			</span>
		<?php endif; ?>
	</div>
	<?php
elseif ( 'fact_check' === $pressylo_daily_format && ! empty( $pressylo_daily_fields['claim'] ) ) :
	?>
	<div class="pressylo-daily-format-box">
		<p><span class="pressylo-daily-label"><?php esc_html_e( 'The claim', 'pressylo-daily' ); ?></span> <q><?php echo esc_html( $pressylo_daily_fields['claim'] ); ?></q></p>
		<?php if ( ! empty( $pressylo_daily_fields['claimed_by'] ) ) : ?>
			<p><span class="pressylo-daily-label"><?php esc_html_e( 'Who says it', 'pressylo-daily' ); ?></span> <?php echo esc_html( $pressylo_daily_fields['claimed_by'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $pressylo_daily_result ) : ?>
			<p><span class="pressylo-daily-label"><?php esc_html_e( 'Our result', 'pressylo-daily' ); ?></span> <strong class="pressylo-daily-verdict"><?php echo esc_html( $pressylo_daily_result ); ?></strong></p>
		<?php endif; ?>
	</div>
	<?php
elseif ( 'interview' === $pressylo_daily_format && ! empty( $pressylo_daily_fields['person_name'] ) ) :
	?>
	<div class="pressylo-daily-format-box">
		<span class="pressylo-daily-label"><?php esc_html_e( 'Interview with', 'pressylo-daily' ); ?></span>
		<strong><?php echo esc_html( $pressylo_daily_fields['person_name'] ); ?></strong>
		<?php if ( ! empty( $pressylo_daily_fields['person_role'] ) ) : ?>
			<span><?php echo esc_html( $pressylo_daily_fields['person_role'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php
endif;
