<?php
/**
 * Writes the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use LogicException;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entries are only ever added. There is no way to change or delete a single
 * one, not even for the Owner.
 */
final class AuditLog {

	public const TABLE = 'audit_log_entries';

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Adds one entry for each change, in the transaction of the change.
	 *
	 * @param Actor          $actor   Who did it.
	 * @param AuditGroup     $group   Kind of change.
	 * @param string         $action  What was done, e.g. "articles.publish_article".
	 * @param RecordChange[] $changes What was changed.
	 * @throws LogicException Outside of a transaction.
	 */
	public function add_entries( Actor $actor, AuditGroup $group, string $action, array $changes ): void {
		if ( ! $this->database->is_in_transaction() ) {
			throw new LogicException( 'An audit entry belongs into the transaction of its change.' );
		}
		// Joins the lines of one action on many records.
		$request_id = bin2hex( random_bytes( 8 ) );
		$this->database->insert_many(
			self::TABLE,
			array_map(
				static fn( RecordChange $change ): array => array(
					'entry_group'  => $group->value,
					'actor_id'     => $actor->user_id,
					'actor_name'   => $actor->name,
					'surface'      => $actor->surface->value,
					'surface_id'   => $actor->surface_id,
					'address'      => $actor->address,
					'action'       => $action,
					'record_type'  => $change->record_type,
					'record_id'    => $change->record_id,
					'record_label' => $change->record_label,
					'changes'      => (string) wp_json_encode( (object) $change->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE ),
					'revision_id'  => $change->revision_id,
					'reason'       => $change->reason,
					'request_id'   => $request_id,
					'created_at'   => gmdate( 'Y-m-d H:i:s' ),
				),
				array_values( $changes )
			)
		);
	}
}
