<?php
/**
 * Action: writes down that a report was saved.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The browser makes files of reports itself, so it tells us before.
 */
final class RecordExport extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExportWatch $watch Notices many files.
	 */
	public function __construct( private readonly ExportWatch $watch ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.record_export',
			__( 'Save a report in a file', 'pressylo' ),
			__( 'Writes down that a report was saved in a file.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'name'       => InputFields::text( 190, 1 ),
					'line_count' => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
				)
			),
			InputFields::describe( array( 'is_recorded' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_interactive_only: true,
			is_about_own_account: true,
			calls_per_minute: 30
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->watch->note( $context->actor );
		$context->record_change( RecordChange::create( 'report', 0, $input['name'], array(), array( 'exported_count' => $input['line_count'] ) ) );
		return array( 'is_recorded' => true );
	}
}
