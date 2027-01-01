<?php
/**
 * Authors, times and tools.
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

$pressylo_daily_article = $args['article'];
$pressylo_daily_byline  = pressylo_daily_get_byline( $pressylo_daily_article['id'] );
$pressylo_daily_writers = array_values( array_filter( $pressylo_daily_byline, static fn( array $author ): bool => in_array( $author['credit_role'] ?? 'reporter', array( 'reporter', '' ), true ) ) );
$pressylo_daily_helpers = array_filter( $pressylo_daily_byline, static fn( array $author ): bool => ! in_array( $author, $pressylo_daily_writers, true ) );
$pressylo_daily_place   = '' === $pressylo_daily_article['dateline'] ? $pressylo_daily_article['place'] ?? '' : $pressylo_daily_article['dateline'];
$pressylo_daily_links   = $pressylo_daily_article['is_retracted'] ? array() : pressylo_daily_ask_plugin( 'share_links', $pressylo_daily_article['id'] );
?>
<div class="pressylo-daily-byline">
	<?php
	if ( ! empty( $pressylo_daily_writers[0]['photo_id'] ) ) {
		pressylo_daily_show_picture( $pressylo_daily_writers[0]['photo_id'], 'pressylo-daily-square', '48px' );
	}
	?>
	<div>
		<?php if ( $pressylo_daily_writers ) : ?>
			<strong><?php pressylo_daily_show_names( $pressylo_daily_writers ); ?></strong>
			<?php if ( '' !== $pressylo_daily_article['source'] ) : ?>
				<span><?php echo esc_html( $pressylo_daily_article['source'] ); ?></span>
			<?php endif; ?>
		<?php elseif ( '' !== $pressylo_daily_article['source'] ) : ?>
			<strong><?php echo esc_html( $pressylo_daily_article['source'] ); ?></strong>
		<?php endif; ?>
		<?php foreach ( $pressylo_daily_helpers as $pressylo_daily_helper ) : ?>
			<span><?php echo esc_html( $pressylo_daily_helper['role_label'] ); ?>: <?php pressylo_daily_show_names( array( $pressylo_daily_helper ) ); ?></span>
		<?php endforeach; ?>
		<div class="pressylo-daily-meta">
			<?php if ( '' !== $pressylo_daily_place ) : ?>
				<span><?php echo esc_html( $pressylo_daily_place ); ?></span>
			<?php endif; ?>
			<?php if ( (int) strtotime( $pressylo_daily_article['published_at'] ) > 0 ) : // A shared draft has no such time. ?>
				<span><?php esc_html_e( 'Published', 'pressylo-daily' ); ?> <?php pressylo_daily_show_time( $pressylo_daily_article['published_at'], 'full' ); ?></span>
			<?php endif; ?>
			<?php if ( (int) strtotime( $pressylo_daily_article['updated_at'] ) > (int) strtotime( $pressylo_daily_article['published_at'] ) ) : ?>
				<span><?php esc_html_e( 'Updated', 'pressylo-daily' ); ?> <?php pressylo_daily_show_time( $pressylo_daily_article['updated_at'], 'full' ); ?></span>
			<?php endif; ?>
			<span>
				<?php
				$pressylo_daily_minutes = $pressylo_daily_article['reading_minutes'];
				/* translators: %s: number of minutes. */
				echo esc_html( sprintf( _n( '%s minute to read', '%s minutes to read', $pressylo_daily_minutes, 'pressylo-daily' ), pressylo_daily_write_digits( number_format_i18n( $pressylo_daily_minutes ) ) ) );
				?>
			</span>
		</div>
	</div>
	<div class="pressylo-daily-tools">
		<?php if ( $pressylo_daily_links ) : ?>
			<?php $pressylo_daily_short = (string) wp_get_shortlink( $pressylo_daily_article['id'] ); ?>
			<details class="pressylo-daily-share" data-share="<?php echo esc_url( '' === $pressylo_daily_short ? $pressylo_daily_article['url'] : $pressylo_daily_short ); ?>">
				<summary class="pressylo-daily-button pressylo-daily-button--quiet pressylo-daily-button--icon" title="<?php esc_attr_e( 'Share', 'pressylo-daily' ); ?>">
					<?php pressylo_daily_show_icon( 'share' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Share', 'pressylo-daily' ); ?></span>
				</summary>
				<ul>
					<?php foreach ( $pressylo_daily_links as $pressylo_daily_link ) : ?>
						<li>
							<a href="<?php echo esc_url( $pressylo_daily_link['url'] ); ?>" target="_blank" rel="noopener nofollow">
								<?php
								pressylo_daily_show_network_icon( $pressylo_daily_link['network'] );
								echo esc_html( $pressylo_daily_link['label'] );
								?>
							</a>
						</li>
					<?php endforeach; ?>
					<li class="pressylo-daily-needs-script">
						<button type="button" data-copy>
							<?php
							pressylo_daily_show_icon( 'link' );
							pressylo_daily_show_icon( 'check' );
							?>
							<span aria-live="polite"><?php esc_html_e( 'Copy link', 'pressylo-daily' ); ?></span>
						</button>
					</li>
				</ul>
			</details>
		<?php endif; ?>
		<?php
		$pressylo_daily_sizes = array(
			'-1' => array( __( 'Smaller text', 'pressylo-daily' ), '−' ),
			'1'  => array( __( 'Larger text', 'pressylo-daily' ), '+' ),
		);
		foreach ( $pressylo_daily_sizes as $pressylo_daily_step => list( $pressylo_daily_words, $pressylo_daily_sign ) ) :
			?>
			<button type="button" class="pressylo-daily-button pressylo-daily-button--quiet pressylo-daily-button--icon pressylo-daily-needs-script" data-text-size="<?php echo esc_attr( (string) $pressylo_daily_step ); ?>" title="<?php echo esc_attr( $pressylo_daily_words ); ?>">
				<span dir="ltr" aria-hidden="true"><?php echo esc_html( _x( 'A', 'letter on the buttons for the size of the text', 'pressylo-daily' ) . $pressylo_daily_sign ); ?></span>
				<span class="screen-reader-text"><?php echo esc_html( $pressylo_daily_words ); ?></span>
			</button>
		<?php endforeach; ?>
		<?php
		/** The plugin Pressylo prints "Save" and more here. */
		do_action( 'pressylo_article_tools', $pressylo_daily_article['id'] );
		?>
		<button type="button" class="pressylo-daily-button pressylo-daily-button--quiet pressylo-daily-button--icon pressylo-daily-needs-script" data-print title="<?php esc_attr_e( 'Print', 'pressylo-daily' ); ?>">
			<?php pressylo_daily_show_icon( 'print' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Print', 'pressylo-daily' ); ?></span>
		</button>
	</div>
</div>
