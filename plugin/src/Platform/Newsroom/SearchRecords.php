<?php
/**
 * Search over everything.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\SearchProvider;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks each module for a few records. The module decides what the person may see.
 */
final class SearchRecords extends Action {

	private const RESULTS_FOR_EACH = 5;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All modules that can search.
	 */
	public function __construct( private readonly ExtensionRegistries $registries ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.search_records',
			__( 'Search', 'pressylo' ),
			__( 'Finds articles, people and other records that the person may see.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'text' => InputFields::text( 100, 2 ) ) ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'kind'      => $text,
							'group'     => $text,
							'record_id' => array( 'type' => 'integer' ),
							'title'     => $text,
							'subtitle'  => $text,
							'route'     => $text,
						)
					),
				)
			),
			calls_per_minute: 120
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   What was typed.
	 * @param ActionContext        $context Who is searching.
	 * @return array{items: list<array<string, mixed>>}
	 */
	public function run( array $input, ActionContext $context ): array {
		$text = trim( $input['text'] );
		if ( mb_strlen( $text ) < 2 ) {
			return array( 'items' => array() );
		}
		$items = array();
		foreach ( $this->registries->search_providers->get_all() as $kind => $provider ) {
			if ( ! $provider instanceof SearchProvider ) {
				continue;
			}
			foreach ( $provider->find( $text, $context->actor, self::RESULTS_FOR_EACH ) as $found ) {
				$items[] = array(
					'kind'  => $kind,
					'group' => $provider->get_label(),
				) + $found;
			}
		}
		return array( 'items' => $items );
	}
}
