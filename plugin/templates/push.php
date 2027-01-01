<?php
/**
 * "Get notifications": the button, and the window with what a reader wants to hear
 * about. A script shows it only when the browser can get push messages.
 *
 * @var WP_Term[]|WP_Error $sections Main sections.
 * @var WP_Term[]|WP_Error $topics   Topics with the most articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Modules\Taxonomy\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<button type="button" class="pressylo-mark" data-pressylo-push hidden>
	<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7 2.5 7h-17S6 15 6 9M10 20a2 2 0 0 0 4 0"/></svg>
	<span><?php esc_html_e( 'Get notifications', 'pressylo' ); ?></span>
</button>
<dialog class="pressylo-push" aria-labelledby="pressylo-push-title">
	<form method="dialog" class="pressylo-push-form">
		<h2 id="pressylo-push-title"><?php esc_html_e( 'Get notifications on this device', 'pressylo' ); ?></h2>
		<p><?php esc_html_e( 'Choose what you want to hear about. You need no account, and you can end it here at any time.', 'pressylo' ); ?></p>
		<div class="pressylo-push-choices">
			<label><input type="checkbox" name="breaking" checked> <strong><?php esc_html_e( 'Breaking news', 'pressylo' ); ?></strong></label>
			<?php foreach ( is_array( $sections ) ? $sections : array() as $pressylo_section ) : ?>
				<label><input type="checkbox" name="section" value="<?php echo absint( $pressylo_section->term_id ); ?>"> <?php echo esc_html( Terms::get_name( $pressylo_section ) ); ?></label>
			<?php endforeach; ?>
		</div>
		<?php if ( is_array( $topics ) && $topics ) : ?>
			<h3><?php esc_html_e( 'Topics', 'pressylo' ); ?></h3>
			<div class="pressylo-push-choices">
				<?php foreach ( $topics as $pressylo_topic ) : ?>
					<label><input type="checkbox" name="topic" value="<?php echo absint( $pressylo_topic->term_id ); ?>"> <?php echo esc_html( Terms::get_name( $pressylo_topic ) ); ?></label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<ol class="pressylo-push-help" hidden>
			<li>
				<svg class="pressylo-push-picture" viewBox="0 0 120 80" aria-hidden="true"><rect x="1" y="1" width="118" height="78" rx="10"/><path d="M1 56h118"/><path d="M60 46V18m-9 8 9-9 9 9M50 32h-6v20h32V32h-6" class="is-shown"/></svg>
				<?php esc_html_e( 'Press "Share" below the page.', 'pressylo' ); ?>
			</li>
			<li>
				<svg class="pressylo-push-picture" viewBox="0 0 120 80" aria-hidden="true"><rect x="1" y="1" width="118" height="78" rx="10"/><path d="M14 20h50M14 60h40"/><path d="M14 40h54" class="is-shown"/><rect x="84" y="28" width="24" height="24" rx="6" class="is-shown"/><path d="M96 34v12m-6-6h12" class="is-shown"/></svg>
				<?php esc_html_e( 'Choose "Add to Home Screen". Then open the website from there.', 'pressylo' ); ?>
			</li>
		</ol>
		<p class="pressylo-push-message" role="status"></p>
		<div class="pressylo-push-actions">
			<button type="button" class="pressylo-mark pressylo-push-save"><?php esc_html_e( 'Save', 'pressylo' ); ?></button>
			<button type="button" class="pressylo-mark pressylo-push-end" hidden><?php esc_html_e( 'Stop notifications', 'pressylo' ); ?></button>
			<button type="submit" class="pressylo-mark"><?php esc_html_e( 'Close', 'pressylo' ); ?></button>
		</div>
	</form>
</dialog>
