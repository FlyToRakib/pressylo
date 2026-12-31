<?php
/**
 * The newest at the top of the front page.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, array<string, mixed>> $args Zones of the front page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $args['latest']['articles'] ) ) {
	return;
}
?>
<section class="pressylo-daily-latest">
	<h2><?php echo esc_html( $args['latest']['label'] ); ?></h2>
	<?php pressylo_daily_show_times( $args['latest']['articles'] ); ?>
	<?php pressylo_daily_show_ad( 'front_side' ); ?>
</section>
