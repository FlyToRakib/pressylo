<?php
/**
 * Published articles that somebody must still read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They came from outside, from the AI, or were breaking news.
 */
final class ReviewInbox extends ArticleInboxSource {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.reviews';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Published, still to be checked', 'pressylo' );
	}

	/**
	 * Which articles wait.
	 *
	 * @param Actor $actor Who is asking.
	 * @return list<array{AccessScope, array<string, mixed>}>
	 */
	protected function get_searches( Actor $actor ): array {
		return array( array( $this->policy->get_scope( $actor, 'edit_published_articles' ), array( 'needs_review' => true ) ) );
	}
}
