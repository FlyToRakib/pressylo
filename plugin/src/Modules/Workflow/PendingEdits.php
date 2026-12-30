<?php
/**
 * A suggested change beside the article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows both texts, so somebody can compare them.
 */
final class PendingEdits {

	/**
	 * Fields that can be suggested.
	 */
	public const FIELDS = array( 'headline', 'standfirst', 'content' );

	/**
	 * What is needed.
	 *
	 * @param PendingEditRepository $edits    All suggestions.
	 * @param Articles              $articles Finds articles.
	 * @param ArticleAccess         $access   Who may do what.
	 */
	public function __construct(
		private readonly PendingEditRepository $edits,
		private readonly Articles $articles,
		private readonly ArticleAccess $access,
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
		$texts  = InputFields::describe( array_fill_keys( self::FIELDS, $text ) );
		return InputFields::describe(
			array(
				'id'                => $number,
				'version'           => $number,
				'article_id'        => $number,
				'article_version'   => $number,
				'status'            => $text,
				'note'              => $text,
				'submitted_by_name' => $text,
				'created_at'        => $text,
				'current'           => $texts,
				'suggested'         => $texts,
				'is_outdated'       => $flag,
				'may_decide'        => $flag,
				'may_withdraw'      => $flag,
			)
		);
	}

	/**
	 * One that the person sees.
	 *
	 * @param int   $id    Its id.
	 * @param Actor $actor Who is asking.
	 * @return array{array<string, mixed>, WP_Post, array<string, mixed>} The suggestion, the article and its row.
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, Actor $actor ): array {
		$edit = $this->edits->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
		return array( $edit, ...$this->articles->find( $edit['article_id'], $actor ) );
	}

	/**
	 * One that waits for a decision which the person may take.
	 *
	 * @param int   $id    Its id.
	 * @param Actor $actor Who is asking.
	 * @return array{array<string, mixed>, WP_Post, array<string, mixed>}
	 * @throws ActionException When it is decided or not allowed.
	 */
	public function find_for_decision( int $id, Actor $actor ): array {
		$found = $this->find( $id, $actor );
		if ( PendingEditRepository::WAITING !== $found[0]['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Somebody has already decided about this change.', 'pressylo' ), 409 );
		}
		return $found;
	}

	/**
	 * Whether the person may take it over or refuse it.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The article.
	 */
	public function may_decide( Actor $actor, array $row ): bool {
		return $this->access->can( $actor, 'edit_published_articles', $row ) && $this->access->can_edit( $actor, $row );
	}

	/**
	 * One for the app.
	 *
	 * @param int   $id    Its id.
	 * @param Actor $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( int $id, Actor $actor ): array {
		list( $edit, $post, $row ) = $this->find( $id, $actor );

		$current    = array(
			'headline'   => $post->post_title,
			'standfirst' => $post->post_excerpt,
			'content'    => $post->post_content,
		);
		$is_waiting = PendingEditRepository::WAITING === $edit['status'];
		return array(
			'id'                => $edit['id'],
			'version'           => $edit['lock_version'],
			'article_id'        => $post->ID,
			'article_version'   => $row['lock_version'],
			'status'            => $edit['status'],
			'note'              => $edit['note'],
			'submitted_by_name' => StaffAccounts::get_name( $edit['created_by'] ),
			'created_at'        => $edit['created_at'],
			'current'           => $current,
			'suggested'         => $edit['changes'] + $current,
			'is_outdated'       => $edit['base_version'] !== $row['lock_version'],
			'may_decide'        => $is_waiting && $this->may_decide( $actor, $row ),
			'may_withdraw'      => $is_waiting && $edit['created_by'] === $actor->user_id,
		);
	}
}
