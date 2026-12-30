<?php
/**
 * Deletes an edition.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Files of the media library stay.
 */
final class DeleteEpaperEdition extends Action {

	/**
	 * What is needed.
	 *
	 * @param EpaperEditions $epaper The work.
	 */
	public function __construct( private readonly EpaperEditions $epaper ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'epaper.delete_epaper_edition',
			__( 'Delete an edition of the e-paper', 'pressylo' ),
			__( 'Deletes an edition for good. The PDF and pictures stay in the media library.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_epaper',
			InputFields::describe( array( 'edition_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->epaper->find( $input['edition_id'] );
		$this->epaper->delete( $row );
		$context->record_change( RecordChange::create( 'epaper_edition', $row['id'], $row['edition_on'], array( 'edition_on' => $row['edition_on'] ), array() ) );
		$this->epaper->report( $row, 'epaper_unpublished', $context );
		return array( 'is_done' => true );
	}
}
