<?php
/**
 * What is breaking now.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_items = pressylo_get_breaking_items();
if ( ! $pressylo_items ) {
	return;
}
?>
<strong><?php esc_html_e( 'Breaking news', 'pressylo' ); ?></strong>
<ul>
	<?php foreach ( $pressylo_items as $pressylo_item ) : ?>
		<li>
			<?php if ( '' === $pressylo_item['url'] ) : ?>
				<?php echo esc_html( $pressylo_item['text'] ); ?>
			<?php else : ?>
				<a href="<?php echo esc_url( $pressylo_item['url'] ); ?>"><?php echo esc_html( $pressylo_item['text'] ); ?></a>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
