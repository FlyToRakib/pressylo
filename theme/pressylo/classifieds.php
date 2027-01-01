<?php
/**
 * Classifieds: all, one kind, one notice, or the form for a new one.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page   = pressylo_daily_ask_plugin( 'page' );
$pressylo_daily_notice = $pressylo_daily_page['notice'];
$pressylo_daily_links  = array_map(
	static fn( array $category ): array => array(
		'name'       => $category['label'],
		'url'        => $category['url'],
		'is_current' => ( $pressylo_daily_notice['category'] ?? $pressylo_daily_page['category'] ) === $category['key'],
	),
	$pressylo_daily_page['categories']
);

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title' => esc_html( $pressylo_daily_page['title'] ),
		'links' => $pressylo_daily_links,
	)
);
pressylo_daily_show_ad( 'section_top' );
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<?php if ( $pressylo_daily_page['is_new'] ) : ?>
		<?php
		/** The plugin Pressylo prints words and the form here. */
		do_action( 'pressylo_classified_form' );
		?>
	<?php elseif ( $pressylo_daily_notice ) : ?>
		<div class="pressylo-daily-notice">
			<?php echo wp_kses_post( wpautop( esc_html( $pressylo_daily_notice['text'] ) ) ); ?>
			<?php if ( $pressylo_daily_notice['price'] ) : ?>
				<p><strong><?php echo esc_html( $pressylo_daily_notice['price'] ); ?></strong></p>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Contact', 'pressylo-daily' ); ?></h2>
			<?php echo wp_kses_post( make_clickable( wpautop( esc_html( $pressylo_daily_notice['contact'] ) ) ) ); ?>
			<p class="pressylo-daily-meta">
				<?php
				/* translators: %s: a date. */
				echo esc_html( sprintf( __( 'Until %s', 'pressylo-daily' ), pressylo_daily_write_digits( (string) mysql2date( (string) get_option( 'date_format' ), "{$pressylo_daily_notice['ends_on']} 12:00:00" ) ) ) );
				?>
			</p>
		</div>
	<?php else : ?>
		<p class="pressylo-daily-place"><a class="pressylo-daily-button" href="<?php echo esc_url( $pressylo_daily_page['new_url'] ); ?>"><?php esc_html_e( 'Place a notice', 'pressylo-daily' ); ?></a></p>
		<ul class="pressylo-daily-grid pressylo-daily-plain-list">
			<?php foreach ( $pressylo_daily_page['notices'] as $pressylo_daily_item ) : ?>
				<li class="pressylo-daily-service">
					<span class="pressylo-daily-label"><?php echo esc_html( $pressylo_daily_item['category_label'] ); ?></span>
					<h2><a href="<?php echo esc_url( $pressylo_daily_item['url'] ); ?>"><?php echo esc_html( $pressylo_daily_item['title'] ); ?></a></h2>
					<p><?php echo esc_html( wp_html_excerpt( $pressylo_daily_item['text'], 160, '…' ) ); ?></p>
					<?php if ( $pressylo_daily_item['price'] ) : ?>
						<strong><?php echo esc_html( $pressylo_daily_item['price'] ); ?></strong>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		if ( $pressylo_daily_page['notices'] ) {
			pressylo_daily_show_ad( 'list_inline' );
		} else {
			echo '<p>' . esc_html__( 'There are no notices at the moment.', 'pressylo-daily' ) . '</p>';
		}
		?>
		<?php pressylo_daily_show_page_links( $pressylo_daily_page['has_more'] ); ?>
	<?php endif; ?>
</div>
<?php
get_footer();
