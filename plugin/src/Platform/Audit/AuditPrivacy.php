<?php
/**
 * Takes the name of a former member out of the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Core\Container;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The law can require it. The entries stay, only the name goes.
 */
final class AuditPrivacy {

	/**
	 * Entries in one step.
	 */
	private const PORTION = 5000;

	/**
	 * What is needed.
	 *
	 * @param Database $database Changes the names.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Adds it to the tool for erasing in WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter(
			'wp_privacy_personal_data_erasers',
			static fn( array $known ): array => $known + array(
				'pressylo-audit-log' => array(
					'eraser_friendly_name' => __( 'Names in the audit log', 'pressylo' ),
					'callback'             => static fn( string $email ): array => $container->get( self::class )->erase( $email ),
				),
			)
		);
	}

	/**
	 * Replaces the name everywhere, some thousand entries at a time.
	 *
	 * @param string $email Address of the person.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	private function erase( string $email ): array {
		$user  = get_user_by( 'email', $email );
		$count = $user ? $this->rename( $user->ID ) : 0;
		return array(
			'items_removed'  => $count > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $count < self::PORTION,
		);
	}

	/**
	 * Replaces the name of a person.
	 *
	 * @param int $user_id The person.
	 * @return int Entries that were changed.
	 */
	private function rename( int $user_id ): int {
		/* translators: %d: number of an account. */
		$name  = sprintf( __( 'Former member %d', 'pressylo' ), $user_id );
		$table = $this->database->get_table( AuditLog::TABLE );
		$count = $this->database->execute( "UPDATE %i SET actor_name = %s, address = '' WHERE actor_id = %d AND actor_name <> %s LIMIT %d", array( $table, $name, $user_id, $name, self::PORTION ) );
		if ( $count < self::PORTION ) {
			$count += $this->database->execute( "UPDATE %i SET record_label = %s, changes = '{}' WHERE record_type = 'user' AND record_id = %d AND record_label <> %s LIMIT %d", array( $table, $name, $user_id, $name, self::PORTION - $count ) );
		}
		return $count;
	}
}
