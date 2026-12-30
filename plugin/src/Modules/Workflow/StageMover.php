<?php
/**
 * Moves an article to another stage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Platform\Actions\ActionContext;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves it, remembers the step and tells the others.
 */
final class StageMover {

	/**
	 * What is needed.
	 *
	 * @param ArticleWriter         $writer  Saves articles.
	 * @param StageChangeRepository $changes Remembers the way.
	 */
	public function __construct(
		private readonly ArticleWriter $writer,
		private readonly StageChangeRepository $changes,
	) {
	}

	/**
	 * Moves it.
	 *
	 * @param WP_Post              $post    The article.
	 * @param array<string, mixed> $row     Its row.
	 * @param int                  $version Version that the person has seen.
	 * @param ArticleStage         $to      New stage.
	 * @param ActionContext        $context Who does it.
	 * @param string               $reason  Why.
	 */
	public function move( WP_Post $post, array $row, int $version, ArticleStage $to, ActionContext $context, string $reason = '' ): void {
		$context->record_change( $this->writer->save( $post, $row, $version, array(), $context->actor, state: array( 'stage' => $to->value ), core: array( 'post_status' => $to->get_post_status() ), reason: $reason ) );
		$change_id = $this->changes->add( $post->ID, ArticleStage::from( $row['stage'] ), $to, $context->actor->user_id, $reason );
		$context->raise_event(
			'article_stage_changed',
			array(
				'article_id' => $post->ID,
				'section_id' => $row['main_section_id'],
				'from_stage' => $row['stage'],
				'to_stage'   => $to->value,
				'change_id'  => $change_id,
			)
		);
	}
}
