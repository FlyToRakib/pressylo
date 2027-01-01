<?php
/**
 * Picture, video, sound or gallery at the top of an article.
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

$pressylo_daily_image  = $args['article']['image_id'];
$pressylo_daily_media  = pressylo_daily_ask_plugin( 'lead_media', $args['article']['id'] );
$pressylo_daily_player = (string) ( $pressylo_daily_media['player_html'] ?? '' );
$pressylo_daily_images = $pressylo_daily_media['image_ids'] ?? array();

if ( $pressylo_daily_images ) :
	?>
	<div class="pressylo-daily-article-lead pressylo-daily-article-lead--wide pressylo-daily-gallery" id="pictures">
		<?php foreach ( $pressylo_daily_images as $pressylo_daily_number => $pressylo_daily_id ) : ?>
			<figure class="pressylo-daily-figure" id="picture-<?php echo esc_attr( (string) ( $pressylo_daily_number + 1 ) ); ?>">
				<?php
				pressylo_daily_show_picture( $pressylo_daily_id, '1536x1536', '(min-width: 1332px) 948px, (min-width: 1200px) calc(100vw - 364px), (min-width: 760px) 728px, 100vw', 0 === $pressylo_daily_number, true );
				pressylo_daily_show_caption( $pressylo_daily_id );
				?>
			</figure>
		<?php endforeach; ?>
	</div>
	<?php
elseif ( '' !== $pressylo_daily_player ) :
	?>
	<figure class="pressylo-daily-article-lead<?php echo 'video' === $pressylo_daily_media['kind'] ? ' pressylo-daily-article-lead--wide' : ''; ?> pressylo-daily-figure pressylo-daily-figure--<?php echo esc_attr( $pressylo_daily_media['kind'] ); ?>">
		<?php echo $pressylo_daily_player; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Finished player, made by WordPress or escaped by the plugin. ?>
		<?php pressylo_daily_show_player_caption( $pressylo_daily_media ); ?>
	</figure>
	<?php
elseif ( $pressylo_daily_image ) :
	?>
	<figure class="pressylo-daily-article-lead pressylo-daily-figure">
		<div class="pressylo-daily-picture">
			<?php pressylo_daily_show_picture( $pressylo_daily_image, 'pressylo-daily-lead', '(min-width: 1332px) 728px, (min-width: 1200px) calc(100vw - 576px), (min-width: 760px) 728px, 100vw', true, true ); ?>
		</div>
		<?php pressylo_daily_show_caption( $pressylo_daily_image ); ?>
	</figure>
	<?php
endif;
