<?php
/**
 * "Get news": the button, and the window with what a reader wants to hear
 * about. A script shows it only when the browser can get push messages.
 *
 * @var WP_Term[]|WP_Error $sections Main sections.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Modules\Taxonomy\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<button type="button" class="pressylo-mark" data-pressylo-push hidden><?php esc_html_e( 'Get news', 'pressylo' ); ?></button>
<dialog class="pressylo-push" aria-labelledby="pressylo-push-title">
	<form method="dialog" class="pressylo-push-form">
		<h2 id="pressylo-push-title"><?php esc_html_e( 'Get news on this device', 'pressylo' ); ?></h2>
		<p><?php esc_html_e( 'Choose what you want to hear about. You need no account, and you can end it here at any time.', 'pressylo' ); ?></p>
		<div class="pressylo-push-choices">
			<label><input type="checkbox" name="breaking" checked> <strong><?php esc_html_e( 'Breaking news', 'pressylo' ); ?></strong></label>
			<?php foreach ( is_array( $sections ) ? $sections : array() as $pressylo_section ) : ?>
				<label><input type="checkbox" name="section" value="<?php echo absint( $pressylo_section->term_id ); ?>"> <?php echo esc_html( Terms::get_name( $pressylo_section ) ); ?></label>
			<?php endforeach; ?>
		</div>
		<p class="pressylo-push-message" role="status"></p>
		<div class="pressylo-push-actions">
			<button type="button" class="pressylo-mark pressylo-push-save"><?php esc_html_e( 'Save', 'pressylo' ); ?></button>
			<button type="button" class="pressylo-mark pressylo-push-end" hidden><?php esc_html_e( 'End all messages', 'pressylo' ); ?></button>
			<button type="submit" class="pressylo-mark"><?php esc_html_e( 'Close', 'pressylo' ); ?></button>
		</div>
	</form>
</dialog>
