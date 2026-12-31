<?php
/**
 * Articles of the present page: the newest large on the first page, the others
 * below one another.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type bool   $has_lead    Whether the first five stand in a block at the top.
 *     @type bool   $has_section Whether each article names its section.
 *     @type int[]  $without     Articles that stand above the list already.
 *     @type string $empty       What is said when there is nothing.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_ids     = array_values( array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) ) );
$pressylo_daily_ids     = array_values( array_diff( $pressylo_daily_ids, $args['without'] ?? array() ) );
$pressylo_daily_lead    = ! empty( $args['has_lead'] ) && ! is_paged() && count( $pressylo_daily_ids ) >= 5 ? array_splice( $pressylo_daily_ids, 0, 5 ) : array();
$pressylo_daily_options = array(
	'has_intro'   => true,
	'has_section' => ! empty( $args['has_section'] ),
	'level'       => 'h2',
);
pressylo_daily_prime( array_values( array( ...$pressylo_daily_lead, ...$pressylo_daily_ids ) ) );

if ( $pressylo_daily_lead ) :
	?>
	<div class="pressylo-daily-wide pressylo-daily-block">
		<div class="pressylo-daily-lead-grid">
			<?php
			foreach ( $pressylo_daily_lead as $pressylo_daily_number => $pressylo_daily_id ) {
				pressylo_daily_show_card(
					$pressylo_daily_id,
					'standard',
					array(
						'has_intro' => 0 === $pressylo_daily_number,
						'is_first'  => 0 === $pressylo_daily_number,
						'level'     => 'h2',
					)
				);
			}
			?>
		</div>
	</div>
<?php endif; ?>
<?php pressylo_daily_show_ad( 'section_top' ); ?>
<div class="pressylo-daily-wide pressylo-daily-with-side">
	<div>
		<?php if ( $pressylo_daily_ids ) : ?>
			<div class="pressylo-daily-ruled" data-list>
				<?php
				foreach ( $pressylo_daily_ids as $pressylo_daily_number => $pressylo_daily_id ) {
					pressylo_daily_show_card( $pressylo_daily_id, 'list', $pressylo_daily_options + array( 'is_first' => 0 === $pressylo_daily_number && ! $pressylo_daily_lead && empty( $args['without'] ) ) );
					if ( 5 === $pressylo_daily_number % 6 ) {
						pressylo_daily_show_ad( 'list_inline' );
					}
				}
				?>
			</div>
		<?php elseif ( ! $pressylo_daily_lead && empty( $args['without'] ) ) : ?>
			<p><?php echo esc_html( $args['empty'] ?? __( 'There are no articles here yet. On the right you find what is new.', 'pressylo-daily' ) ); ?></p>
		<?php endif; ?>
		<?php
		the_posts_pagination(
			array(
				'mid_size'           => 1,
				'prev_text'          => __( 'Newer', 'pressylo-daily' ),
				'next_text'          => __( 'Older', 'pressylo-daily' ),
				'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Page', 'pressylo-daily' ) . ' </span>',
			)
		);
		?>
	</div>
	<aside class="pressylo-daily-side" aria-label="<?php esc_attr_e( 'More from us', 'pressylo-daily' ); ?>">
		<section><?php pressylo_daily_show_most_read(); ?></section>
		<?php dynamic_sidebar( 'list-side' ); ?>
	</aside>
</div>
