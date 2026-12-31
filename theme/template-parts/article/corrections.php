<?php
/**
 * What was wrong in this article. It stands above the text.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( pressylo_daily_ask_plugin( 'corrections' ) as $pressylo_daily_correction ) :
	?>
	<div class="pressylo-daily-box pressylo-daily-box--correction" role="note">
		<h2><?php echo esc_html( $pressylo_daily_correction['label'] ); ?></h2>
		<?php echo wp_kses_post( $pressylo_daily_correction['body_html'] ); ?>
		<?php pressylo_daily_show_time( $pressylo_daily_correction['published_at'], 'full' ); ?>
	</div>
	<?php
endforeach;
