<?php
/**
 * Creates an article and lets AI write it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The article is there at once. It fills up while the person does something else.
 */
final class DraftStarter {

	/**
	 * What is needed.
	 *
	 * @param AiCalls       $calls    Tells whether it is allowed.
	 * @param ArticleWriter $writer   Creates articles.
	 * @param Articles      $articles Finds articles.
	 * @param DraftWriter   $drafts   Writes.
	 * @param JobRunner     $jobs     Works in the background.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly ArticleWriter $writer,
		private readonly Articles $articles,
		private readonly DraftWriter $drafts,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Starts.
	 *
	 * @param string               $headline For the time being.
	 * @param array<string, mixed> $fields   Fields of the article that are known already.
	 * @param AiTask               $task     What for.
	 * @param string               $kind     "article" or "translation".
	 * @param array<string, mixed> $input    What the person wants.
	 * @param ActionContext        $context  Who is asking.
	 * @return int The article.
	 * @throws ActionException When AI is off.
	 */
	public function start( string $headline, array $fields, AiTask $task, string $kind, array $input, ActionContext $context ): int {
		if ( ! $this->calls->is_on( $task ) ) {
			throw new ActionException( 'ai_off', esc_html__( 'No AI service is connected, or the owner has switched this off.', 'pressylo' ), 409 );
		}
		$post = $this->writer->create( $context->actor, $headline );
		$row  = $this->articles->find( $post->ID, $context->actor )[1];
		$context->record_change( $this->writer->save( $post, $row, $row['lock_version'], array( 'ai_use' => 'written' ) + $fields, $context->actor ) );
		$draft = $this->drafts->start( $post->ID, $kind, $input, $context->actor->user_id );
		$this->jobs->add( WriteDraftJob::KEY, array( 'draft_id' => $draft ), $context->actor->user_id );
		$context->raise_event( 'article_created', array( 'article_id' => $post->ID ) );
		return $post->ID;
	}
}
