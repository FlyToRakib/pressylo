<?php
/**
 * Lists pages that a sponsor can have alone.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Coverage\CoveragePackageRepository;
use Pressylo\Modules\Coverage\CoverageStatus;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Packages of special coverage, and live blogs that are public. Only names.
 */
final class ListSponsorPages extends Action {

	private const MOST = 20;

	/**
	 * What is needed.
	 *
	 * @param ModuleRegistry            $modules  Whether there is special coverage.
	 * @param CoveragePackageRepository $packages The packages.
	 * @param Articles                  $articles Finds live blogs.
	 */
	public function __construct(
		private readonly ModuleRegistry $modules,
		private readonly CoveragePackageRepository $packages,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$pages = InputFields::describe_list(
			array(
				'id'   => array( 'type' => 'integer' ),
				'name' => array( 'type' => 'string' ),
			)
		);
		return new ActionDefinition(
			'advertising.list_sponsor_pages',
			__( 'Show pages for a sponsor', 'pressylo' ),
			__( 'Finds special coverage and live blogs that a campaign can have alone.', 'pressylo' ),
			ActionEffect::Read,
			'manage_campaigns',
			InputFields::describe(
				array(
					'search'        => InputFields::text( 100 ),
					'coverage_ids'  => InputFields::ids( 50 ),
					'live_blog_ids' => InputFields::ids( 50 ),
				),
				array()
			),
			InputFields::describe(
				array(
					'coverage'   => $pages,
					'live_blogs' => $pages,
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
	public function run( array $input, ActionContext $context ): array {
		$search   = trim( $input['search'] ?? '' );
		$coverage = array();
		$live     = array();
		if ( isset( $this->modules->get_enabled()['coverage'] ) ) {
			$coverage = $this->packages->find_many( $input['coverage_ids'] ?? array(), AccessScope::everything() );
			if ( '' !== $search ) {
				$found    = $this->packages->list( AccessScope::everything(), new ListQuery( array( 'search' => $search ), 'id', true, self::MOST ) )->rows;
				$coverage = array( ...$coverage, ...array_filter( $found, static fn( array $row ): bool => CoverageStatus::Archived->value !== $row['status'] ) );
			}
		}
		if ( '' !== $search ) {
			$filter = array(
				'search'       => $search,
				'story_format' => StoryFormat::LiveBlog->value,
				'post_status'  => 'publish',
			);
			$live   = array_column( $this->articles->list( Actor::for_system(), ListQuery::from_input( array( 'filter' => $filter, 'sort' => '-updated', 'limit' => self::MOST ) ) )->rows, 'id' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		}
		// Only headlines that readers see, or that the person may know anyway.
		$name = fn( int $id ): array => array(
			'id'   => $id,
			'name' => wp_specialchars_decode( $this->articles->read_headline( $id, $context->actor ), ENT_QUOTES ),
		);
		return array(
			'coverage'   => array_values(
				array_map(
					static fn( array $row ): array => array(
						'id'   => $row['id'],
						'name' => $row['title'],
					),
					$coverage
				)
			),
			'live_blogs' => array_values( array_filter( array_map( $name, array_unique( array( ...( $input['live_blog_ids'] ?? array() ), ...$live ) ) ), static fn( array $page ): bool => '' !== $page['name'] ) ),
		);
	}
}
