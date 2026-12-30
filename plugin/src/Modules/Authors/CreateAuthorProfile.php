<?php
/**
 * Makes a profile.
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
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For guests and agencies. People of the staff get theirs with their first
 * article.
 */
final class CreateAuthorProfile extends Action {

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
			'authors.create_author_profile',
			__( 'Create an author', 'pressylo' ),
			__( 'Makes the profile of an author, for example of a guest without an account.', 'pressylo' ),
			ActionEffect::Write,
			'manage_authors',
			InputFields::describe( AuthorProfiles::get_input_fields(), array( 'display_name' ) ),
			InputFields::describe( AuthorProfiles::get_fields() ),
			AuditGroup::Editorial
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
		list( $profile, $change ) = $this->profiles->save( $input, $context->actor->user_id );
		$context->record_change( $change );
		return $this->profiles->describe_all( array( $profile ) )[0];
	}
}
