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
	 * Names of keys, apps and automations that were asked for.
	 *
	 * @var array<string, string>
	 */
	private array $surface_names = array();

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
			'properties' => array_fill_keys( array( 'id', 'actor_id', 'surface_id', 'record_id', 'revision_id', 'line_count' ), array( 'type' => 'integer' ) )
				+ array_fill_keys( array( 'entry_group', 'actor_name', 'surface', 'surface_name', 'address', 'action', 'action_label', 'record_type', 'record_label', 'reason', 'request_id', 'created_at' ), array( 'type' => 'string' ) )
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
		$entry['surface_name'] = $entry['surface_id'] ? $this->find_surface_name( $entry['surface'], $entry['surface_id'] ) : '';
		$entry['changes']      = (object) $entry['changes'];
		return $entry;
	}

	/**
	 * Name of the key, app or automation that was used.
	 *
	 * @param string $surface Where the change came from.
	 * @param int    $id      The key, connection or automation.
	 */
	private function find_surface_name( string $surface, int $id ): string {
		/**
		 * Names a key, app or automation in the audit log.
		 *
		 * @since 1.0.0
		 *
		 * @param string $name    Empty when nobody knows it.
		 * @param string $surface For example "automation".
		 * @param int    $id      Its id.
		 */
		return $this->surface_names[ "{$surface}:{$id}" ] ??= (string) apply_filters( 'pressylo_audit_surface_name', '', $surface, $id );
	}
}
