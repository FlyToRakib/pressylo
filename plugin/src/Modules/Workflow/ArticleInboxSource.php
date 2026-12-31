<?php
/**
 * Articles that wait for somebody.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Data\ListQuery;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each kind only says which articles it means.
 */
abstract class ArticleInboxSource implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details Rows of articles.
	 * @param Policy                   $policy  Rights and limits.
	 * @param StageChangeRepository    $changes Since when they wait.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		protected readonly Policy $policy,
		protected readonly StageChangeRepository $changes,
	) {
	}

	/**
	 * Which articles wait for the person.
	 *
	 * @param Actor $actor Who is asking.
	 * @return list<array{AccessScope, array<string, mixed>}> Scope and filters of each search.
	 */
	abstract protected function get_searches( Actor $actor ): array;

	/**
	 * One more line for each article: its section.
	 *
	 * @param list<array<string, mixed>> $rows Rows of articles.
	 * @return array<int, string> By article.
	 */
	protected function get_notes( array $rows ): array {
		$notes = array();
		_prime_term_caches( array_values( array_unique( array_filter( array_column( $rows, 'main_section_id' ) ) ) ), false );
		foreach ( $rows as $row ) {
			$section             = $row['main_section_id'] ? get_term( $row['main_section_id'], Terms::SECTION ) : null;
			$notes[ $row['id'] ] = $section instanceof WP_Term ? Terms::get_name( $section ) : '';
		}
		return $notes;
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		$count = 0;
		foreach ( $this->get_searches( $actor ) as list( $scope, $filters ) ) {
			$count += $scope->is_empty() ? 0 : $this->details->count( $scope, array( 'is_in_trash' => false ) + $filters );
		}
		return $count;
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		$rows = array();
		foreach ( $this->get_searches( $actor ) as list( $scope, $filters ) ) {
			if ( ! $scope->is_empty() ) {
				$rows = array( ...$rows, ...$this->details->list( $scope, new ListQuery( array( 'is_in_trash' => false ) + $filters, 'updated', false, $limit ) )->rows );
			}
		}
		$ids     = array_column( $rows, 'id' );
		$moments = $this->changes->get_moments( $ids );
		$notes   = $this->get_notes( $rows );
		_prime_post_caches( $ids, false, false );
		cache_users( array_values( array_unique( array_column( $rows, 'author_id' ) ) ) );
		$items = array();
		foreach ( $rows as $row ) {
			$title   = get_post( $row['id'] )->post_title ?? '';
			$items[] = new InboxItem(
				$row['id'],
				'' === $title ? __( 'Without headline', 'pressylo' ) : $title,
				"articles/{$row['id']}",
				$moments[ $row['id'] ] ?? $row['updated_at'],
				$row['lock_version'],
				$notes[ $row['id'] ] ?? '',
				StaffAccounts::get_name( $row['author_id'] ),
				(string) $row['due_at'],
				$row['stage']
			);
		}
		return $items;
	}
}
