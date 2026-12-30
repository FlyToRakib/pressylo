<?php
/**
 * Action: list readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fifty on a page, the newest first.
 */
final class ListReaders extends Action {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param ReaderRepository $readers All of them.
	 */
	public function __construct( private readonly ReaderRepository $readers ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.list_readers',
			__( 'Show readers', 'pressylo' ),
			__( 'Lists the accounts of readers.', 'pressylo' ),
			ActionEffect::Read,
			'manage_readers',
			InputFields::describe(
				array(
					'filter' => array( 'default' => array() ) + InputFields::describe(
						array(
							'search' => InputFields::text( 100 ),
							'status' => InputFields::choice( array( ReaderRepository::ACTIVE, ReaderRepository::UNCONFIRMED, ReaderRepository::SUSPENDED ) ),
						),
						array()
					),
					'cursor' => InputFields::text( 20 ),
				),
				array()
			),
			InputFields::describe_page(
				array(
					'id'            => array( 'type' => 'integer' ),
					'name'          => array( 'type' => 'string' ),
					'email'         => array( 'type' => 'string' ),
					'status'        => array( 'type' => 'string' ),
					'created_at'    => array( 'type' => 'string' ),
					'last_visit_at' => array( 'type' => 'string' ),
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
		$filter = $input['filter'];
		$rows   = $this->readers->find_page( trim( $filter['search'] ?? '' ), $filter['status'] ?? '', (int) $input['cursor'], self::PAGE_SIZE + 1 );
		$shown  = array_slice( $rows, 0, self::PAGE_SIZE );
		$last   = end( $shown );
		return array(
			'items'       => array_map(
				static fn( array $row ): array => array(
					'id'            => (int) $row['user_id'],
					'name'          => (string) $row['display_name'],
					'email'         => (string) $row['user_email'],
					'status'        => (string) $row['status'],
					'created_at'    => (string) mysql2date( DATE_ATOM, (string) $row['created_at'], false ),
					'last_visit_at' => $row['last_visit_at'] ? (string) mysql2date( DATE_ATOM, $row['last_visit_at'], false ) : '',
				),
				$shown
			),
			'next_cursor' => count( $rows ) > self::PAGE_SIZE && $last ? (string) $last['user_id'] : null,
		);
	}
}
