<?php
/**
 * Changes language, time zone and form of a date.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use DateTimeZone;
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
 * For the whole website.
 */
final class UpdateRegionalSettings extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.update_regional_settings',
			__( 'Change language and time', 'pressylo' ),
			__( 'Changes the language of the website, its time zone or how a date is written.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( RegionalSettings::get_fields(), array() ),
			RegionalSettings::get_schema(),
			AuditGroup::Administration,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   New values.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the time zone is not known or the language cannot be installed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = RegionalSettings::read();
		if ( isset( $input['time_zone'] ) && $before['time_zone'] !== $input['time_zone'] && ! in_array( $input['time_zone'], DateTimeZone::listIdentifiers(), true ) ) {
			throw ActionException::invalid_input( array( 'time_zone' => esc_html__( 'Please choose a time zone from the list.', 'pressylo' ) ) );
		}
		if ( isset( $input['language'] ) && $before['language'] !== $input['language'] ) {
			WebsiteLanguages::install( $input['language'], 'language' );
		}
		RegionalSettings::save( $input );
		$change = RecordChange::create( 'settings', 0, __( 'Language and time', 'pressylo' ), $before, RegionalSettings::read() );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return RegionalSettings::describe();
	}
}
