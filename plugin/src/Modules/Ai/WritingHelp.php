<?php
/**
 * Asks AI about one article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing is saved. The person decides what to do with the answer.
 */
final class WritingHelp {

	/**
	 * What is needed.
	 *
	 * @param AiCalls         $calls        Asks the service.
	 * @param AiInstructions  $instructions Rules of the house.
	 * @param ArticleMaterial $material     What may be sent.
	 * @param Articles        $articles     Finds articles.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly ArticleMaterial $material,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Asks.
	 *
	 * @param int                                 $article_id The article.
	 * @param Actor                               $actor      Who is asking.
	 * @param AiTask                              $task       What for.
	 * @param string                              $role       What the model is.
	 * @param string                              $wish       What it should do.
	 * @param array<string, array<string, mixed>> $fields     Schema of the answer.
	 * @param bool                                $is_writing Whether rules for style matter.
	 * @param bool                                $may_search Whether it may look on the web.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no text yet.
	 */
	public function ask( int $article_id, Actor $actor, AiTask $task, string $role, string $wish, array $fields, bool $is_writing = true, bool $may_search = false ): array {
		list( $post, $row ) = $this->articles->find_editable( $article_id, $actor );
		if ( '' === trim( wp_strip_all_tags( $post->post_title . $post->post_content ) ) ) {
			throw new ActionException( 'ai_no_text', esc_html__( 'Write something first.', 'pressylo' ), 409 );
		}
		return $this->calls->ask(
			$task,
			new AiRequest( $this->instructions->write( $role, $is_writing ), $this->material->read( $post, $row ) . "\n\n{$wish}", InputFields::describe( $fields ), may_search_web: $may_search, is_difficult: $task->is_difficult(), most_seconds: $may_search ? 100 : 60 ),
			$actor->user_id
		)->data ?? array();
	}

	/**
	 * A list of texts for the model.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_text_list(): array {
		return array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		);
	}
}
