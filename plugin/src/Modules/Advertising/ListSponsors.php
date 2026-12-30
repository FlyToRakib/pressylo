<?php
/**
 * Show sponsors.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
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
 * Only names. Everything else about a company stays with the ad team.
 */
final class ListSponsors extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdvertiserRepository $advertisers All companies.
	 */
	public function __construct( private readonly AdvertiserRepository $advertisers ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_sponsors',
			__( 'Show sponsors', 'pressylo' ),
			__( 'Lists companies whose name can stand above a paid article.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'search' => InputFields::text( 100 ),
					'id'     => InputFields::id( 0 ),
				),
				array()
			),
			InputFields::describe(
				array(
					'sponsors' => InputFields::describe_list(
						array(
							'id'   => array( 'type' => 'integer' ),
							'name' => array( 'type' => 'string' ),
						)
					),
				)
			),
			is_for_colleagues: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody gets the same.
		$rows = empty( $input['id'] )
			? $this->advertisers->list( AccessScope::everything(), new ListQuery( array( 'is_active' => true ) + ( empty( $input['search'] ) ? array() : array( 'search' => $input['search'] ) ), 'name', false, 50 ) )->rows
			: $this->advertisers->find_many( array( $input['id'] ), AccessScope::everything() );
		return array(
			'sponsors' => array_map(
				static fn( array $row ): array => array(
					'id'   => $row['id'],
					'name' => $row['name'],
				),
				$rows
			),
		);
	}
}
