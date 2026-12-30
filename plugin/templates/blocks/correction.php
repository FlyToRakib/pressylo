<?php
/**
 * What was wrong in this article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( pressylo_get_corrections() as $pressylo_correction ) :
	?>
	<section role="note">
		<h3><?php echo esc_html( $pressylo_correction['label'] ); ?></h3>
		<?php echo wp_kses_post( $pressylo_correction['body_html'] ); ?>
		<time datetime="<?php echo esc_attr( $pressylo_correction['published_at'] ); ?>"><?php echo esc_html( (string) wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), (int) strtotime( $pressylo_correction['published_at'] ) ) ); ?></time>
	</section>
	<?php
endforeach;
