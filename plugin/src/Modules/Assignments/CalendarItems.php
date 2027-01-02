<?php
/**
 * What stands in the calendar.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Data\Repository;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Published and planned articles, deadlines and assignments of some weeks.
 */
final class CalendarItems {

	/**
	 * Most of each kind. More nobody can read in one calendar.
	 */
	private const MOST_PAGES = 5;

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details     Rows of articles.
	 * @param ArticleAccess            $access      Who may do what.
	 * @param Assignments              $assignments Finds and changes them.
	 * @param AssignmentRepository     $rows        Rows of the table.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleAccess $access,
		private readonly Assignments $assignments,
		private readonly AssignmentRepository $rows,
	) {
	}

	/**
	 * Schema of list().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		return InputFields::describe(
			array(
				'items'   => InputFields::describe_list(
					array(
						'kind'         => $text,
						'record_id'    => $number,
						'version'      => $number,
						'title'        => $text,
						'moment'       => $text,
						'state'        => $text,
						'section_name' => $text,
						'person_name'  => $text,
						'path'         => $text,
						'may_move'     => $flag,
					)
				),
				'is_full' => $flag,
			)
		);
	}

	/**
	 * Everything between two moments.
	 *
	 * @param string             $from    First moment.
	 * @param string             $until   Last moment.
	 * @param array<string, int> $filters "section_id" and "desk_id".
	 * @param Actor              $actor   Who is asking.
	 * @return array{items: list<array<string, mixed>>, is_full: bool}
	 */
	public function list( string $from, string $until, array $filters, Actor $actor ): array {
		$is_full  = false;
		$articles = fn( string $sort, array $more ): array => $this->read_all(
			$this->details,
			$this->access->get_visible_scope( $actor ),
			$sort,
			$filters + array( 'is_in_trash' => false ) + $more,
			$is_full
		);
		$public   = $articles(
			'published',
			array(
				'published_from'  => $from,
				'published_until' => $until,
				'post_status'     => array( 'publish', 'future' ),
			)
		);
		$due      = $articles(
			'due',
			array(
				'due_from'    => $from,
				'due_until'   => $until,
				'post_status' => array( 'draft', 'pending' ),
				'stage'       => array_column( array_filter( ArticleStage::cases(), static fn( ArticleStage $stage ): bool => ArticleStage::Spiked !== $stage ), 'value' ),
			)
		);
		$rows     = $this->read_all(
			$this->rows,
			$this->assignments->get_visible_scope( $actor ),
			'due',
			$filters + array(
				'due_from'   => $from,
				'due_until'  => $until,
				'article_id' => 0,
				'status'     => array( AssignmentStatus::Pitched->value, AssignmentStatus::Offered->value, AssignmentStatus::Accepted->value ),
			),
			$is_full
		);
		_prime_post_caches( array_column( array( ...$public, ...$due ), 'id' ), false, false );
		cache_users( array_values( array_unique( array_filter( array( ...array_column( $public, 'author_id' ), ...array_column( $due, 'author_id' ), ...array_column( $rows, 'assignee_id' ) ) ) ) ) );
		$items = array(
			...array_map( fn( array $row ): array => $this->describe_article( 'publication', $row, $row['published_at'], 'future' === $row['post_status'] && $this->access->can( $actor, 'publish_articles', $row ) ), $public ),
			...array_map( fn( array $row ): array => $this->describe_article( 'deadline', $row, $row['due_at'], $this->access->can_edit( $actor, $row ) ), $due ),
			...array_map(
				fn( array $row ): array => array(
					'kind'         => 'assignment',
					'record_id'    => $row['id'],
					'version'      => $row['lock_version'],
					'title'        => $row['title'],
					'moment'       => $row['due_at'],
					'state'        => $row['status'],
					'section_name' => self::get_section_name( $row['section_id'] ),
					'person_name'  => StaffAccounts::get_name( $row['assignee_id'] ),
					'path'         => ( AssignmentStatus::Pitched->value === $row['status'] ? 'pitches' : 'assignments' ) . "?item={$row['id']}",
					'may_move'     => AssignmentStatus::Pitched->value !== $row['status'] && $this->assignments->may_manage( $actor, $row ),
				),
				$rows
			),
		);
		usort( $items, static fn( array $one, array $other ): int => $one['moment'] <=> $other['moment'] );
		return array(
			'items'   => $items,
			'is_full' => $is_full,
		);
	}

	/**
	 * Some pages of a list.
	 *
	 * @param Repository           $repository Where they are.
	 * @param AccessScope          $scope      What the person sees.
	 * @param string               $sort       Order.
	 * @param array<string, mixed> $filters    Filters.
	 * @param bool                 $is_full    Becomes true when there are more.
	 * @return list<array<string, mixed>>
	 */
	private function read_all( Repository $repository, AccessScope $scope, string $sort, array $filters, bool &$is_full ): array {
		$rows   = array();
		$cursor = '';
		for ( $page = 0; $page < self::MOST_PAGES; $page++ ) {
			$found  = $repository->list( $scope, new ListQuery( $filters, $sort, false, ListQuery::MOST_ROWS, $cursor ) );
			$rows   = array( ...$rows, ...$found->rows );
			$cursor = $found->next_cursor;
			if ( null === $cursor ) {
				return $rows;
			}
		}
		$is_full = true;
		return $rows;
	}

	/**
	 * An article in the calendar.
	 *
	 * @param string               $kind     "publication" or "deadline".
	 * @param array<string, mixed> $row      The article.
	 * @param string               $moment   When.
	 * @param bool                 $may_move Whether the person can move it.
	 * @return array<string, mixed>
	 */
	private function describe_article( string $kind, array $row, string $moment, bool $may_move ): array {
		return array(
			'kind'         => $kind,
			'record_id'    => $row['id'],
			'version'      => $row['lock_version'],
			'title'        => get_post( $row['id'] )->post_title ?? '',
			'moment'       => $moment,
			'state'        => $row['stage'],
			'section_name' => self::get_section_name( $row['main_section_id'] ),
			'person_name'  => StaffAccounts::get_name( $row['author_id'] ),
			'path'         => "articles/{$row['id']}",
			'may_move'     => $may_move,
		);
	}

	/**
	 * Name of a section.
	 *
	 * @param int $id The section.
	 */
	private static function get_section_name( int $id ): string {
		$section = $id ? get_term( $id, Terms::SECTION ) : null;
		return $section instanceof WP_Term ? Terms::get_name( $section ) : '';
	}
}
