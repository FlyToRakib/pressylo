<?php
/**
 * Lists the authors.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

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
 * Also for choosing a byline.
 */
final class ListAuthorProfiles extends Action {

	/**
	 * What is needed.
	 *
	 * @param AuthorProfiles $profiles Reads and saves profiles.
	 */
	public function __construct( private readonly AuthorProfiles $profiles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'authors.list_author_profiles',
			__( 'Show authors', 'pressylo' ),
			__( 'Lists the profiles of authors, also of guests without an account.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'search'    => InputFields::text( 100 ),
							'ids'       => InputFields::ids( 100, 1 ),
							'user_id'   => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
							'is_public' => array( 'type' => 'boolean' ),
						),
						array( 'name', '-id' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( AuthorProfiles::get_fields() ),
			is_for_colleagues: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Everybody in the Newsroom may see them.
		$page = $this->profiles->list( ListQuery::from_input( $input + array( 'fields' => array() ) ) );
		return array(
			'items'       => $this->profiles->describe_all( $page->rows ),
			'next_cursor' => $page->next_cursor,
		);
	}
}
