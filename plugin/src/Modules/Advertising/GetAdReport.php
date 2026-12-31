<?php
/**
 * Show a campaign report.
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
final class GetAdReport extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdReports $reports   Makes it.
	 * @param Campaigns $campaigns The campaigns.
	 */
	public function __construct(
		private readonly AdReports $reports,
		private readonly Campaigns $campaigns,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_ad_report',
			__( 'Show a campaign report', 'pressylo' ),
			__( 'Shows views, clicks and income of a campaign by day, ad, place and device.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				array(
					'campaign_id' => InputFields::id(),
					'from'        => InputFields::day(),
					'until'       => InputFields::day(),
				)
			),
			InputFields::describe( AdReports::get_fields() )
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
		return $this->reports->make( $this->campaigns->find( $input['campaign_id'], $context->scope ), $input['from'], $input['until'] );
	}
}
