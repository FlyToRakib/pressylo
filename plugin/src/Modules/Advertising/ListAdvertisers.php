<?php
/**
 * Show advertisers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Part of advertising.
 */
final class ListAdvertisers extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdvertiserRepository $rows Saves them.
	 */
	public function __construct( private readonly AdvertiserRepository $rows ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_advertisers',
			__( 'Show advertisers', 'pressylo' ),
			__( 'Lists companies that buy ads.', 'pressylo' ),
			ActionEffect::Read,
			'manage_own_orders',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'ids'           => InputFields::ids( 200, 1 ),
						'is_active'     => InputFields::flag(),
						'sales_user_id' => InputFields::id(),
						'search'        => InputFields::text( 100 ),
					),
					array( 'name', '-id' )
				),
				array()
			),
			InputFields::describe_page( Advertisers::get_fields() )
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
		return $this->rows->list( $context->scope, ListQuery::from_input( $input ) )->to_output( Advertisers::describe( ... ) );
	}
}
