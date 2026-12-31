<?php
/**
 * Begins an edition.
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
 * As a draft.
 */
final class CreateEpaperEdition extends Action {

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
			'epaper.create_epaper_edition',
			__( 'Add an edition of the e-paper', 'pressylo' ),
			__( 'Adds an edition for one day, from a PDF or from pictures of its pages.', 'pressylo' ),
			ActionEffect::Write,
			'manage_epaper',
			InputFields::describe( EpaperEditions::get_input_fields(), array( 'edition_on' ) ),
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
		$values = $this->epaper->read( $input );
		$id     = $this->editions->insert(
			$values + array(
				'edition_name' => '',
				'file_id'      => 0,
				'pdf_state'    => empty( $values['file_id'] ) ? 'none' : 'waiting',
				'problem'      => '',
				'status'       => EpaperEditionRepository::DRAFT,
			),
			$context->actor->user_id
		);
		$this->epaper->save_pages( $id, $input['pages'] ?? array() );
		$this->epaper->read_pdf( $id, $values['file_id'] ?? 0, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'epaper_edition', $id, $values['edition_on'], array(), $values ) );
		$row = $this->epaper->find( $id );
		$this->epaper->protect_files( $this->epaper->list_files( $row ) );
		return $this->epaper->describe( $row );
	}
}
