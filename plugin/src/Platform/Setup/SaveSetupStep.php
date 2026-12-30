<?php
/**
 * Remembers a step of the setup.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The normal actions do the work of a step. Only what WordPress itself keeps, such as the time zone, is set here.
 */
final class SaveSetupStep extends Action {

	/**
	 * What is needed.
	 *
	 * @param SetupProgress $progress Where it is kept.
	 * @param SetupView     $view     Describes the new state.
	 */
	public function __construct(
		private readonly SetupProgress $progress,
		private readonly SetupView $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.save_setup_step',
			__( 'Save a step of the setup', 'pressylo' ),
			__( 'Remembers that a step of the setup is done or skipped. With a country, WordPress gets its time zone and form of a date.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'step'       => InputFields::choice( array_column( SetupStep::cases(), 'value' ) ),
					'is_skipped' => InputFields::flag(),
					'kind'       => InputFields::choice( SetupSuggestions::KINDS ),
					'country'    => array(
						'type'    => 'string',
						'pattern' => '^[A-Z]{2}$',
					),
					'time_zone'  => array(
						'type'      => 'string',
						'maxLength' => 60,
					),
					'language'   => array(
						'type'      => 'string',
						'maxLength' => 20,
					),
				),
				array( 'step' )
			),
			SetupView::get_schema(),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the country or the language is not known.
	 */
	public function run( array $input, ActionContext $context ): array {
		$options = array();
		if ( isset( $input['country'] ) ) {
			if ( ! Countries::has( $input['country'] ) ) {
				throw ActionException::invalid_input( array( 'country' => esc_html__( 'Please choose a country from the list.', 'pressylo' ) ) );
			}
			$options = Countries::get_options( $input['country'], $input['time_zone'] ?? '' );
		}
		if ( isset( $input['language'] ) && get_locale() !== $input['language'] ) {
			if ( ! in_array( $input['language'], array( 'en_US', ...get_available_languages() ), true ) ) {
				throw ActionException::invalid_input( array( 'language' => esc_html__( 'This language is not installed in WordPress.', 'pressylo' ) ) );
			}
			$options['WPLANG'] = 'en_US' === $input['language'] ? '' : $input['language'];
		}
		$before = array();
		foreach ( $options as $name => $value ) {
			$before[ $name ] = get_option( $name );
			update_option( $name, $value );
		}
		$this->progress->save_step( SetupStep::from( $input['step'] ), $input['is_skipped'] ?? false, array_intersect_key( $input, array_flip( array( 'kind', 'country' ) ) ) );
		if ( $options ) {
			$context->record_change( RecordChange::create( 'settings', 0, __( 'Setup', 'pressylo' ), $before, $options ) );
		}
		return $this->view->describe( $context->actor );
	}
}
