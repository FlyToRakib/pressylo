<?php
/**
 * Show how the website stands with search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Taxonomy\TopicNumbers;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class GetSearchHealth extends Action {

	/**
	 * What is needed.
	 *
	 * @param SearchChecks            $checks    The questions.
	 * @param SearchProblemRepository $problems  What was found.
	 * @param NewsReadiness           $news      Ready for Google News.
	 * @param IndexNow                $index_now Messages to search engines.
	 * @param RedirectRepository      $redirects Old and missing addresses.
	 * @param TopicNumbers            $topics    Topics that help nobody.
	 */
	public function __construct(
		private readonly SearchChecks $checks,
		private readonly SearchProblemRepository $problems,
		private readonly NewsReadiness $news,
		private readonly IndexNow $index_now,
		private readonly RedirectRepository $redirects,
		private readonly TopicNumbers $topics,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.get_search_health',
			__( 'Show search health', 'pressylo' ),
			__( 'Shows what keeps the website from being found, whether it is ready for Google News, and how many articles have which problem.', 'pressylo' ),
			ActionEffect::Read,
			'edit_seo',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'problems'       => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'other_plugin'   => array( 'type' => 'string' ),
					'news'           => InputFields::describe_list(
						array(
							'key'   => array( 'type' => 'string' ),
							'label' => array( 'type' => 'string' ),
							'is_ok' => array( 'type' => 'boolean' ),
							'help'  => array( 'type' => 'string' ),
							'path'  => array( 'type' => 'string' ),
						)
					),
					'checks'         => InputFields::describe_list(
						array(
							'key'           => array( 'type' => 'string' ),
							'label'         => array( 'type' => 'string' ),
							'repaired_by'   => array( 'type' => 'string' ),
							'article_count' => array( 'type' => 'integer' ),
						)
					),
					'redirect_count' => array( 'type' => 'integer' ),
					'missing_count'  => array( 'type' => 'integer' ),
					'topics'         => InputFields::describe(
						array(
							'all_count'   => array( 'type' => 'integer' ),
							'empty_count' => array( 'type' => 'integer' ),
							'small_count' => array( 'type' => 'integer' ),
						)
					),
					'sitemap_url'    => array( 'type' => 'string' ),
					'news_url'       => array( 'type' => 'string' ),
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
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It needs no input.
		$counts = $this->problems->count_all();
		return array(
			'problems'       => array( ...RobotsFile::find_problems(), ...PageProbe::find_problems(), ...$this->index_now->find_problems() ),
			'other_plugin'   => OtherSeoPlugins::find(),
			'news'           => $this->news->check(),
			'checks'         => array_map(
				static fn( SearchCheck $check ): array => array(
					'key'           => $check->key,
					'label'         => $check->label,
					'repaired_by'   => $check->repaired_by,
					'article_count' => $counts[ $check->key ] ?? 0,
				),
				$this->checks->get_all()
			),
			'redirect_count' => $this->redirects->count_kind( false ),
			'missing_count'  => $this->redirects->count_kind( true ),
			'topics'         => $this->topics->count(),
			'sitemap_url'    => (string) get_sitemap_url( 'index' ),
			'news_url'       => NewsSitemap::get_url(),
		);
	}
}
