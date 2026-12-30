<?php
/**
 * Changes files of the media library.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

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
 * One or many at once, e.g. the credit of all photos of an event.
 */
final class UpdateMedia extends Action {

	/**
	 * What is needed.
	 *
	 * @param MediaItems $items Reads and saves files.
	 * @param MediaScope $scope Who may change which.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly MediaScope $scope,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text    = static fn( int $most ): array => array(
			'type'      => 'string',
			'maxLength' => $most,
		);
		$percent = array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 100,
		);
		return new ActionDefinition(
			'media_library.update_media',
			__( 'Change media', 'pressylo' ),
			__( 'Changes words, credit, licence, focal point and collections of files. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'upload_media',
			InputFields::describe(
				array(
					'attachment_ids'  => InputFields::ids( 100, 1 ),
					'title'           => $text( 200 ),
					'alt_text'        => $text( 500 ),
					'caption'         => $text( 2000 ),
					'credit'          => $text( 200 ),
					'source_name'     => $text( 200 ),
					'licence'         => InputFields::choice( array_column( MediaLicence::cases(), 'value' ) ),
					'licence_ends_on' => array( 'type' => array( 'string', 'null' ) ) + InputFields::day(),
					'focal_x'         => $percent,
					'focal_y'         => $percent,
					'collections'     => array(
						'type'     => 'array',
						'items'    => InputFields::text( 100, 1 ),
						'maxItems' => 20,
					),
				),
				array( 'attachment_ids' )
			),
			InputFields::describe( array( 'items' => InputFields::describe_list( MediaItems::get_fields() ) ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When one is missing or somebody else's.
	 */
	public function run( array $input, ActionContext $context ): array {
		$ids    = array_values( array_unique( $input['attachment_ids'] ) );
		$scope  = $this->scope->get( $context->actor );
		$before = $this->items->find( $ids, $scope );
		foreach ( $ids as $id ) {
			$change = $this->items->save( $before[ $id ], $input );
			if ( $change->changes ) {
				$context->record_change( $change );
			}
		}
		$context->raise_event( 'media_updated', array( 'attachment_ids' => $ids ) );
		$after = $this->items->find( $ids, $scope );
		return array( 'items' => $this->items->describe_all( array_map( static fn( int $id ): array => $after[ $id ], $ids ) ) );
	}
}
