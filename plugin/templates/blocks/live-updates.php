<?php
/**
 * The newest entries of a live blog.
 *
 * @package Pressylo
 *
 * @var array<string, mixed> $args What the editor chose: "articleId" and "count".
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_story = $args['articleId'] > 0 && get_the_ID() !== $args['articleId'] ? pressylo_get_article( $args['articleId'] ) : array();
$pressylo_live  = $pressylo_story ? pressylo_get_live_updates( $args['articleId'], max( 1, min( 10, $args['count'] ) ) ) : array();
if ( empty( $pressylo_live['updates'] ) ) {
	return;
}
?>
<p>
	<strong><?php echo esc_html( $pressylo_live['label'] ); ?></strong>
	<a href="<?php echo esc_url( $pressylo_story['url'] ); ?>"><?php echo wp_kses_post( $pressylo_story['headline'] ); ?></a>
</p>
<ol>
	<?php foreach ( $pressylo_live['updates'] as $pressylo_update ) : ?>
		<li>
			<time datetime="<?php echo esc_attr( $pressylo_update['published_at'] ); ?>"><?php echo esc_html( (string) wp_date( (string) get_option( 'time_format' ), (int) strtotime( $pressylo_update['published_at'] ) ) ); ?></time>
			<a href="<?php echo esc_url( $pressylo_story['url'] . '#update-' . $pressylo_update['id'] ); ?>"><?php echo esc_html( '' === $pressylo_update['headline'] ? wp_trim_words( $pressylo_update['body_html'], 20 ) : $pressylo_update['headline'] ); ?></a>
		</li>
	<?php endforeach; ?>
</ol>
