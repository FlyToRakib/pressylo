<?php
/**
 * How Pressylo is doing, in the admin area.
 *
 * @var array{newsroom_url: string, checks: list<array{label: string, problems: list<string>}>} $page
 *
 * @package Pressylo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Pressylo status', 'pressylo' ); ?></h1>
	<table class="widefat striped">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Version', 'pressylo' ); ?></th>
				<td><?php echo esc_html( PRESSYLO_VERSION ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Address of the Newsroom', 'pressylo' ); ?></th>
				<td><a href="<?php echo esc_url( $page['newsroom_url'] ); ?>"><?php echo esc_html( $page['newsroom_url'] ); ?></a></td>
			</tr>
			<?php foreach ( $page['checks'] as $pressylo_check ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $pressylo_check['label'] ); ?></th>
					<td>
						<?php if ( $pressylo_check['problems'] ) : ?>
							<?php foreach ( $pressylo_check['problems'] as $pressylo_problem ) : ?>
								<p><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php echo esc_html( $pressylo_problem ); ?></p>
							<?php endforeach; ?>
						<?php else : ?>
							<span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'All good', 'pressylo' ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
