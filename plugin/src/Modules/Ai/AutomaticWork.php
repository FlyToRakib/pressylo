<?php
/**
 * Lets AI fill in articles without a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Seo\HeadingOrder;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionRunner;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only empty fields, only what the owner has switched on, and never twice.
 */
final class AutomaticWork {

	/**
	 * What is needed.
	 *
	 * @param AiCalls            $calls    Tells what is on.
	 * @param ArticlePreparer    $preparer Asks the service.
	 * @param ArticleRecords     $records  Rows of articles.
	 * @param AiChangeRepository $changes  What was tried.
	 * @param ActionRunner       $actions  Saves, with an entry in the audit log.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly ArticlePreparer $preparer,
		private readonly ArticleRecords $records,
		private readonly AiChangeRepository $changes,
		private readonly ActionRunner $actions,
	) {
	}

	/**
	 * Fields that may be filled in before publishing, with the task they belong to.
	 *
	 * @return array<string, list<string>>
	 */
	private static function get_fields(): array {
		return array(
			AiTask::Preparation->value   => array( 'main_section_id', 'topic_ids', 'slug', 'search_title', 'search_description', 'front_headline', 'photo_descriptions', 'key_points', 'links' ),
			AiTask::ChannelTexts->value  => array( 'social_headline', 'push_text' ),
			AiTask::SensitiveNews->value => array( 'ad_mode' ),
		);
	}

	/**
	 * Whether anything happens before publishing.
	 */
	public function is_on(): bool {
		return array() !== $this->find_tasks();
	}

	/**
	 * Tasks that the owner has made automatic.
	 *
	 * @return list<AiTask>
	 */
	private function find_tasks(): array {
		return array_values( array_filter( array_map( AiTask::from( ... ), array_keys( self::get_fields() ) ), fn( AiTask $task ): bool => $this->calls->is_on( $task, true ) ) );
	}

	/**
	 * Prepares an article that waits for approval.
	 *
	 * @param int $article_id The article.
	 */
	public function prepare( int $article_id ): void {
		$tasks = $this->find_tasks();
		$post  = get_post( $article_id );
		if ( ! $tasks || ! $post ) {
			return;
		}
		$row    = $this->records->get( $post );
		$wanted = array_merge( ...array_map( static fn( AiTask $task ): array => self::get_fields()[ $task->value ], $tasks ) );
		$wanted = array_values( array_intersect( ArticlePreparer::find_empty( $post, $row ), $wanted ) );
		if ( $wanted ) {
			$this->save( $post, $row, $this->preparer->suggest( $post, $row, $wanted, 0, $tasks[0], true )['values'], AiTask::Preparation );
		}
	}

	/**
	 * Repairs a public article for search engines.
	 *
	 * @param int $article_id The article.
	 * @param int $user_id    Who has asked for it. 0 when it is automatic.
	 */
	public function repair( int $article_id, int $user_id ): void {
		$post = get_post( $article_id );
		if ( ! $post ) {
			$this->changes->add_attempt( $article_id, AiTask::SeoRepair );
			return;
		}
		$changed = 0;
		HeadingOrder::repair( $post->post_content, $changed );
		if ( $changed ) {
			// Fixed rules do this, without any service.
			$this->actions->run(
				'seo.repair_article_seo',
				array(
					'article_id' => $article_id,
					'version'    => $this->records->get( $post )['lock_version'],
				),
				Actor::for_system()
			);
			$post = get_post( $article_id ) ?? $post;
		}
		$row    = $this->records->get( $post );
		$wanted = array_values( array_intersect( ArticlePreparer::find_empty( $post, $row, false ), ArticlePreparer::FOR_SEARCH ) );
		if ( $user_id && ArticlePreparer::has_weak_title( $post, $row ) ) {
			$wanted[] = 'search_title';
		}
		$values = $wanted ? $this->preparer->suggest( $post, $row, $wanted, $user_id, AiTask::SeoRepair, 0 === $user_id )['values'] : array();
		if ( ! $values || ! $this->save( $post, $row, $values, AiTask::SeoRepair ) ) {
			$this->changes->add_attempt( $article_id, AiTask::SeoRepair );
		}
	}

	/**
	 * Saves suggestions.
	 *
	 * @param WP_Post              $post   The article.
	 * @param array<string, mixed> $row    Its row.
	 * @param array<string, mixed> $values See SuggestionWriter::get_fields().
	 * @param AiTask               $task   What for.
	 * @return bool Whether something was saved.
	 */
	private function save( WP_Post $post, array $row, array $values, AiTask $task ): bool {
		if ( ! $values ) {
			return false;
		}
		$this->actions->run(
			'ai.accept_suggestions',
			array(
				'article_id' => $post->ID,
				'version'    => $row['lock_version'],
				'task'       => $task->value,
				'values'     => $values,
			),
			Actor::for_system()
		);
		return true;
	}
}
