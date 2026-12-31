<?php
/**
 * Shows the history of one record.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody who may open a record sees what happened to it, without internet
 * addresses and without what belongs to security.
 */
final class ListRecordHistory extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries Kinds of records.
	 * @param AuditLogRepository  $audit_log  The entries.
	 * @param AuditEntries        $entries    Describes them.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly AuditLogRepository $audit_log,
		private readonly AuditEntries $entries,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_record_history',
			__( 'Show the history', 'pressylo' ),
			__( 'Lists what happened to one record, for example an article.', 'pressylo' ),
			ActionEffect::Read,
			'',
			array(
				'type'       => 'object',
				'properties' => array(
					'record_type' => InputFields::text( 60, 1 ),
					'record_id'   => InputFields::id(),
				) + ListQuery::get_schema_fields(),
				'required'   => array( 'record_type', 'record_id' ),
			),
			ListPage::get_schema( AuditEntries::get_schema() )
		);
	}

	/**
	 * Permission of this kind of record.
	 *
	 * @param array<string, mixed> $input Checked input.
	 */
	public function get_permission( array $input ): string {
		return $this->registries->record_types->find( $input['record_type'] )->permission ?? '';
	}

	/**
	 * Where the record belongs.
	 *
	 * @param array<string, mixed> $input Checked input.
	 * @return array<string, int>|null
	 */
	public function get_record_scope( array $input ): ?array {
		$type = $this->registries->record_types->find( $input['record_type'] );
		if ( $type && ! $type->find_scope ) {
			return null;
		}
		return $type ? ( $type->find_scope )( $input['record_id'] ) ?? array() : array();
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the person may not see the record.
	 */
	public function run( array $input, ActionContext $context ): array {
		$type = $this->registries->record_types->find( $input['record_type'] );
		// Nobody can tell where such a record belongs, so it is not for people of single sections.
		$is_hidden = $type && ! $type->find_scope && ! $type->can_see && ! $context->scope->is_everything;
		if ( $is_hidden || ( $type?->can_see && ! ( $type->can_see )( $context->actor, $input['record_id'] ) ) ) {
			throw ActionException::not_found();
		}
		$input['filter'] = array(
			'record_type' => $input['record_type'],
			'record_id'   => $input['record_id'],
			'entry_group' => array( AuditGroup::Editorial->value, AuditGroup::Administration->value, AuditGroup::Money->value ),
		);
		return $this->audit_log->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output(
			fn( array $entry ): array => array_diff_key( $this->entries->describe( $entry ), array( 'address' => true ) )
		);
	}
}
