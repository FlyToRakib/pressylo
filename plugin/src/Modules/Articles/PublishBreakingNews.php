<?php
/**
 * Publishes breaking news in one step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A headline and one paragraph. When it skips approvals, it is marked for
 * editing afterwards.
 */
final class PublishBreakingNews extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles         $articles  Finds and describes articles.
	 * @param ArticleWriter    $writer    Saves articles.
	 * @param ArticlePublisher $publisher Publishes them.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
		private readonly ArticlePublisher $publisher,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.publish_breaking_news',
			__( 'Publish breaking news', 'pressylo' ),
			__( 'Writes a short article with a headline and one paragraph and publishes it at once as breaking news.', 'pressylo' ),
			ActionEffect::Write,
			'publish_breaking_news',
			InputFields::describe(
				array(
					'headline'        => InputFields::text( 300, 1 ),
					'text'            => InputFields::text( 5000, 1 ),
					'main_section_id' => InputFields::id( 0 ),
				),
				array( 'headline', 'text' )
			),
			InputFields::describe( Articles::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work. When it cannot be published, nothing is left behind.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$actor  = $context->actor;
		$post   = $this->writer->create( $actor, $input['headline'] );
		$fields = array(
			'headline'     => $input['headline'],
			'content'      => BlockText::create( $input['text'] ),
			'story_format' => StoryFormat::Breaking->value,
		);
		if ( ! empty( $input['main_section_id'] ) ) {
			$fields['main_section_id'] = $input['main_section_id'];
		}
		$row = $this->articles->find( $post->ID, $actor )[1];
		$this->writer->save( $post, $row, $row['lock_version'], $fields, $actor );
		// Now it has its section, and the rights count for this one.
		list( $post, $row ) = $this->articles->find_with( $post->ID, 'publish_breaking_news', $actor );
		$this->writer->save( $post, $row, $row['lock_version'], array( 'is_breaking' => true ), $actor, keeps_version: false );
		list( $post, $row ) = $this->articles->find_with( $post->ID, 'publish_articles', $actor );
		$context->record_change( $this->publisher->publish( $post, $row, $row['lock_version'], $actor ) );
		$context->raise_event( 'article_created', array( 'article_id' => $post->ID ) );
		return $this->articles->describe( $post->ID, $actor );
	}
}
