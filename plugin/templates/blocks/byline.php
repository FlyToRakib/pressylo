<?php
/**
 * Who made this article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_names = pressylo_get_byline();
if ( ! $pressylo_names ) {
	return;
}
?>
<ul>
	<?php foreach ( $pressylo_names as $pressylo_name ) : ?>
		<li>
			<?php if ( '' === $pressylo_name['url'] ) : ?>
				<?php echo esc_html( $pressylo_name['name'] ); ?>
			<?php else : ?>
				<a href="<?php echo esc_url( $pressylo_name['url'] ); ?>" rel="author"><?php echo esc_html( $pressylo_name['name'] ); ?></a>
			<?php endif; ?>
			<?php if ( 'author' !== $pressylo_name['credit_role'] ) : ?>
				<span><?php echo esc_html( $pressylo_name['role_label'] ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
