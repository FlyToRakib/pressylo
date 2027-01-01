<?php
/**
 * Menus, imprint and profiles.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_publication = pressylo_daily_get_publication();
$pressylo_daily_sections    = pressylo_daily_get_sections( 10 );
$pressylo_daily_imprint     = array_filter(
	array(
		__( 'Publisher', 'pressylo-daily' )           => $pressylo_daily_publication['publisher'],
		__( 'Editor', 'pressylo-daily' )              => $pressylo_daily_publication['editor'],
		__( 'Registration number', 'pressylo-daily' ) => $pressylo_daily_publication['registration_number'],
	)
);
?>
<footer class="pressylo-daily-footer">
	<div class="pressylo-daily-wide">
		<div class="pressylo-daily-footer__columns">
			<div>
				<?php pressylo_daily_show_brand(); ?>
				<?php if ( '' !== $pressylo_daily_publication['tagline'] ) : ?>
					<p><?php echo esc_html( $pressylo_daily_publication['tagline'] ); ?></p>
				<?php endif; ?>
				<?php
				/** The plugin Pressylo prints "Get notifications" here. */
				do_action( 'pressylo_push_button' );
				?>
			</div>
			<?php if ( $pressylo_daily_sections ) : ?>
				<nav id="all-sections" aria-label="<?php esc_attr_e( 'All sections', 'pressylo-daily' ); ?>">
					<h2><?php esc_html_e( 'Sections', 'pressylo-daily' ); ?></h2>
					<ul>
						<?php foreach ( $pressylo_daily_sections as $pressylo_daily_section ) : ?>
							<li><a href="<?php echo esc_url( $pressylo_daily_section['url'] ); ?>"><?php echo esc_html( $pressylo_daily_section['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<?php if ( $pressylo_daily_publication['pages'] ) : ?>
				<nav aria-label="<?php esc_attr_e( 'About us', 'pressylo-daily' ); ?>">
					<h2><?php esc_html_e( 'About us', 'pressylo-daily' ); ?></h2>
					<ul>
						<?php foreach ( $pressylo_daily_publication['pages'] as $pressylo_daily_page ) : ?>
							<li><a href="<?php echo esc_url( $pressylo_daily_page['url'] ); ?>"><?php echo esc_html( $pressylo_daily_page['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<?php
			foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $pressylo_daily_place ) {
				pressylo_daily_show_footer_menu( $pressylo_daily_place );
			}
			?>
			<?php if ( $pressylo_daily_publication['profiles'] && ! has_nav_menu( 'social' ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Follow us', 'pressylo-daily' ); ?>">
					<h2><?php esc_html_e( 'Follow us', 'pressylo-daily' ); ?></h2>
					<ul>
						<?php foreach ( $pressylo_daily_publication['profiles'] as $pressylo_daily_profile ) : ?>
							<li><a href="<?php echo esc_url( $pressylo_daily_profile['url'] ); ?>" rel="me"><?php echo esc_html( $pressylo_daily_profile['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<?php pressylo_daily_show_footer_menu( 'social' ); ?>
			<?php dynamic_sidebar( 'page-end' ); ?>
		</div>
		<div class="pressylo-daily-imprint">
			<p>
				<?php foreach ( $pressylo_daily_imprint as $pressylo_daily_label => $pressylo_daily_value ) : ?>
					<?php echo esc_html( "{$pressylo_daily_label}: {$pressylo_daily_value}." ); ?>
				<?php endforeach; ?>
			</p>
			<?php if ( $pressylo_daily_publication['address'] || $pressylo_daily_publication['phone'] || $pressylo_daily_publication['email'] ) : ?>
				<address>
					<?php echo esc_html( (string) preg_replace( '/\s*\R\s*/u', ', ', $pressylo_daily_publication['address'] ) ); ?>
					<?php if ( $pressylo_daily_publication['phone'] ) : ?>
						<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^+\d]/', '', $pressylo_daily_publication['phone'] ) ); ?>"><?php echo esc_html( $pressylo_daily_publication['phone'] ); ?></a>
					<?php endif; ?>
					<?php if ( $pressylo_daily_publication['email'] ) : ?>
						<a href="<?php echo esc_url( 'mailto:' . antispambot( $pressylo_daily_publication['email'] ) ); ?>"><?php echo esc_html( antispambot( $pressylo_daily_publication['email'] ) ); ?></a>
					<?php endif; ?>
				</address>
			<?php endif; ?>
			<?php if ( is_singular() ) : ?>
				<p class="pressylo-daily-print-address"><?php echo esc_html( rawurldecode( (string) wp_get_canonical_url() ) ); ?></p>
			<?php endif; ?>
			<p>© <?php echo esc_html( pressylo_daily_write_digits( (string) wp_date( 'Y' ) ) . ' ' . $pressylo_daily_publication['name'] ); ?></p>
			<?php
			if ( has_nav_menu( 'legal' ) ) {
				wp_nav_menu(
					array(
						'theme_location'       => 'legal',
						'container'            => 'nav',
						'container_aria_label' => wp_get_nav_menu_name( 'legal' ),
						'depth'                => 1,
						'items_wrap'           => '<ul class="pressylo-daily-legal">%3$s</ul>',
					)
				);
			}
			?>
		</div>
	</div>
</footer>
