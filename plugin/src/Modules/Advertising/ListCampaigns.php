<?php
/**
 * Show campaigns.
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
final class ListCampaigns extends Action {

	/**
	 * What is needed.
	 *
	 * @param Campaigns          $campaigns The work.
	 * @param CampaignRepository $rows      Saves them.
	 */
	public function __construct(
		private readonly Campaigns $campaigns,
		private readonly CampaignRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_campaigns',
			__( 'Show campaigns', 'pressylo' ),
			__( 'Lists campaigns with their state and what was delivered.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'status'        => InputFields::choice( array_column( CampaignStatus::cases(), 'value' ) ),
						'advertiser_id' => InputFields::id(),
						'order_id'      => InputFields::id(),
						'search'        => InputFields::text( 100 ),
					)
				),
				array()
			),
			InputFields::describe_page( Campaigns::get_fields() )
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
		$page = $this->rows->list( $context->scope, ListQuery::from_input( $input ) );
		$rows = array_column( $this->campaigns->describe_many( $page->rows ), null, 'id' );
		return $page->to_output( static fn( array $row ): array => $rows[ $row['id'] ] );
	}
}
