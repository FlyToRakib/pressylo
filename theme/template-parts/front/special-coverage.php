<?php
/**
 * Special coverage: its picture and text, and the newest articles about it.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type string $label        Its title.
 *     @type string $url          Its page.
 *     @type string $introduction What it is about.
 *     @type int    $cover_id     Its picture. 0 for none.
 *     @type int[]  $articles     Articles in their order.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="pressylo-daily-block pressylo-daily-coverage">
	<div class="pressylo-daily-wide">
		<div class="pressylo-daily-coverage__about">
			<?php
			if ( ! empty( $args['cover_id'] ) ) {
				pressylo_daily_show_picture( (int) $args['cover_id'], 'pressylo-daily-card', '(min-width: 900px) 300px, 100vw' );
			}
			?>
			<div>
				<span class="pressylo-daily-label"><?php esc_html_e( 'Special coverage', 'pressylo-daily' ); ?></span>
				<h2><a href="<?php echo esc_url( $args['url'] ); ?>"><?php echo esc_html( $args['label'] ); ?></a></h2>
				<?php if ( ! empty( $args['introduction'] ) ) : ?>
					<p><?php echo esc_html( wp_trim_words( $args['introduction'], 40 ) ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<div class="pressylo-daily-grid">
			<?php
			foreach ( $args['articles'] as $pressylo_daily_id ) {
				pressylo_daily_show_card( $pressylo_daily_id );
			}
			?>
		</div>
	</div>
</section>
