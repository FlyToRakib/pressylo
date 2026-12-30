<?php
/**
 * Own articles that came back.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The writer must change something.
 */
final class ReturnedInbox extends ArticleInboxSource {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.returned';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Came back to you', 'pressylo' );
	}

	/**
	 * What is missing, in the words of the colleague.
	 *
	 * @param list<array<string, mixed>> $rows Rows of articles.
	 * @return array<int, string> By article.
	 */
	protected function get_notes( array $rows ): array {
		return array_filter( $this->changes->get_reasons( array_column( $rows, 'id' ) ) ) + parent::get_notes( $rows );
	}

	/**
	 * Which articles wait.
	 *
	 * @param Actor $actor Who is asking.
	 * @return list<array{AccessScope, array<string, mixed>}>
	 */
	protected function get_searches( Actor $actor ): array {
		return array( array( AccessScope::limited_to( array( 'own' => array( $actor->user_id ) ) ), array( 'stage' => ArticleStage::Returned->value ) ) );
	}
}
