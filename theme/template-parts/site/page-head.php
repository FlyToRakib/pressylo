<?php
/**
 * Name of a list with a short text and links.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type string  $title       Its name. May have simple HTML.
 *     @type string  $description A short text. May have simple HTML.
 *     @type array[] $links       Each with "name", "url" and perhaps "is_current".
 *     @type string  $can_follow  "section" or "topic", when readers may follow it.
 *     @type bool    $has_sponsor Whether a sponsor may stand beside the name.
 *     @type string  $feed_url    Address of the feed of this list.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<header class="pressylo-daily-wide pressylo-daily-page-head">
	<?php pressylo_daily_show_breadcrumbs(); ?>
	<h1><?php echo wp_kses_post( $args['title'] ); ?></h1>
	<?php
	if ( ! empty( $args['has_sponsor'] ) ) {
		// On a line of its own, so it does not push the buttons away when it arrives.
		echo '<div>';
		pressylo_daily_show_ad( 'sponsor_line' );
		echo '</div>';
	}
	?>
	<?php if ( ! empty( $args['description'] ) ) : ?>
		<div class="pressylo-daily-page-head__text"><?php echo wp_kses_post( $args['description'] ); ?></div>
	<?php endif; ?>
	<?php
	if ( ! empty( $args['can_follow'] ) ) {
		/** The plugin Pressylo prints the button to follow this page here. */
		do_action( 'pressylo_follow_button', $args['can_follow'], get_queried_object_id() );
	}
	?>
	<?php pressylo_daily_show_feed_link( $args['feed_url'] ?? '' ); ?>
	<?php if ( ! empty( $args['links'] ) ) : ?>
		<nav aria-label="<?php echo esc_attr( wp_strip_all_tags( $args['title'] ) ); ?>">
			<ul class="pressylo-daily-plain-list">
				<?php foreach ( $args['links'] as $pressylo_daily_link ) : ?>
					<li><a href="<?php echo esc_url( $pressylo_daily_link['url'] ); ?>"<?php echo empty( $pressylo_daily_link['is_current'] ) ? '' : ' aria-current="page"'; ?>><?php echo esc_html( $pressylo_daily_link['name'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
