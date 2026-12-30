<?php
/**
 * Shows the calendar.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\ArticleFields;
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
 * At most six weeks at once.
 */
final class GetCalendar extends Action {

	/**
	 * What is needed.
	 *
	 * @param CalendarItems $items What stands in it.
	 */
	public function __construct( private readonly CalendarItems $items ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.get_calendar',
			__( 'Show the calendar', 'pressylo' ),
			__( 'Shows published and planned articles, deadlines and assignments between two moments.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'from'       => array( 'type' => 'string' ) + ArticleFields::moment(),
					'until'      => array( 'type' => 'string' ) + ArticleFields::moment(),
					'section_id' => InputFields::id( 0 ),
					'desk_id'    => InputFields::id( 0 ),
				),
				array( 'from', 'until' )
			),
			CalendarItems::get_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the time is too long.
	 */
	public function run( array $input, ActionContext $context ): array {
		$from  = (int) strtotime( $input['from'] );
		$until = (int) strtotime( $input['until'] );
		if ( $until < $from || $until - $from > 45 * DAY_IN_SECONDS ) {
			throw ActionException::invalid_input( array( 'until' => esc_html__( 'Please choose at most six weeks.', 'pressylo' ) ) );
		}
		$filters = array_filter( array_intersect_key( $input, array_flip( array( 'section_id', 'desk_id' ) ) ) );
		return $this->items->list( gmdate( 'Y-m-d H:i:s', $from ), gmdate( 'Y-m-d H:i:s', $until ), $filters, $context->actor );
	}
}
