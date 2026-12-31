<?php
/**
 * Special coverage: all of it, or one package.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page    = pressylo_daily_ask_plugin( 'page' );
$pressylo_daily_package = $pressylo_daily_page['package'];

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title'       => esc_html( $pressylo_daily_page['title'] ),
		'description' => $pressylo_daily_package ? wpautop( esc_html( $pressylo_daily_package['introduction'] ) ) : '',
		'has_sponsor' => (bool) $pressylo_daily_package,
	)
);
if ( $pressylo_daily_package ) :
	$pressylo_daily_ids = $pressylo_daily_package['articles'];
	pressylo_daily_prime( $pressylo_daily_ids );
	if ( $pressylo_daily_package['cover_id'] ) :
		?>
		<figure class="pressylo-daily-wide pressylo-daily-figure pressylo-daily-coverage__cover">
			<?php
			pressylo_daily_show_picture( $pressylo_daily_package['cover_id'], '1536x1536', '(min-width: 1280px) 1280px, 100vw', true, true );
			pressylo_daily_show_caption( $pressylo_daily_package['cover_id'] );
			?>
		</figure>
		<?php
	endif;
	if ( $pressylo_daily_package['live_article_id'] ) {
		get_template_part(
			'template-parts/front/live-now',
			null,
			array(
				'label'    => __( 'Live', 'pressylo-daily' ),
				'articles' => array( $pressylo_daily_package['live_article_id'] ),
			)
		);
	}
	if ( ! empty( $pressylo_daily_package['timeline'] ) ) :
		?>
		<section class="pressylo-daily-wide pressylo-daily-block" aria-labelledby="pressylo-daily-timeline">
			<h2 id="pressylo-daily-timeline"><?php esc_html_e( 'Timeline', 'pressylo-daily' ); ?></h2>
			<ol class="pressylo-daily-timeline pressylo-daily-plain-list">
				<?php foreach ( $pressylo_daily_package['timeline'] as $pressylo_daily_moment ) : ?>
					<li>
						<h3><?php echo esc_html( $pressylo_daily_moment['moment'] ); ?></h3>
						<p><?php echo esc_html( $pressylo_daily_moment['text'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
	endif;
	?>
	<ol class="pressylo-daily-wide pressylo-daily-block pressylo-daily-plain-list pressylo-daily-ruled">
		<?php foreach ( $pressylo_daily_ids as $pressylo_daily_number => $pressylo_daily_id ) : ?>
			<li>
				<?php
				pressylo_daily_show_card(
					$pressylo_daily_id,
					'list',
					array(
						'has_intro' => true,
						'level'     => 'h2',
					)
				);
				if ( 5 === $pressylo_daily_number % 6 && isset( $pressylo_daily_ids[ $pressylo_daily_number + 1 ] ) ) {
					pressylo_daily_show_ad( 'list_inline' );
				}
				?>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php pressylo_daily_show_ad( 'article_end' ); ?>
<?php else : ?>
	<div class="pressylo-daily-wide pressylo-daily-block">
		<ul class="pressylo-daily-grid pressylo-daily-plain-list">
			<?php foreach ( $pressylo_daily_page['packages'] as $pressylo_daily_item ) : ?>
				<li class="pressylo-daily-card pressylo-daily-card--standard">
					<?php if ( $pressylo_daily_item['cover_id'] ) : ?>
						<div class="pressylo-daily-picture"><?php pressylo_daily_show_picture( $pressylo_daily_item['cover_id'], 'pressylo-daily-card', '(min-width: 600px) 400px, 100vw' ); ?></div>
					<?php endif; ?>
					<h2 class="pressylo-daily-card__title"><a href="<?php echo esc_url( $pressylo_daily_item['url'] ); ?>"><?php echo esc_html( $pressylo_daily_item['title'] ); ?></a></h2>
					<div class="pressylo-daily-meta"><?php pressylo_daily_show_time( $pressylo_daily_item['published_at'] ); ?></div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		if ( $pressylo_daily_page['packages'] ) {
			pressylo_daily_show_ad( 'list_inline' );
		} else {
			echo '<p>' . esc_html__( 'There is no special coverage at the moment.', 'pressylo-daily' ) . '</p>';
		}
		?>
		<?php pressylo_daily_show_page_links( $pressylo_daily_page['has_more'] ); ?>
	</div>
<?php endif; ?>
<?php
get_footer();
