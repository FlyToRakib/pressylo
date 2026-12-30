<?php
/**
 * Start a campaign.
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
final class StartCampaign extends Action {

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
			'advertising.start_campaign',
			__( 'Start a campaign', 'pressylo' ),
			__( 'Lets a campaign show ads between its dates. It also continues a paused one.', 'pressylo' ),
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
		if ( ! in_array( $row['status'], array( CampaignStatus::Draft->value, CampaignStatus::Paused->value ), true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This campaign is running or has ended.', 'pressylo' ), 409 );
		}
		$problems = $this->campaigns->find_problems( $row );
		if ( $problems ) {
			throw new ActionException( 'not_ready', esc_html( $problems[0] ), 409 );
		}
		return $this->campaigns->change_status( $row, $input['version'], CampaignStatus::Running, '', $context );
	}
}
