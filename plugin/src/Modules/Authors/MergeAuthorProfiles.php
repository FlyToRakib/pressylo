<?php
/**
 * Makes one profile out of several.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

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
 * For somebody who was entered twice. All articles stay with the person.
 */
final class MergeAuthorProfiles extends Action {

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
			'authors.merge_author_profiles',
			__( 'Merge authors', 'pressylo' ),
			__( 'Gives all articles of some profiles to another profile, then removes them.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_authors',
			InputFields::describe(
				array(
					'author_profile_ids' => InputFields::ids( 20, 1 ),
					'replacement_id'     => InputFields::id(),
				)
			),
			InputFields::describe( AuthorProfiles::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	public function run( array $input, ActionContext $context ): array {
		$target = $this->profiles->find( $input['replacement_id'] );
		foreach ( array_unique( $input['author_profile_ids'] ) as $id ) {
			$profile = $this->profiles->find( $id );
			if ( $id === $target['id'] || ( $profile['user_id'] && $target['user_id'] ) ) {
				throw new ActionException( 'cannot_merge', esc_html__( 'Two profiles that both have an account cannot become one.', 'pressylo' ), 409 );
			}
			$context->record_change( $this->profiles->merge( $profile, $target ) );
			if ( $profile['user_id'] ) {
				$target = $this->profiles->save(
					array(
						'user_id' => $profile['user_id'],
						'version' => $target['lock_version'],
					),
					$context->actor->user_id,
					$target
				)[0];
			}
			$context->raise_event(
				'author_profile_merged',
				array(
					'author_profile_id' => $id,
					'slug'              => $profile['slug'],
					'replacement_id'    => $target['id'],
				)
			);
		}
		return $this->profiles->describe_all( array( $target ) )[0];
	}
}
