<?php
/**
 * An opinion with the face of its author.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array $article From pressylo_daily_get_article().
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_article = $args['article'];
$pressylo_daily_byline  = pressylo_daily_get_byline( $pressylo_daily_article['id'] );
$pressylo_daily_photo   = (int) ( $pressylo_daily_byline[0]['photo_id'] ?? 0 );
?>
<article class="pressylo-daily-card pressylo-daily-card--opinion<?php echo $pressylo_daily_photo ? '' : ' has-no-picture'; ?>">
	<?php
	if ( $pressylo_daily_photo ) {
		pressylo_daily_show_picture( $pressylo_daily_photo, 'pressylo-daily-square', '76px' );
	}
	?>
	<div>
		<h3 class="pressylo-daily-card__title"><a href="<?php echo esc_url( $pressylo_daily_article['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_article['front_headline'] ); ?></a></h3>
		<div class="pressylo-daily-meta"><?php echo esc_html( wp_sprintf( '%l', array_column( $pressylo_daily_byline, 'name' ) ) ); ?></div>
	</div>
</article>
