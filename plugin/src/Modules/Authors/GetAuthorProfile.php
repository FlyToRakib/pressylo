<?php
/**
 * Shows one author.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With everything the form needs.
 */
final class GetAuthorProfile extends Action {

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
			'authors.get_author_profile',
			__( 'Show an author', 'pressylo' ),
			__( 'Shows the profile of one author.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'author_profile_id' => InputFields::id() ) ),
			InputFields::describe( AuthorProfiles::get_fields() ),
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
		return $this->profiles->describe_all( array( $this->profiles->find( $input['author_profile_id'] ) ) )[0];
	}
}
