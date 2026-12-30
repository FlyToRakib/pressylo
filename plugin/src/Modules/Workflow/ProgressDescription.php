<?php
/**
 * Tells the app where an article is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the buttons that this person may see.
 */
final class ProgressDescription {

	/**
	 * What is needed.
	 *
	 * @param Articles                   $articles Finds articles.
	 * @param ArticleProgress            $progress The rules.
	 * @param StageChangeRepository      $changes  The way until now.
	 * @param PendingEditRepository      $edits    Changes that wait.
	 * @param EditorialCommentRepository $comments What people say about it.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleProgress $progress,
		private readonly StageChangeRepository $changes,
		private readonly PendingEditRepository $edits,
		private readonly EditorialCommentRepository $comments,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		$stages = array(
			'type'  => 'array',
			'items' => $text,
		);
		return InputFields::describe(
			array(
				'article_id'         => $number,
				'version'            => $number,
				'stage'              => $text,
				'stages'             => $stages,
				'next_stage'         => $text,
				'may_send'           => $flag,
				'send_problems'      => $stages,
				'publish_problems'   => $stages,
				'return_stages'      => $stages,
				'may_spike'          => $flag,
				'checklist'          => InputFields::describe_list(
					array(
						'key'             => $text,
						'label'           => $text,
						'stage'           => $text,
						'is_required'     => $flag,
						'is_automatic'    => $flag,
						'is_done'         => $flag,
						'checked_by_name' => $text,
					)
				),
				'changes'            => InputFields::describe_list(
					array(
						'id'         => $number,
						'from_stage' => $text,
						'to_stage'   => $text,
						'user_name'  => $text,
						'reason'     => $text,
						'created_at' => $text,
					)
				),
				'pending_edits'      => InputFields::describe_list(
					array(
						'id'                => $number,
						'submitted_by_name' => $text,
						'note'              => $text,
						'created_at'        => $text,
						'is_own'            => $flag,
					)
				),
				'open_comment_count' => $number,
			)
		);
	}

	/**
	 * One article.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( int $id, Actor $actor ): array {
		$row                       = $this->articles->find( $id, $actor )[1];
		list( $workflow, $items ) = $this->progress->describe( $row );
		$next                      = $this->progress->find_next( $row );
		$changes                   = $this->changes->get_for( $id, 20 );
		$edits                     = $this->edits->get_waiting_for( $id );
		cache_users( array_values( array_unique( array_filter( array( ...array_column( $changes, 'user_id' ), ...array_column( $edits, 'created_by' ), ...array_column( $items, 'checked_by' ) ) ) ) ) );
		return array(
			'article_id'         => $id,
			'version'            => $row['lock_version'],
			'stage'              => $row['stage'],
			'stages'             => $workflow->is_free() ? array() : array_map( static fn( WorkflowStage $stage ): string => $stage->stage->value, $workflow->stages ),
			'next_stage'         => $next->value ?? '',
			'may_send'           => $next && $this->progress->may_send( $row, $actor ),
			'send_problems'      => $next ? $this->progress->find_problems( $row, $actor, $next ) : array(),
			'publish_problems'   => $this->progress->find_problems( $row, $actor ),
			'return_stages'      => array_column( $this->progress->get_ways_back( $row, $actor ), 'value' ),
			'may_spike'          => $this->progress->may_spike( $row, $actor ),
			'checklist'          => array_map( static fn( array $item ): array => array( 'checked_by_name' => StaffAccounts::get_name( $item['checked_by'] ) ) + array_diff_key( $item, array( 'checked_by' => 0 ) ), $items ),
			'changes'            => array_map( static fn( array $change ): array => array( 'user_name' => StaffAccounts::get_name( $change['user_id'] ) ) + array_intersect_key( $change, array_flip( array( 'id', 'from_stage', 'to_stage', 'reason', 'created_at' ) ) ), $changes ),
			'pending_edits'      => array_map(
				static fn( array $edit ): array => array(
					'id'                => $edit['id'],
					'submitted_by_name' => StaffAccounts::get_name( $edit['created_by'] ),
					'note'              => $edit['note'],
					'created_at'        => $edit['created_at'],
					'is_own'            => $edit['created_by'] === $actor->user_id,
				),
				$edits
			),
			'open_comment_count' => $this->comments->count_open( $id ),
		);
	}
}
