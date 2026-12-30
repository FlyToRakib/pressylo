<?php
/**
 * Where this article stands in its special coverage.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type int $id The article.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_series = pressylo_daily_ask_plugin( 'article_series', $args['id'] );
if ( ! $pressylo_daily_series ) {
	return;
}
$pressylo_daily_steps = array_filter(
	array(
		__( 'Before', 'pressylo-daily' ) => $pressylo_daily_series['previous'] ? pressylo_daily_get_article( $pressylo_daily_series['previous'] ) : array(),
		__( 'Next', 'pressylo-daily' )   => $pressylo_daily_series['next'] ? pressylo_daily_get_article( $pressylo_daily_series['next'] ) : array(),
	)
);
?>
<nav class="pressylo-daily-box pressylo-daily-series" aria-label="<?php esc_attr_e( 'Special coverage', 'pressylo-daily' ); ?>">
	<p>
		<a href="<?php echo esc_url( $pressylo_daily_series['url'] ); ?>"><?php echo esc_html( $pressylo_daily_series['title'] ); ?></a>
		<span class="pressylo-daily-meta">
			<?php
			/* translators: 1: number of this article, 2: how many there are. */
			echo esc_html( pressylo_daily_write_digits( sprintf( __( 'Part %1$d of %2$d', 'pressylo-daily' ), $pressylo_daily_series['number'], count( $pressylo_daily_series['articles'] ) ) ) );
			?>
		</span>
	</p>
	<ul class="pressylo-daily-plain-list">
		<?php foreach ( $pressylo_daily_steps as $pressylo_daily_name => $pressylo_daily_step ) : ?>
			<li><span class="pressylo-daily-meta"><?php echo esc_html( $pressylo_daily_name ); ?></span> <a href="<?php echo esc_url( $pressylo_daily_step['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_step['front_headline'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</nav>
