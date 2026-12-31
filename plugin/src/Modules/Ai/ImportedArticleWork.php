<?php
/**
 * AI works on articles that come from outside.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the rights of the person who looks after the source, and only as far as the owner lets AI go.
 */
final class ImportedArticleWork {

	/**
	 * What is needed.
	 *
	 * @param AiCalls     $calls  Tells what is on.
	 * @param Policy      $policy Who may use AI.
	 * @param DraftWriter $drafts Writes.
	 * @param JobRunner   $jobs   Works in the background.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly Policy $policy,
		private readonly DraftWriter $drafts,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Starts it. The event "ai_draft_finished" tells when it is over.
	 *
	 * @param int                  $article_id The article.
	 * @param array<string, mixed> $wish       "kind" and what DraftWriter needs. "is_automatic" when nobody has chosen it for this source.
	 * @param int                  $user_id    With whose rights.
	 * @return bool Whether it has begun.
	 */
	public function start( int $article_id, array $wish, int $user_id ): bool {
		$task = match ( $wish['kind'] ) {
			'article'     => AiTask::WholeArticle,
			'translation' => AiTask::Translation,
			default       => AiTask::Preparation,
		};
		if ( ! $this->calls->is_on( $task, ! empty( $wish['is_automatic'] ) ) || ! $this->policy->can( Actor::for_user( $user_id, Surface::Ai ), 'use_ai' ) ) {
			return false;
		}
		if ( 'translation' === $wish['kind'] ) {
			// The article itself changes. Nobody needs the text in two languages.
			$wish['source_article_id'] = $article_id;
		}
		$draft = $this->drafts->start( $article_id, $wish['kind'], array( 'is_quiet' => true ) + $wish, $user_id );
		$this->jobs->add( WriteDraftJob::KEY, array( 'draft_id' => $draft ), $user_id );
		return true;
	}
}
