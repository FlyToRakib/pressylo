<?php
/**
 * Shows the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who changed what, when and from where.
 */
final class ListAuditLogEntries extends Action {

	/**
	 * What is needed.
	 *
	 * @param AuditLogRepository $audit_log The entries.
	 * @param AuditEntries       $entries   Describes them.
	 * @param AuditLogReader     $reader    What the person may see.
	 */
	public function __construct(
		private readonly AuditLogRepository $audit_log,
		private readonly AuditEntries $entries,
		private readonly AuditLogReader $reader,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_audit_log_entries',
			__( 'Show the audit log', 'pressylo' ),
			__( 'Lists every change with its person, time, old and new values.', 'pressylo' ),
			ActionEffect::Read,
			'view_audit_log',
			array(
				'type'       => 'object',
				'properties' => ListQuery::get_schema_fields( AuditLogReader::get_filters() ),
			),
			ListPage::get_schema( AuditEntries::get_schema() )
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
		$filter = $this->reader->limit( $input['filter'] ?? array(), $context->actor );
		// One action on many records is one line that can be opened. Whoever looks for a record sees its own line.
		if ( empty( $filter['request_id'] ) && empty( $filter['record_id'] ) ) {
			$filter['is_first_line'] = true;
		}
		$input['filter'] = $filter;
		return $this->audit_log->list( $context->scope, ListQuery::from_input( $input ) )->to_output( $this->entries->describe( ... ) );
	}
}
