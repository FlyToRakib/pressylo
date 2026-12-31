<?php
/**
 * E-paper: the newest editions, a month, or one edition with its pages.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page    = pressylo_daily_ask_plugin( 'page' );
$pressylo_daily_edition = $pressylo_daily_page['edition'];

get_header();
get_template_part( 'template-parts/site/page-head', null, array( 'title' => esc_html( $pressylo_daily_page['title'] ) ) );
pressylo_daily_show_ad( 'section_top' );
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<?php if ( $pressylo_daily_edition ) : ?>
		<p class="pressylo-daily-epaper__tools">
			<?php if ( $pressylo_daily_edition['pdf_url'] ) : ?>
				<a class="pressylo-daily-button" href="<?php echo esc_url( $pressylo_daily_edition['pdf_url'] ); ?>"><?php esc_html_e( 'Open the PDF', 'pressylo-daily' ); ?></a>
			<?php endif; ?>
			<a class="pressylo-daily-button pressylo-daily-button--quiet" href="<?php echo esc_url( pressylo_get_page_url( 'epaper' ) ); ?>"><?php esc_html_e( 'All editions', 'pressylo-daily' ); ?></a>
		</p>
		<ol class="pressylo-daily-epaper pressylo-daily-plain-list" data-epaper>
			<?php foreach ( $pressylo_daily_edition['pages'] as $pressylo_daily_item ) : ?>
				<li>
					<a href="<?php echo esc_url( $pressylo_daily_item['url'] ); ?>">
						<img src="<?php echo esc_url( $pressylo_daily_item['small_url'] ); ?>" alt="" width="<?php echo (int) $pressylo_daily_item['width']; ?>" height="<?php echo (int) $pressylo_daily_item['height']; ?>"<?php echo $pressylo_daily_item['number'] > 4 ? ' loading="lazy"' : ''; ?>>
						<span>
							<?php
							/* translators: %d: number of a page. */
							echo esc_html( sprintf( __( 'Page %d', 'pressylo-daily' ), $pressylo_daily_item['number'] ) . ( $pressylo_daily_item['title'] ? ': ' . $pressylo_daily_item['title'] : '' ) );
							?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php elseif ( $pressylo_daily_page['editions'] ) : ?>
		<ul class="pressylo-daily-epaper pressylo-daily-plain-list">
			<?php foreach ( $pressylo_daily_page['editions'] as $pressylo_daily_item ) : ?>
				<li>
					<a href="<?php echo esc_url( $pressylo_daily_item['url'] ); ?>">
						<?php if ( $pressylo_daily_item['cover'] ) : ?>
							<img src="<?php echo esc_url( $pressylo_daily_item['cover']['small_url'] ); ?>" alt="" width="<?php echo (int) $pressylo_daily_item['cover']['width']; ?>" height="<?php echo (int) $pressylo_daily_item['cover']['height']; ?>" loading="lazy">
						<?php endif; ?>
						<span><?php echo esc_html( $pressylo_daily_item['title'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php pressylo_daily_show_ad( 'list_inline' ); ?>
		<?php pressylo_daily_show_page_links( $pressylo_daily_page['has_more'] ); ?>
		<nav class="pressylo-daily-epaper__months" aria-labelledby="pressylo-daily-months">
			<h2 id="pressylo-daily-months"><?php esc_html_e( 'Archive', 'pressylo-daily' ); ?></h2>
			<?php pressylo_daily_show_calendar( $pressylo_daily_page['calendar']['month'], $pressylo_daily_page['calendar']['days'] ); ?>
			<ul class="pressylo-daily-plain-list">
				<?php foreach ( $pressylo_daily_page['months'] as $pressylo_daily_month ) : ?>
					<li><a href="<?php echo esc_url( $pressylo_daily_month['url'] ); ?>"<?php echo $pressylo_daily_month['key'] === $pressylo_daily_page['month'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( "{$pressylo_daily_month['label']} {$pressylo_daily_month['year']}" ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php else : ?>
		<p><?php esc_html_e( 'There is no edition yet.', 'pressylo-daily' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
