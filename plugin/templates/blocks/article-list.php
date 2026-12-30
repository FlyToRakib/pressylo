<?php
/**
 * The newest articles.
 *
 * @package Pressylo
 *
 * @var array<string, mixed> $args What the editor chose: "title", "sectionId" and "count".
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_ids = pressylo_get_latest_articles(
	array(
		'limit'      => max( 1, min( 20, $args['count'] ) ),
		'section_id' => $args['sectionId'],
	)
);
if ( ! $pressylo_ids ) {
	return;
}
pressylo_prime_articles( $pressylo_ids );
?>
<?php if ( '' !== $args['title'] ) : ?>
	<h3><?php echo esc_html( $args['title'] ); ?></h3>
<?php endif; ?>
<ul>
	<?php foreach ( array_filter( array_map( 'pressylo_get_article', $pressylo_ids ) ) as $pressylo_story ) : ?>
		<li>
			<a href="<?php echo esc_url( $pressylo_story['url'] ); ?>"><?php echo wp_kses_post( $pressylo_story['headline'] ); ?></a>
			<time datetime="<?php echo esc_attr( $pressylo_story['published_at'] ); ?>"><?php echo esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $pressylo_story['published_at'] ) ) ); ?></time>
		</li>
	<?php endforeach; ?>
</ul>
