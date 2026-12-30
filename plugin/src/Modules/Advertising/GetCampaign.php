<?php
/**
 * Open a campaign.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class GetCampaign extends Action {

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
			'advertising.get_campaign',
			__( 'Open a campaign', 'pressylo' ),
			__( 'Shows a campaign and what still keeps it from running.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe( array( 'campaign_id' => InputFields::id() ) ),
			InputFields::describe( Campaigns::get_fields() )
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
		return $this->campaigns->describe( $this->campaigns->find( $input['campaign_id'], $context->scope ) );
	}
}
