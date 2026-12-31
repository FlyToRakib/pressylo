<?php
/**
 * Changes an edition.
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
 * What is not sent stays as it is. A new PDF brings new pages.
 */
final class UpdateEpaperEdition extends Action {

	/**
	 * What is needed.
	 *
	 * @param EpaperEditions          $epaper   The work.
	 * @param EpaperEditionRepository $editions The editions.
	 */
	public function __construct(
		private readonly EpaperEditions $epaper,
		private readonly EpaperEditionRepository $editions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'epaper.update_epaper_edition',
			__( 'Change an edition of the e-paper', 'pressylo' ),
			__( 'Changes day, name, PDF or pages of an edition.', 'pressylo' ),
			ActionEffect::Write,
			'manage_epaper',
			InputFields::describe(
				array(
					'edition_id' => InputFields::id(),
					'version'    => InputFields::id(),
				) + EpaperEditions::get_input_fields(),
				array( 'edition_id', 'version' )
			),
			InputFields::describe( EpaperEditions::get_fields() ),
			AuditGroup::Editorial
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
		$row    = $this->epaper->find( $input['edition_id'] );
		$files  = $this->epaper->list_files( $row );
		$values = $this->epaper->read( $input, $row );
		if ( isset( $values['file_id'] ) && $values['file_id'] !== $row['file_id'] ) {
			$values['pdf_state'] = $this->epaper->read_pdf( $row['id'], $values['file_id'], $context->actor->user_id );
			$values['problem']   = '';
		}
		$this->editions->update( $row['id'], $values, $input['version'] );
		if ( isset( $input['pages'] ) ) {
			$this->epaper->save_pages( $row['id'], $input['pages'] );
		}
		$context->record_change( RecordChange::create( 'epaper_edition', $row['id'], $row['edition_on'], array_intersect_key( $row, $values ), $values ) );
		$this->epaper->report( $row, 'epaper_updated', $context );
		$row = $this->epaper->find( $row['id'] );
		$this->epaper->protect_files( array_values( array_unique( array( ...$files, ...$this->epaper->list_files( $row ) ) ) ) );
		return $this->epaper->describe( $row );
	}
}
