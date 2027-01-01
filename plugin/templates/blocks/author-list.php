<?php
/**
 * All authors with a public page.
 *
 * @package Pressylo
 *
 * @var array<string, mixed> $args What the editor chose: "title".
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_authors = pressylo_get_authors();
if ( ! $pressylo_authors ) {
	return;
}
?>
<?php if ( '' !== $args['title'] ) : ?>
	<h2><?php echo esc_html( $args['title'] ); ?></h2>
<?php endif; ?>
<ul>
	<?php foreach ( $pressylo_authors as $pressylo_author ) : ?>
		<li>
			<?php if ( wp_attachment_is_image( $pressylo_author['photo_id'] ) ) : ?>
				<?php echo wp_get_attachment_image( $pressylo_author['photo_id'], 'thumbnail', false, array( 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="pressylo-author-letter" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $pressylo_author['name'], 0, 1 ) ) ); ?></span>
			<?php endif; ?>
			<a href="<?php echo esc_url( $pressylo_author['url'] ); ?>"><?php echo esc_html( $pressylo_author['name'] ); ?></a>
			<?php if ( '' !== $pressylo_author['job_title'] ) : ?>
				<span><?php echo esc_html( $pressylo_author['job_title'] ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
