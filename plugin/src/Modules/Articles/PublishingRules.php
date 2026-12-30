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
	 * Where an article stands after a change. An approval counts only for what
	 * was approved.
	 *
	 * @param array<string, mixed> $row             The article before.
	 * @param int                  $main_section_id Its main section afterwards.
	 * @param bool                 $is_text_changed Whether its words or main picture are others.
	 * @param Actor                $actor           Who changes it.
	 */
	public static function find_stage( array $row, int $main_section_id, bool $is_text_changed, Actor $actor ): ArticleStage {
		/**
		 * The stage of an article after a change.
		 *
		 * @since 0.1.0
		 *
		 * @param string               $stage           The stage until now.
		 * @param array<string, mixed> $row             The article before.
		 * @param int                  $main_section_id Its main section afterwards.
		 * @param bool                 $is_text_changed Whether its words or main picture are others.
		 * @param Actor                $actor           Who changes it.
		 */
		$stage = apply_filters( 'pressylo_stage_after_change', $row['stage'], $row, $main_section_id, $is_text_changed, $actor );
		return ArticleStage::tryFrom( is_string( $stage ) ? $stage : '' ) ?? ArticleStage::from( $row['stage'] );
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

	/**
	 * What an article may not do until somebody has read it.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor Who publishes it.
	 * @return string "" for nothing, "ads" for only our own ads, "all" for also not in search engines.
	 */
	public static function get_review_limits( array $row, Actor $actor ): string {
		/**
		 * Limits an article that no person has read before it was published.
		 *
		 * @since 0.1.0
		 *
		 * @param string               $limits "", "ads" or "all".
		 * @param array<string, mixed> $row    The article.
		 * @param Actor                $actor  Who publishes it.
		 */
		$limits = apply_filters( 'pressylo_review_limits', '', $row, $actor );
		return in_array( $limits, array( 'ads', 'all' ), true ) ? $limits : '';
	}
}
