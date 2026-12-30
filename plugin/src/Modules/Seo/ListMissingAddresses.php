<?php
/**
 * Show addresses that readers did not find.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class ListMissingAddresses extends Action {

	/**
	 * What is needed.
	 *
	 * @param RedirectRepository $rows The entries.
	 */
	public function __construct( private readonly RedirectRepository $rows ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.list_missing_addresses',
			__( 'Show missing addresses', 'pressylo' ),
			__( 'Lists addresses that readers asked for and did not find, the most wanted first.', 'pressylo' ),
			ActionEffect::Read,
			'manage_redirects',
			InputFields::describe( ListQuery::get_schema_fields( array( 'search' => InputFields::text( 100 ) ), array( '-hit_count', '-created_at' ) ), array() ),
			InputFields::describe_page( Redirects::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with the permission sees all of them.
		$input['filter'] = array( 'is_missing' => true ) + (array) $input['filter'];
		return $this->rows->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output( Redirects::describe( ... ) );
	}
}
