<?php
/**
 * Shows the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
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
	 * Permission that is needed besides "view_audit_log", by group.
	 */
	private const GROUP_PERMISSIONS = array(
		'editorial'      => 'edit_published_articles',
		'administration' => 'manage_people',
		'money'          => 'manage_ad_money',
		'security'       => 'manage_people',
	);

	/**
	 * What is needed.
	 *
	 * @param AuditLogRepository $audit_log The entries.
	 * @param AuditEntries       $entries   Describes them.
	 * @param Policy             $policy    Decides which groups the person sees.
	 */
	public function __construct(
		private readonly AuditLogRepository $audit_log,
		private readonly AuditEntries $entries,
		private readonly Policy $policy,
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
				'properties' => ListQuery::get_schema_fields(
					array(
						'entry_group' => InputFields::choice( array_column( AuditGroup::cases(), 'value' ) ),
						'actor_id'    => InputFields::id( 0 ),
						'action'      => InputFields::text( 100 ),
						'record_type' => InputFields::text( 60 ),
						'record_id'   => InputFields::id(),
						'surface'     => InputFields::choice( array_column( Surface::cases(), 'value' ) ),
						'request_id'  => InputFields::text( 16 ),
						'from'        => InputFields::day(),
						'to'          => InputFields::day(),
					)
				),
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
		// The log knows no sections. Who works only for some sees the history of each article there.
		$allowed = array_keys( array_filter( self::GROUP_PERMISSIONS, fn( string $permission ): bool => $this->policy->get_scope( $context->actor, $permission )->is_everything ) );
		$wanted  = $input['filter']['entry_group'] ?? '';
		if ( '' !== $wanted || count( $allowed ) < count( self::GROUP_PERMISSIONS ) ) {
			$input['filter']['entry_group'] = '' === $wanted ? $allowed : array_intersect( $allowed, array( $wanted ) );
		}
		return $this->audit_log->list( $context->scope, ListQuery::from_input( $input ) )->to_output( $this->entries->describe( ... ) );
	}
}
