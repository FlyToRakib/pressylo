<?php
/**
 * Lets AI translate an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Policy;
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
 * The translation is a new draft. Pictures and form stay the same.
 */
final class TranslateArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param DraftStarter    $starter  Creates the article.
	 * @param Articles        $articles Finds articles.
	 * @param ArticleMaterial $material Knows what may not leave the house.
	 * @param Policy          $policy   Who may use AI.
	 */
	public function __construct(
		private readonly DraftStarter $starter,
		private readonly Articles $articles,
		private readonly ArticleMaterial $material,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.translate_article',
			__( 'Translate an article with AI', 'pressylo' ),
			__( 'Creates a draft with the same article in another language.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					// A code such as "en", or the name of a language.
					'language'   => InputFields::text( 60, 2 ),
				)
			),
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			AuditGroup::Editorial,
			calls_per_minute: 6
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the person may not use AI.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! $this->policy->can( $context->actor, 'use_ai' ) ) {
			throw ActionException::permission_denied();
		}
		list( $source, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		$this->material->check( $row );
		$is_code  = 1 === preg_match( '/' . ArticleLanguage::get_schema()['pattern'] . '/', $input['language'] );
		$language = $is_code ? ArticleLanguage::get_name( $input['language'] ) : $input['language'];
		return array(
			'article_id' => $this->starter->start(
				"{$source->post_title} ({$language})",
				array(
					'story_format'    => $row['story_format'],
					'language'        => $is_code && ! ArticleLanguage::is_own( $input['language'] ) ? $input['language'] : '',
					'main_section_id' => $row['main_section_id'],
					'main_image_id'   => (int) get_post_thumbnail_id( $source ),
					'related_ids'     => array( $source->ID ),
				),
				AiTask::Translation,
				'translation',
				array(
					'source_article_id' => $source->ID,
					'language'          => $language,
				),
				$context
			),
		);
	}
}
