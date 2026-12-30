<?php
/**
 * A form that everybody can use. The script in assets/forms.js sends it.
 *
 * @var string                              $action Name of the action.
 * @var array<string, array<string, mixed>> $fields See PublicForms::print().
 * @var string                              $submit Words on the button.
 * @var string                              $done   What it says afterwards.
 * @var string                              $form   Name for the token, or empty.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_id = wp_unique_id( 'pressylo-form-' );
?>
<form class="pressylo-form" method="post" action="#" data-action="<?php echo esc_attr( $action ); ?>" data-form="<?php echo esc_attr( $form ); ?>" data-done="<?php echo esc_attr( $done ); ?>" <?php echo '' === $form && is_user_logged_in() ? 'data-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '"' : ''; ?>>
	<?php
	foreach ( $fields as $pressylo_name => $pressylo_field ) :
		$pressylo_kind   = $pressylo_field['kind'] ?? 'text';
		$pressylo_field += array(
			'help'         => '',
			'is_required'  => false,
			'most'         => 200,
			'autocomplete' => 'off',
			'value'        => '',
			'choices'      => array(),
		);
		$pressylo_input  = "{$pressylo_id}-{$pressylo_name}";
		if ( 'hidden' === $pressylo_kind ) :
			?>
			<input type="hidden" name="<?php echo esc_attr( $pressylo_name ); ?>" value="<?php echo esc_attr( (string) $pressylo_field['value'] ); ?>">
			<?php
			continue;
		endif;
		if ( 'checkboxes' === $pressylo_kind || 'choice' === $pressylo_kind ) :
			?>
			<fieldset class="pressylo-form-field" data-field="<?php echo esc_attr( $pressylo_name ); ?>">
				<legend><?php echo esc_html( $pressylo_field['label'] ); ?></legend>
				<?php foreach ( $pressylo_field['choices'] as $pressylo_choice ) : ?>
					<label class="pressylo-form-choice">
						<input type="<?php echo 'choice' === $pressylo_kind ? 'radio' : 'checkbox'; ?>" name="<?php echo esc_attr( $pressylo_name ); ?>" value="<?php echo esc_attr( (string) $pressylo_choice['value'] ); ?>" <?php checked( ! empty( $pressylo_choice['is_chosen'] ) ); ?><?php echo 'choice' === $pressylo_kind && $pressylo_field['is_required'] ? ' required' : ''; ?>>
						<span><?php echo esc_html( $pressylo_choice['label'] ); ?></span>
					</label>
				<?php endforeach; ?>
				<p class="pressylo-form-error" hidden></p>
			</fieldset>
			<?php
			continue;
		endif;
		?>
		<div class="pressylo-form-field" data-field="<?php echo esc_attr( $pressylo_name ); ?>">
			<?php if ( 'checkbox' === $pressylo_kind ) : ?>
				<label class="pressylo-form-choice">
					<input type="checkbox" name="<?php echo esc_attr( $pressylo_name ); ?>" value="1" data-flag <?php checked( (bool) $pressylo_field['value'] ); ?><?php echo $pressylo_field['is_required'] ? ' required' : ''; ?>>
					<span><?php echo esc_html( $pressylo_field['label'] ); ?></span>
				</label>
			<?php else : ?>
				<label for="<?php echo esc_attr( $pressylo_input ); ?>">
					<?php
					echo esc_html( $pressylo_field['label'] );
					if ( ! $pressylo_field['is_required'] ) {
						echo ' <span class="pressylo-form-hint">' . esc_html__( '(optional)', 'pressylo' ) . '</span>';
					}
					?>
				</label>
				<?php if ( 'files' === $pressylo_kind ) : ?>
					<input id="<?php echo esc_attr( $pressylo_input ); ?>" type="file" name="<?php echo esc_attr( $pressylo_name ); ?>" multiple accept="<?php echo esc_attr( '.' . implode( ',.', $pressylo_field['endings'] ) ); ?>" data-most="<?php echo absint( $pressylo_field['most'] ); ?>" aria-describedby="<?php echo esc_attr( $pressylo_input ); ?>-help">
				<?php elseif ( 'long_text' === $pressylo_kind ) : ?>
					<textarea id="<?php echo esc_attr( $pressylo_input ); ?>" name="<?php echo esc_attr( $pressylo_name ); ?>" rows="6" maxlength="<?php echo absint( $pressylo_field['most'] ); ?>" aria-describedby="<?php echo esc_attr( $pressylo_input ); ?>-help"<?php echo $pressylo_field['is_required'] ? ' required' : ''; ?>><?php echo esc_textarea( (string) $pressylo_field['value'] ); ?></textarea>
				<?php else : ?>
					<input id="<?php echo esc_attr( $pressylo_input ); ?>" type="<?php echo esc_attr( $pressylo_kind ); ?>" name="<?php echo esc_attr( $pressylo_name ); ?>" value="<?php echo esc_attr( (string) $pressylo_field['value'] ); ?>" maxlength="<?php echo absint( $pressylo_field['most'] ); ?>" autocomplete="<?php echo esc_attr( $pressylo_field['autocomplete'] ); ?>" aria-describedby="<?php echo esc_attr( $pressylo_input ); ?>-help"<?php echo $pressylo_field['is_required'] ? ' required' : ''; ?>>
				<?php endif; ?>
			<?php endif; ?>
			<div id="<?php echo esc_attr( $pressylo_input ); ?>-help">
				<?php if ( '' !== $pressylo_field['help'] ) : ?>
					<p class="pressylo-form-hint"><?php echo esc_html( $pressylo_field['help'] ); ?></p>
				<?php endif; ?>
				<p class="pressylo-form-error" hidden></p>
			</div>
		</div>
	<?php endforeach; ?>
	<?php if ( '' !== $form ) : ?>
		<div class="pressylo-form-extra" aria-hidden="true">
			<label><?php esc_html_e( 'Please leave this empty', 'pressylo' ); ?> <input type="text" name="<?php echo esc_attr( PublicForms::TRAP ); ?>" tabindex="-1" autocomplete="off"></label>
		</div>
	<?php endif; ?>
	<p class="pressylo-form-message" role="status"></p>
	<button type="submit"><?php echo esc_html( $submit ); ?></button>
	<noscript><p><?php esc_html_e( 'This form needs JavaScript. Please switch it on in your browser.', 'pressylo' ); ?></p></noscript>
</form>
