<?php
/**
 * Show the work of the newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of analytics.
 */
final class GetProductionReport extends Action {

	/**
	 * What is needed.
	 *
	 * @param ProductionReports $reports  Makes it.
	 * @param Policy            $policy   Whether numbers of colleagues may be seen.
	 * @param VisitCounting     $settings Whether they are hidden.
	 */
	public function __construct(
		private readonly ProductionReports $reports,
		private readonly Policy $policy,
		private readonly VisitCounting $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'analytics.get_production_report',
			__( 'Show numbers of the newsroom', 'pressylo' ),
			__( 'Shows published articles by day, section and desk, how long they took, what came late, and corrections.', 'pressylo' ),
			ActionEffect::Read,
			'view_analytics',
			InputFields::describe( ReportPeriod::get_fields() ),
			InputFields::describe( ProductionReports::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the days are wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $from, $until ) = ReportPeriod::read( $input );
		return $this->reports->make( $from, $until, $context->scope, ! $this->settings->read()['hides_people'] || $this->policy->can( $context->actor, 'view_staff_analytics' ) );
	}
}
