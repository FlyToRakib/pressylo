<?php
/**
 * Lets AI write an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\StoryFormat;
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
 * It becomes a draft. AI collects facts first and writes only what they say.
 */
final class WriteArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param DraftStarter $starter  Creates the article.
	 * @param FileReader   $files    Files as sources.
	 * @param AiSettings   $settings Decisions of the owner.
	 * @param Policy       $policy   Who may use AI.
	 */
	public function __construct(
		private readonly DraftStarter $starter,
		private readonly FileReader $files,
		private readonly AiSettings $settings,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.write_article',
			__( 'Write an article with AI', 'pressylo' ),
			__( 'Creates a draft from a topic, notes, files and sources. It is written in the background, and a person checks it before it is published.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe(
				array(
					'topic'                 => InputFields::text( 300, 3 ),
					'instruction'           => InputFields::text( 2000 ) + array( 'default' => '' ),
					'material'              => InputFields::text( 30000 ) + array( 'default' => '' ),
					'sources'               => array(
						'type'     => 'array',
						'maxItems' => 10,
						'items'    => InputFields::text( 500, 8 ),
						'default'  => array(),
					),
					'file_ids'              => InputFields::ids( FileReader::MOST_FILES ),
					'section_id'            => InputFields::id( 0 ),
					'story_format'          => InputFields::choice( StoryFormat::list_keys() ),
					'length'                => array(
						'type'    => 'integer',
						'minimum' => 100,
						'maximum' => 2500,
						'default' => 500,
					),
					'language'              => InputFields::text( 60 ) + array( 'default' => '' ),
					'is_web_search_allowed' => InputFields::flag(),
				),
				array( 'topic' )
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
		$wish = $input + array(
			'section_id'            => 0,
			'story_format'          => 'standard',
			'is_web_search_allowed' => false,
		);
		foreach ( $wish['sources'] as $number => $url ) {
			if ( ! wp_http_validate_url( (string) $url ) ) {
				throw ActionException::invalid_input( array( "sources.{$number}" => esc_html__( 'This is no address of a page.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only the number of a line.
			}
		}
		if ( $wish['file_ids'] ) {
			$this->files->check( $wish['file_ids'], $context->actor );
		}
		if ( 1 === preg_match( '/' . ArticleLanguage::get_schema()['pattern'] . '/', $wish['language'] ) ) {
			$code             = ArticleLanguage::is_own( $wish['language'] ) ? '' : $wish['language'];
			$wish['language'] = ArticleLanguage::get_name( $code );
		}
		$wish['is_web_search_allowed'] = $wish['is_web_search_allowed'] && $this->settings->read( 'searches_web' );
		return array(
			'article_id' => $this->starter->start(
				$wish['topic'],
				array(
					'story_format' => $wish['story_format'],
					'language'     => $code ?? '',
				) + ( $wish['section_id'] ? array( 'main_section_id' => $wish['section_id'] ) : array() ),
				AiTask::WholeArticle,
				'article',
				$wish,
				$context
			),
		);
	}
}
