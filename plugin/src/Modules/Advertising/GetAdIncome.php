<?php
/**
 * Show income from ads.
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
final class GetAdIncome extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdReports  $reports  Makes it.
	 * @param AdSettings $settings Currency.
	 */
	public function __construct(
		private readonly AdReports $reports,
		private readonly AdSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_ad_income',
			__( 'Show income from ads', 'pressylo' ),
			__( 'Shows what was billed by month, advertiser, kind, place and salesperson, without tax.', 'pressylo' ),
			ActionEffect::Read,
			'view_ad_reports',
			InputFields::describe(
				array(
					'from'  => InputFields::day(),
					'until' => InputFields::day(),
				)
			),
			InputFields::describe( AdReports::get_income_fields() )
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
		$own = $context->scope->is_everything ? array() : $context->scope->get_ids( 'own' );
		return $this->reports->make_income( $input['from'], $input['until'], $this->settings->read()['currency'], $context->scope->is_everything ? array() : ( $own ? $own : array( 0 ) ) );
	}
}
