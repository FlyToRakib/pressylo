<?php
/**
 * Change a campaign.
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
final class UpdateCampaign extends Action {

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
			'advertising.update_campaign',
			__( 'Change a campaign', 'pressylo' ),
			__( 'Changes a campaign that has not ended. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe(
				array(
					'campaign_id' => InputFields::id(),
					'version'     => InputFields::id(),
				) + InputFields::make_optional( Campaigns::get_input_fields() ),
				array( 'campaign_id', 'version' )
			),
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
	 * @throws ActionException When it has ended or something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->campaigns->find( $input['campaign_id'], $context->scope );
		if ( CampaignStatus::Ended->value === $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This campaign has ended. Copy it to run it again.', 'pressylo' ), 409 );
		}
		if ( CampaignStatus::Draft->value !== $row['status'] && ! $context->scope->is_everything ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This campaign was started already. Only the advertising manager can change it now.', 'pressylo' ), 409 );
		}
		$values = $this->campaigns->read( $input, $row, $context );
		if ( isset( $values['weight'] ) ) {
			$values['present_weight'] = $values['weight'];
		}
		$this->rows->update( $row['id'], $values, $input['version'] );
		$after = $this->campaigns->find( $row['id'], AccessScope::everything() );
		if ( isset( $input['slot_keys'] ) ) {
			$this->campaigns->save_places( $after, $input['slot_keys'] );
		} else {
			$this->campaigns->check_bookings( $after, $this->campaigns->describe( $after )['slot_keys'] );
		}
		$context->record_change( RecordChange::create( 'ad_campaign', $row['id'], $row['name'], array_intersect_key( $row, $values ), $values ) );
		if ( CampaignStatus::Running->value === $row['status'] ) {
			$context->raise_event( 'campaign_updated', array( 'campaign_id' => $row['id'] ) );
		}
		return $this->campaigns->describe( $after );
	}
}
