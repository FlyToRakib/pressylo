<?php
/**
 * Show how an article is read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of analytics.
 */
final class GetArticleReport extends Action {

	/**
	 * What is needed.
	 *
	 * @param AudienceReports          $reports  Makes it.
	 * @param ArticleDetailsRepository $articles Finds the article.
	 */
	public function __construct(
		private readonly AudienceReports $reports,
		private readonly ArticleDetailsRepository $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'analytics.get_article_report',
			__( 'Show numbers of an article', 'pressylo' ),
			__( 'Shows views, reading time, how far people read and where they came from.', 'pressylo' ),
			ActionEffect::Read,
			'view_analytics',
			InputFields::describe( array( 'article_id' => InputFields::id() ) + ReportPeriod::get_fields() ),
			InputFields::describe(
				array(
					'headline'     => array( 'type' => 'string' ),
					'published_at' => array( 'type' => array( 'string', 'null' ) ),
					'is_counting'  => array( 'type' => 'boolean' ),
					'is_estimate'  => array( 'type' => 'boolean' ),
					'total'        => InputFields::describe( AudienceReports::get_line_fields() ),
					'days'         => InputFields::describe_list( AudienceReports::get_line_fields() ),
					'sources'      => InputFields::describe_list( AudienceReports::get_source_fields() ),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such article, or the days are wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $from, $until ) = ReportPeriod::read( $input );
		$row                  = $this->articles->find( $input['article_id'], $context->scope ) ?? throw ActionException::not_found();
		return array(
			'headline'     => wp_specialchars_decode( (string) get_post_field( 'post_title', $row['id'] ), ENT_QUOTES ),
			'published_at' => $row['published_at'],
		) + $this->reports->make_article_report( $row['id'], $from, $until );
	}
}
