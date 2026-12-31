<?php
/**
 * Changes a profile.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody may change the own one, except to whom it belongs and whether
 * readers see it.
 */
final class UpdateAuthorProfile extends Action {

	/**
	 * What is needed.
	 *
	 * @param AuthorProfiles $profiles Reads and saves profiles.
	 * @param Policy         $policy   Who may change others.
	 */
	public function __construct(
		private readonly AuthorProfiles $profiles,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'authors.update_author_profile',
			__( 'Change an author', 'pressylo' ),
			__( 'Changes the profile of an author. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'author_profile_id' => InputFields::id(),
					'version'           => InputFields::id(),
				) + AuthorProfiles::get_input_fields(),
				array( 'author_profile_id', 'version' )
			),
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
	 * @throws ActionException When it is somebody else's.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = $this->profiles->find( $input['author_profile_id'] );
		if ( ! $this->policy->can( $context->actor, 'manage_authors' ) && ( $before['user_id'] !== $context->actor->user_id || isset( $input['user_id'] ) || isset( $input['is_public'] ) ) ) {
			throw ActionException::permission_denied();
		}
		list( $profile, $change ) = $this->profiles->save( $input, $context->actor->user_id, $before );
		if ( $change->changes ) {
			$context->record_change( $change );
			$context->raise_event(
				'author_profile_updated',
				array(
					'author_profile_id' => $profile['id'],
					'old_slug'          => $before['slug'],
					'slug'              => $profile['slug'],
				)
			);
		}
		return $this->profiles->describe_all( array( $profile ) )[0];
	}
}
