<?php
/**
 * Topics of the day.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_topics = pressylo_daily_ask_plugin( 'trending_topics' );
if ( ! $pressylo_daily_topics ) {
	return;
}
?>
<nav class="pressylo-daily-wide pressylo-daily-topics" aria-labelledby="pressylo-daily-topics">
	<span id="pressylo-daily-topics"><?php esc_html_e( 'Topics today', 'pressylo-daily' ); ?></span>
	<ul>
		<?php foreach ( $pressylo_daily_topics as $pressylo_daily_topic ) : ?>
			<li><a href="<?php echo esc_url( $pressylo_daily_topic['url'] ); ?>"><?php echo esc_html( $pressylo_daily_topic['label'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</nav>
