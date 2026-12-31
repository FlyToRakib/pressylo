<?php
/**
 * Who an author is.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array $author From pressylo_daily_get_author().
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_author = $args['author'];
$pressylo_daily_about  = implode( ' · ', array_filter( array( $pressylo_daily_author['job_title'], $pressylo_daily_author['desk'] ?? '', $pressylo_daily_author['expertise'] ) ) );
$pressylo_daily_names  = array(
	'x'         => 'X',
	'facebook'  => 'Facebook',
	'instagram' => 'Instagram',
	'linkedin'  => 'LinkedIn',
	'youtube'   => 'YouTube',
	'website'   => __( 'Website', 'pressylo-daily' ),
);
?>
<header class="pressylo-daily-wide pressylo-daily-page-head">
	<?php pressylo_daily_show_breadcrumbs(); ?>
	<div class="pressylo-daily-profile<?php echo $pressylo_daily_author['photo_id'] ? '' : ' has-no-picture'; ?>">
		<?php
		if ( $pressylo_daily_author['photo_id'] ) {
			pressylo_daily_show_picture( $pressylo_daily_author['photo_id'], 'pressylo-daily-square', '140px', true );
		}
		?>
		<div>
			<h1><?php echo esc_html( $pressylo_daily_author['name'] ); ?></h1>
			<?php if ( '' !== $pressylo_daily_about ) : ?>
				<p class="pressylo-daily-label"><?php echo esc_html( $pressylo_daily_about ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( '' !== $pressylo_daily_author['biography'] ) : ?>
		<div class="pressylo-daily-page-head__text"><?php echo wp_kses_post( wpautop( esc_html( $pressylo_daily_author['biography'] ) ) ); ?></div>
	<?php endif; ?>
	<?php
	/** The plugin Pressylo prints the button to follow this author here. */
	do_action( 'pressylo_follow_button', 'author', $pressylo_daily_author['id'] ?? 0 );
	pressylo_daily_show_feed_link( empty( $pressylo_daily_author['url'] ) ? (string) get_author_feed_link( (int) get_queried_object_id() ) : user_trailingslashit( trailingslashit( $pressylo_daily_author['url'] ) . 'feed', 'feed' ) );
	?>
	<?php if ( $pressylo_daily_author['links'] || '' !== $pressylo_daily_author['email'] ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Contact and profiles', 'pressylo-daily' ); ?>">
			<ul class="pressylo-daily-plain-list">
				<?php if ( '' !== $pressylo_daily_author['email'] ) : ?>
					<li><a href="<?php echo esc_url( 'mailto:' . antispambot( $pressylo_daily_author['email'] ) ); ?>"><?php esc_html_e( 'Email', 'pressylo-daily' ); ?></a></li>
				<?php endif; ?>
				<?php foreach ( $pressylo_daily_author['links'] as $pressylo_daily_network => $pressylo_daily_url ) : ?>
					<li><a href="<?php echo esc_url( $pressylo_daily_url ); ?>" rel="me noopener"><?php echo esc_html( $pressylo_daily_names[ $pressylo_daily_network ] ?? ucfirst( (string) $pressylo_daily_network ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
