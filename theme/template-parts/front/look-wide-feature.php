<?php
/**
 * One story over the full width.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type string $label    Name of the block.
 *     @type string $url      Where more of it is.
 *     @type int[]  $articles Articles in their order.
 *     @type bool   $is_first Whether it is the first picture of the page.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( $args['articles'] as $pressylo_daily_id ) :
	$pressylo_daily_article = pressylo_daily_get_article( $pressylo_daily_id );
	if ( ! $pressylo_daily_article ) {
		continue;
	}
	?>
	<section class="pressylo-daily-feature">
		<?php
		if ( $pressylo_daily_article['image_id'] ) {
			pressylo_daily_show_picture( $pressylo_daily_article['image_id'], '1536x1536', '100vw', ! empty( $args['is_first'] ) );
		}
		?>
		<div class="pressylo-daily-wide pressylo-daily-feature__words">
			<strong><?php echo esc_html( $args['label'] ); ?></strong>
			<h2><a href="<?php echo esc_url( $pressylo_daily_article['url'] ); ?>"><?php echo wp_kses_post( '' === pressylo_daily_get_own_headline( $pressylo_daily_id ) ? $pressylo_daily_article['front_headline'] : esc_html( pressylo_daily_get_own_headline( $pressylo_daily_id ) ) ); ?></a></h2>
			<?php if ( '' !== $pressylo_daily_article['standfirst'] ) : ?>
				<p><?php echo esc_html( $pressylo_daily_article['standfirst'] ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
endforeach;
