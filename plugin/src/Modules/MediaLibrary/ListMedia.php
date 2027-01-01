<?php
/**
 * Lists the files of the media library.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Policy;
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
 * Everybody who writes sees all files, because the archive is for all.
 */
final class ListMedia extends Action {

	/**
	 * What is needed.
	 *
	 * @param MediaItems $items  Reads files.
	 * @param Policy     $policy Knows who works here.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'media_library.list_media',
			__( 'Show media', 'pressylo' ),
			__( 'Lists pictures, videos, sound and documents, and finds them by title, caption, credit and file name.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'search'        => InputFields::text( 100 ),
							'ids'           => InputFields::ids( 200, 1 ),
							'media_type'    => InputFields::choice( array( 'image', 'video', 'audio', 'document' ) ),
							'uploaded_by'   => InputFields::id(),
							'licence'       => InputFields::choice( array_column( MediaLicence::cases(), 'value' ) ),
							'collection_id' => InputFields::id(),
							'has_credit'    => array( 'type' => 'boolean' ),
							'attachment_id' => InputFields::id(),
						),
						array( '-uploaded', 'uploaded' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( MediaItems::get_fields() )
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
		// Guests, such as advertisers, see only what they have sent in.
		$scope = $this->policy->is_colleague( $context->actor ) ? AccessScope::everything() : AccessScope::limited_to( array( 'own' => array( $context->actor->user_id ) ) );
		$page  = $this->items->list( $scope, ListQuery::from_input( $input + array( 'fields' => array() ) ) );
		return array(
			'items'       => $this->items->describe_all( $page->rows ),
			'next_cursor' => $page->next_cursor,
		);
	}
}
