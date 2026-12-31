<?php
/**
 * Action: the audit log for a file.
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
 * In parts of a thousand. The app makes the file.
 */
final class ExportAuditLog extends Action {

	private const PAGE_SIZE = 1000;

	/**
	 * What is needed.
	 *
	 * @param AuditLogRepository $audit_log The entries.
	 * @param AuditEntries       $entries   Describes them.
	 * @param AuditLogReader     $reader    What the person may see.
	 * @param ExportWatch        $watch     Notices many files.
	 */
	public function __construct(
		private readonly AuditLogRepository $audit_log,
		private readonly AuditEntries $entries,
		private readonly AuditLogReader $reader,
		private readonly ExportWatch $watch,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.export_audit_log',
			__( 'Save the audit log in a file', 'pressylo' ),
			__( 'Reads entries of the audit log in large parts, so they can be saved in a file.', 'pressylo' ),
			ActionEffect::Write,
			'export_data',
			InputFields::describe(
				array(
					'filter'    => array( 'default' => array() ) + InputFields::describe( AuditLogReader::get_filters(), array() ),
					// 0 begins with the newest.
					'before_id' => InputFields::id( 0 ),
				),
				array()
			),
			InputFields::describe(
				array(
					'items'          => array(
						'type'  => 'array',
						'items' => AuditEntries::get_schema(),
					),
					'next_before_id' => array( 'type' => 'integer' ),
				)
			),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true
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
		$before = (int) ( $input['before_id'] ?? 0 );
		$rows   = $this->audit_log->find_page( $this->reader->limit( $input['filter'], $context->actor ), $before, self::PAGE_SIZE + 1 );
		$shown  = array_slice( $rows, 0, self::PAGE_SIZE );
		$last   = end( $shown );
		if ( 0 === $before ) {
			$this->watch->note( $context->actor );
		}
		$context->record_change( RecordChange::create( 'audit_log', 0, __( 'Audit log', 'pressylo' ), array(), array( 'exported_count' => count( $shown ) ) ) );
		return array(
			'items'          => array_map( $this->entries->describe( ... ), $shown ),
			'next_before_id' => $last && count( $rows ) > self::PAGE_SIZE ? $last['id'] : 0,
		);
	}
}
