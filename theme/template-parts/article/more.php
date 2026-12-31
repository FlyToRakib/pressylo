<?php
/**
 * Related articles, newsletter and comments.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type int $id The article.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_related = pressylo_daily_get_related( $args['id'] );
$pressylo_daily_section = pressylo_daily_get_article( $args['id'] )['section']['id'] ?? 0;
$pressylo_daily_next    = $pressylo_daily_section ? array_values( array_diff( pressylo_daily_get_latest( 8, $pressylo_daily_section ), array( $args['id'], ...$pressylo_daily_related ) ) )[0] ?? 0 : 0;
pressylo_daily_prime( array_values( array_filter( array( $pressylo_daily_next, ...$pressylo_daily_related ) ) ) );
?>
<div class="pressylo-daily-more">
	<?php if ( $pressylo_daily_next ) : ?>
		<section class="pressylo-daily-block pressylo-daily-wide pressylo-daily-next">
			<?php
			pressylo_daily_show_block_head( __( 'Next story', 'pressylo-daily' ) );
			pressylo_daily_show_card( $pressylo_daily_next, 'list', array( 'has_intro' => true ) );
			?>
		</section>
	<?php endif; ?>
	<?php if ( $pressylo_daily_related ) : ?>
		<section class="pressylo-daily-block pressylo-daily-wide">
			<?php pressylo_daily_show_block_head( __( 'Related stories', 'pressylo-daily' ) ); ?>
			<div class="pressylo-daily-grid">
				<?php
				foreach ( $pressylo_daily_related as $pressylo_daily_id ) {
					pressylo_daily_show_card( $pressylo_daily_id );
				}
				?>
			</div>
		</section>
	<?php endif; ?>
	<div class="pressylo-daily-wide"><?php get_template_part( 'template-parts/site/reader-services' ); ?></div>
</div>
<?php
if ( comments_open() || get_comments_number() ) {
	echo '<div class="pressylo-daily-block pressylo-daily-wide">';
	comments_template();
	echo '</div>';
}
