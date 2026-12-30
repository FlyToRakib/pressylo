<?php
/**
 * Shows what AI has cost.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Closure;
use DateTimeImmutable;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Our own count. The bill of the service is what counts.
 */
final class GetAiUsage extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiUsageRepository $usage    What was used.
	 * @param AiSettings        $settings The limit.
	 * @param AiAccount         $account  The service.
	 */
	public function __construct(
		private readonly AiUsageRepository $usage,
		private readonly AiSettings $settings,
		private readonly AiAccount $account,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.get_ai_usage',
			__( 'See what AI costs', 'pressylo' ),
			__( 'What was used in a month, by task, person and model, in US dollars.', 'pressylo' ),
			ActionEffect::Read,
			'manage_ai',
			InputFields::describe( array( 'month' => InputFields::day() ), array() ),
			InputFields::describe(
				array(
					'month'             => array( 'type' => 'string' ),
					'spent'             => array( 'type' => 'number' ),
					'limit'             => array( 'type' => 'number' ),
					'has_unknown_price' => InputFields::flag(),
					'tasks'             => InputFields::describe_list(
						array(
							'name'          => array( 'type' => 'string' ),
							'request_count' => array( 'type' => 'integer' ),
							'cost'          => array( 'type' => 'number' ),
						)
					),
					'people'            => InputFields::describe_list(
						array(
							'name'          => array( 'type' => 'string' ),
							'request_count' => array( 'type' => 'integer' ),
							'cost'          => array( 'type' => 'number' ),
						)
					),
					'models'            => InputFields::describe_list(
						array(
							'name'          => array( 'type' => 'string' ),
							'request_count' => array( 'type' => 'integer' ),
							'cost'          => array( 'type' => 'number' ),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody.
		$day                     = (string) ( $input['month'] ?? '' );
		$first                   = new DateTimeImmutable( '' === $day ? (string) wp_date( 'Y-m-d' ) : $day );
		$from                    = $first->format( 'Y-m-01' );
		$until                   = $first->format( 'Y-m-t' );
		$tasks                   = $this->sum( 'feature', $from, $until, static fn( string $name ): string => AiTask::tryFrom( $name )?->get_label() ?? $name );
		$people                  = $this->sum( 'user_id', $from, $until, static fn( string $name ): string => get_userdata( (int) $name )->display_name ?? ( '0' === $name ? 'Pressylo' : __( 'Deleted person', 'pressylo' ) ) );
		list( $provider, $keys ) = $this->account->get() ?? array( null, array() );
		return array(
			'month'             => substr( $from, 0, 7 ),
			'spent'             => round( array_sum( array_column( $tasks, 'cost' ) ), 4 ),
			'limit'             => (float) $this->settings->read( 'monthly_limit' ),
			'has_unknown_price' => $provider && null === $provider->find_price( $provider->get_model( false, $keys ), $keys ),
			'tasks'             => $tasks,
			'people'            => $people,
			'models'            => $this->sum( 'model', $from, $until, static fn( string $name ): string => $name ),
		);
	}

	/**
	 * Sums for people.
	 *
	 * @param 'feature'|'user_id'|'model' $column   What is put together.
	 * @param string                      $from     First day.
	 * @param string                      $until    Last day.
	 * @param Closure(string): string     $get_name Name for people.
	 * @return list<array{name: string, request_count: int, cost: float}>
	 */
	private function sum( string $column, string $from, string $until, Closure $get_name ): array {
		return array_map(
			static fn( array $row ): array => array(
				'name'          => $get_name( $row['name'] ),
				'request_count' => $row['request_count'],
				'cost'          => round( $row['cost_micro'] / 1_000_000, 4 ),
			),
			$this->usage->sum_by( $column, $from, $until )
		);
	}
}
