<?php
/**
 * Action: delete a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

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
 * Posts in social networks keep their copy.
 */
final class DeletePhotocard extends Action {

	/**
	 * What is needed.
	 *
	 * @param Photocards $photocards The cards.
	 */
	public function __construct( private readonly Photocards $photocards ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.delete_photocard',
			__( 'Delete a photocard', 'pressylo' ),
			__( 'Deletes a card and its file.', 'pressylo' ),
			ActionEffect::Destructive,
			'create_photocards',
			InputFields::describe( array( 'photocard_id' => InputFields::id() ), array( 'photocard_id' ) ),
			InputFields::describe( array( 'is_deleted' => InputFields::flag() ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$card = $this->photocards->find( $input['photocard_id'], $context->actor );
		$this->photocards->remove( $card );
		$context->record_change( RecordChange::create( 'photocard', $card['id'], get_the_title( $card['article_id'] ), array( 'size' => $card['size'] ), array() ) );
		return array( 'is_deleted' => true );
	}
}
