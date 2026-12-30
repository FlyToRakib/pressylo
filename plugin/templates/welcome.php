<?php
/**
 * First page of Pressylo in the admin area.
 *
 * @var array{newsroom_url: string, steps: list<array{string, string, string}>, status_url: string} $page
 *
 * @package Pressylo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Welcome to Pressylo', 'pressylo' ); ?></h1>
	<p><?php esc_html_e( 'Your newspaper is made in the Newsroom. It has its own page, so your team never needs the WordPress admin area.', 'pressylo' ); ?></p>
	<p>
		<a class="button button-primary button-hero" href="<?php echo esc_url( $page['newsroom_url'] ); ?>"><?php esc_html_e( 'Open the Newsroom', 'pressylo' ); ?></a>
	</p>
	<h2><?php esc_html_e( 'Good first steps', 'pressylo' ); ?></h2>
	<ol>
		<?php foreach ( $page['steps'] as list( $pressylo_title, $pressylo_text, $pressylo_url ) ) : ?>
			<li><a href="<?php echo esc_url( $pressylo_url ); ?>"><strong><?php echo esc_html( $pressylo_title ); ?></strong></a><br><?php echo esc_html( $pressylo_text ); ?></li>
		<?php endforeach; ?>
	</ol>
	<p><a href="<?php echo esc_url( $page['status_url'] ); ?>"><?php esc_html_e( 'Look at the status of Pressylo', 'pressylo' ); ?></a></p>
</div>
