<?php
/**
 * How long data is kept.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Retention;

use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Settings\OptionCreator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One option for all kinds of data. A shorter time begins after 7 days, so
 * nobody can quickly wipe traces.
 */
final class DataRetention {

	private const OPTION = 'pressylo_retention';

	/**
	 * What is needed.
	 *
	 * @param Database $database Tells when a change was undone.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * What is valid now, and what comes.
	 *
	 * @param RetentionRule $rule Kind of data.
	 * @return array{days: int, next_days: int|null, starts_at: string|null} 0 days means for ever.
	 */
	public function get( RetentionRule $rule ): array {
		$stored    = $this->read()[ $rule->key ] ?? array();
		$days      = (int) ( $stored['days'] ?? $rule->usual_days );
		$next_days = isset( $stored['next_days'] ) ? (int) $stored['next_days'] : null;
		$starts_at = isset( $stored['starts_at'] ) ? (string) $stored['starts_at'] : null;
		if ( null !== $next_days && null !== $starts_at && $starts_at <= gmdate( 'Y-m-d H:i:s' ) ) {
			return array(
				'days'      => $next_days,
				'next_days' => null,
				'starts_at' => null,
			);
		}
		return array(
			'days'      => $days,
			'next_days' => $next_days,
			'starts_at' => $starts_at,
		);
	}

	/**
	 * Changes the time, in the transaction of the action.
	 *
	 * @param RetentionRule $rule Kind of data.
	 * @param int           $days New time. 0 for ever.
	 */
	public function update( RetentionRule $rule, int $days ): void {
		OptionCreator::create_if_missing( self::OPTION, array() );
		$current    = $this->get( $rule )['days'];
		$is_shorter = 0 !== $days && ( 0 === $current || $days < $current );
		$stored     = $this->read();

		$stored[ $rule->key ] = $is_shorter
			? array(
				'days'      => $current,
				'next_days' => $days,
				'starts_at' => gmdate( 'Y-m-d H:i:s', time() + WEEK_IN_SECONDS ),
			)
			: array( 'days' => $days );
		$this->database->after_rollback(
			static function (): void {
				wp_cache_delete( self::OPTION, 'options' );
			}
		);
		update_option( self::OPTION, $stored, false );
	}

	/**
	 * The moment before which data goes.
	 *
	 * @param int $days Days that it is kept.
	 */
	public static function get_moment( int $days ): string {
		return gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
	}

	/**
	 * What is stored.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function read(): array {
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}
}
