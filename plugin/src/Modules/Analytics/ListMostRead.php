<?php
/**
 * Show what is read most.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of analytics.
 */
final class ListMostRead extends Action {

	/**
	 * What is needed.
	 *
	 * @param MostRead      $most_read The list.
	 * @param VisitCounting $settings  Whether visits are counted.
	 */
	public function __construct(
		private readonly MostRead $most_read,
		private readonly VisitCounting $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'analytics.list_most_read',
			__( 'Show the most read articles', 'pressylo' ),
			__( 'Lists public articles with the most views of the last hour, day or week.', 'pressylo' ),
			ActionEffect::Read,
			'view_analytics',
			InputFields::describe(
				array(
					'period'     => array(
						'type'    => 'string',
						'enum'    => MostRead::PERIODS,
						'default' => 'day',
					),
					'section_id' => array( 'default' => 0 ) + InputFields::id( 0 ),
					'limit'      => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 50,
						'default' => 10,
					),
				),
				array()
			),
			InputFields::describe(
				array(
					'is_counting' => array( 'type' => 'boolean' ),
					'articles'    => InputFields::describe_list(
						array(
							'id'       => array( 'type' => 'integer' ),
							'headline' => array( 'type' => 'string' ),
							'url'      => array( 'type' => 'string' ),
							'views'    => array( 'type' => 'integer' ),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Readers see the same list on the website.
		$views = array_slice( $this->most_read->find( $input['period'], $input['section_id'] ), 0, $input['limit'], true );
		_prime_post_caches( array_keys( $views ), true, false );
		return array(
			'is_counting' => $this->settings->is_on(),
			'articles'    => array_map(
				static fn( int $id, int $count ): array => array(
					'id'       => $id,
					'headline' => wp_specialchars_decode( (string) get_post_field( 'post_title', $id ), ENT_QUOTES ),
					'url'      => (string) get_permalink( $id ),
					'views'    => $count,
				),
				array_keys( $views ),
				$views
			),
		);
	}
}
