<?php
/**
 * Suggests everything around an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing is saved before a person accepts it.
 */
final class PrepareArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles        $articles Finds articles.
	 * @param ArticlePreparer $preparer Asks the service.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticlePreparer $preparer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.prepare_article',
			__( 'Prepare an article', 'pressylo' ),
			__( 'Suggests section, topics, address, texts for search engines, key points, links and descriptions of pictures, where they are missing.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'task'       => InputFields::choice( array( 'preparation', 'seo_repair' ) ),
				),
				array( 'article_id' )
			),
			InputFields::describe(
				array(
					'values'           => InputFields::describe( SuggestionWriter::get_fields(), array() ),
					'new_topics'       => WritingHelp::get_text_list(),
					'photo_words'      => array( 'type' => 'string' ),
					'sensitive_reason' => array( 'type' => 'string' ),
					'section_name'     => array( 'type' => 'string' ),
					'topic_names'      => WritingHelp::get_text_list(),
					'link_titles'      => WritingHelp::get_text_list(),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		$task               = AiTask::from( $input['task'] ?? 'preparation' );
		$wanted             = ArticlePreparer::find_empty( $post, $row );
		if ( ArticlePreparer::has_weak_title( $post, $row ) ) {
			$wanted[] = 'search_title';
		}
		$result             = $this->preparer->suggest( $post, $row, AiTask::SeoRepair === $task ? array_values( array_intersect( $wanted, ArticlePreparer::FOR_SEARCH ) ) : $wanted, $context->actor->user_id, $task );
		$get_name           = static function ( int $id ): string {
			$term = get_term( $id );
			return $term instanceof WP_Term ? Terms::get_name( $term ) : '';
		};
		return $result + array(
			'section_name' => $get_name( $result['values']['main_section_id'] ?? 0 ),
			'topic_names'  => array_map( $get_name, $result['values']['topic_ids'] ?? array() ),
			'link_titles'  => array_map( static fn( array $link ): string => (string) get_post( $link['article_id'] )?->post_title, $result['values']['links'] ?? array() ),
		);
	}
}
