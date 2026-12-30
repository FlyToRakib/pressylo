<?php
/**
 * Action: list subscribers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * These are private people, so programs never get the list.
 */
final class ListSubscribers extends Action {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param SubscriberRepository $people All of them.
	 */
	public function __construct( private readonly SubscriberRepository $people ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.list_subscribers',
			__( 'Show subscribers', 'pressylo' ),
			__( 'Lists people who get newsletters, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'view_subscribers',
			InputFields::describe(
				array(
					'filter' => array( 'default' => array() ) + InputFields::describe(
						array(
							'search'        => InputFields::text( 100 ),
							'status'        => InputFields::choice( SubscriberRepository::STATES ),
							'newsletter_id' => InputFields::id(),
						),
						array()
					),
					'cursor' => InputFields::text( 20 ),
				),
				array()
			),
			InputFields::describe_page(
				array(
					'id'             => array( 'type' => 'integer' ),
					'email'          => array( 'type' => 'string' ),
					'name'           => array( 'type' => 'string' ),
					'status'         => InputFields::choice( SubscriberRepository::STATES ),
					'created_at'     => array( 'type' => 'string' ),
					'confirmed_at'   => array( 'type' => 'string' ),
					'consent_text'   => array( 'type' => 'string' ),
					'newsletter_ids' => InputFields::ids( 100 ),
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		$rows  = $this->people->find_page( $input['filter'], (int) $input['cursor'], self::PAGE_SIZE + 1 );
		$shown = array_slice( $rows, 0, self::PAGE_SIZE );
		$last  = end( $shown );
		$next  = $last && count( $rows ) > self::PAGE_SIZE ? (string) $last['id'] : null;
		return array(
			'items'       => $shown,
			'next_cursor' => $next,
		);
	}
}
