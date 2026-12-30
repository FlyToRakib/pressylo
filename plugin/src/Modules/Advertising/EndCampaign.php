<?php
/**
 * End a campaign.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Part of advertising.
 */
final class EndCampaign extends Action {

	/**
	 * What is needed.
	 *
	 * @param Campaigns $campaigns The work.
	 */
	public function __construct( private readonly Campaigns $campaigns ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.end_campaign',
			__( 'End a campaign', 'pressylo' ),
			__( 'Stops a campaign for good.', 'pressylo' ),
			ActionEffect::Write,
			'manage_campaigns',
			InputFields::describe(
				array(
					'campaign_id' => InputFields::id(),
					'version'     => InputFields::id(),
				)
			),
			InputFields::describe( Campaigns::get_fields() ),
			AuditGroup::Money,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is in another state.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->campaigns->find( $input['campaign_id'], $context->scope );
		if ( CampaignStatus::Ended->value === $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This campaign has ended already.', 'pressylo' ), 409 );
		}
		return $this->campaigns->change_status( $row, $input['version'], CampaignStatus::Ended, Campaigns::find_end_reason( $row ), $context );
	}
}
