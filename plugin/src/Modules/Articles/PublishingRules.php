<?php
/**
 * Asks other modules whether an article may be published.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The workflow says here which approvals are missing.
 */
final class PublishingRules {

	/**
	 * What stands in the way.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor Who wants to publish it.
	 * @return list<string> Sentences for the person. Empty when nothing does.
	 */
	public static function find_problems( array $row, Actor $actor ): array {
		/**
		 * Reasons why an article may not be published yet.
		 *
		 * @since 0.1.0
		 *
		 * @param list<string>         $problems Sentences for the person.
		 * @param array<string, mixed> $row      The article: "id", "stage", "main_section_id" and more.
		 * @param Actor                $actor    Who wants to publish it.
		 */
		$problems = apply_filters( 'pressylo_publishing_problems', array(), $row, $actor );
		return array_values( array_filter( is_array( $problems ) ? $problems : array(), 'is_string' ) );
	}

	/**
	 * Whether somebody must read it after it is published.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor Who publishes it.
	 */
	public static function needs_review( array $row, Actor $actor ): bool {
		/**
		 * Marks an article that skipped its approvals.
		 *
		 * @since 0.1.0
		 *
		 * @param bool                 $needs_review Whether it is marked.
		 * @param array<string, mixed> $row          The article.
		 * @param Actor                $actor        Who publishes it.
		 */
		return true === apply_filters( 'pressylo_needs_review_after_publishing', false, $row, $actor );
	}
}
