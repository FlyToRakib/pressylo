<?php
/**
 * Show ads.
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
 * Part of advertising.
 */
final class ListCreatives extends Action {

	/**
	 * What is needed.
	 *
	 * @param Creatives          $creatives The work.
	 * @param CreativeRepository $rows      Saves them.
	 * @param CampaignRepository $campaigns Names of the campaigns.
	 */
	public function __construct(
		private readonly Creatives $creatives,
		private readonly CreativeRepository $rows,
		private readonly CampaignRepository $campaigns,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_creatives',
			__( 'Show ads', 'pressylo' ),
			__( 'Lists the ads of campaigns and which of them wait for approval.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'id'            => InputFields::id(),
						'campaign_id'   => InputFields::id(),
						'review_status' => InputFields::choice( array_column( CreativeStatus::cases(), 'value' ) ),
					)
				),
				array()
			),
			InputFields::describe_page( Creatives::get_fields() )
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
		$page      = $this->rows->list( $context->scope, ListQuery::from_input( $input ) );
		$campaigns = $this->campaigns->find_many( array_values( array_unique( array_column( $page->rows, 'campaign_id' ) ) ), AccessScope::everything() );
		$rows      = array_column( $this->creatives->describe_many( $page->rows, array_column( $campaigns, 'name', 'id' ) ), null, 'id' );
		return $page->to_output( static fn( array $row ): array => $rows[ $row['id'] ] );
	}
}
