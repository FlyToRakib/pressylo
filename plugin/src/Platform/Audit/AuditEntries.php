<?php
/**
 * Describes entries of the audit log for people.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Extension\ExtensionRegistries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the list and the history have in common.
 */
final class AuditEntries {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries Names of all actions.
	 */
	public function __construct( private readonly ExtensionRegistries $registries ) {
	}

	/**
	 * Schema of one entry.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array_fill_keys( array( 'id', 'actor_id', 'surface_id', 'record_id', 'revision_id' ), array( 'type' => 'integer' ) )
				+ array_fill_keys( array( 'entry_group', 'actor_name', 'surface', 'address', 'action', 'action_label', 'record_type', 'record_label', 'reason', 'request_id', 'created_at' ), array( 'type' => 'string' ) )
				+ array(
					'changes' => array(
						'type'                 => 'object',
						'additionalProperties' => array( 'type' => 'array' ),
					),
				),
		);
	}

	/**
	 * One entry with the name of its action. When the module is switched off,
	 * the name is made from the key.
	 *
	 * @param array<string, mixed> $entry From the database.
	 * @return array<string, mixed>
	 */
	public function describe( array $entry ): array {
		$parts                 = explode( '.', $entry['action'] );
		$entry['action_label'] = $this->registries->actions->find( $entry['action'] )?->get_definition()->label
			?? WordPressChanges::get_labels()[ $entry['action'] ]
			?? ucfirst( str_replace( '_', ' ', (string) end( $parts ) ) );
		$entry['changes']      = (object) $entry['changes'];
		return $entry;
	}
}
