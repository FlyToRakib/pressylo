<?php
/**
 * One other article.
 *
 * @package Pressylo
 *
 * @var array<string, mixed> $args What the editor chose: "articleId".
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_story = $args['articleId'] > 0 && get_the_ID() !== $args['articleId'] ? pressylo_get_article( $args['articleId'] ) : array();
if ( ! $pressylo_story || $pressylo_story['is_retracted'] ) {
	return;
}
?>
<p>
	<strong><?php esc_html_e( 'Read also:', 'pressylo' ); ?></strong>
	<a href="<?php echo esc_url( $pressylo_story['url'] ); ?>"><?php echo wp_kses_post( $pressylo_story['headline'] ); ?></a>
</p>
