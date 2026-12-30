<?php
/**
 * Add a campaign.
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
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class CreateCampaign extends Action {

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
			'advertising.create_campaign',
			__( 'Add a campaign', 'pressylo' ),
			__( 'Adds a campaign as a draft. It shows nothing until it is started.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe( Campaigns::get_input_fields(), array( 'name' ) ),
			InputFields::describe( Campaigns::get_fields() ),
			AuditGroup::Money
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$usual                    = array_map( static fn( array $field ): mixed => $field['default'] ?? '', Campaigns::get_input_fields() );
		$values                   = $this->campaigns->read( $input + $usual, array( 'ends_at' => null ), $context ) + array(
			'order_id'              => 0,
			'sales_user_id'         => 0,
			'status'                => CampaignStatus::Draft->value,
			'delivered_impressions' => 0,
			'delivered_clicks'      => 0,
			'stopped_at'            => null,
			'stop_reason'           => '',
		);
		$values['present_weight'] = $values['weight'];
		$id                       = $this->rows->insert( $values, $context->actor->user_id );
		$row                      = $this->campaigns->find( $id, AccessScope::everything() );
		$this->campaigns->save_places( $row, $input['slot_keys'] ?? array() );
		$context->record_change( RecordChange::create( 'ad_campaign', $id, $values['name'], array(), $values + array( 'slot_keys' => $input['slot_keys'] ?? array() ) ) );
		return $this->campaigns->describe( $row );
	}
}
