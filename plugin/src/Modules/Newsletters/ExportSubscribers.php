<?php
/**
 * Action: read all subscribers for a file.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\ExportWatch;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In parts of a thousand. The app makes the file.
 */
final class ExportSubscribers extends Action {

	private const PAGE_SIZE = 1000;

	/**
	 * What is needed.
	 *
	 * @param SubscriberRepository $people All of them.
	 * @param ExportWatch          $watch  Notices many files.
	 */
	public function __construct( private readonly SubscriberRepository $people, private readonly ExportWatch $watch ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.export_subscribers',
			__( 'Save subscribers in a file', 'pressylo' ),
			__( 'Reads subscribers in large parts, so they can be saved in a file.', 'pressylo' ),
			ActionEffect::Write,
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
			AuditGroup::Security,
			needs_step_up: true,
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
	public function run( array $input, ActionContext $context ): array {
		$rows  = $this->people->find_page( $input['filter'], (int) $input['cursor'], self::PAGE_SIZE + 1 );
		$shown = array_slice( $rows, 0, self::PAGE_SIZE );
		$last  = end( $shown );
		$next  = $last && count( $rows ) > self::PAGE_SIZE ? (string) $last['id'] : null;
		if ( 0 === (int) $input['cursor'] ) {
			$this->watch->note( $context->actor );
		}
		$context->record_change( RecordChange::create( 'subscriber', 0, __( 'Subscribers', 'pressylo' ), array(), array( 'exported_count' => count( $shown ) ) ) );
		return array(
			'items'       => $shown,
			'next_cursor' => $next,
		);
	}
}
