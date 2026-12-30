<?php
/**
 * Finds people of the staff in the search.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Extension\SearchProvider;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for those who may manage people.
 */
final class StaffSearch implements SearchProvider {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts All accounts.
	 * @param Policy        $policy   Who may see them.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly Policy $policy,
	) {
	}

	/**
	 * The record type.
	 */
	public function get_key(): string {
		return 'user';
	}

	/**
	 * Name of the group of results.
	 */
	public function get_label(): string {
		return __( 'People', 'pressylo' );
	}

	/**
	 * Finds people.
	 *
	 * @param string $text  At least two letters.
	 * @param Actor  $actor Who is searching.
	 * @param int    $limit Most results.
	 * @return list<array{record_id: int, title: string, subtitle: string, route: string}>
	 */
	public function find( string $text, Actor $actor, int $limit ): array {
		if ( ! $this->policy->can( $actor, 'manage_people' ) ) {
			return array();
		}
		return array_map(
			static fn( array $account ): array => array(
				'record_id' => (int) $account['id'],
				'title'     => (string) $account['display_name'],
				'subtitle'  => (string) $account['email'],
				'route'     => "/people/{$account['id']}",
			),
			array_slice( $this->accounts->list( $text, '', '', 1 )['items'], 0, $limit )
		);
	}
}
