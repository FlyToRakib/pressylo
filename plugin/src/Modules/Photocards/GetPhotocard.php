<?php
/**
 * Action: read one photocard.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the words that a person has chosen.
 */
final class GetPhotocard extends Action {

	/**
	 * What is needed.
	 *
	 * @param Photocards $photocards All cards.
	 */
	public function __construct( private readonly Photocards $photocards ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.get_photocard',
			__( 'Show a photocard', 'pressylo' ),
			__( 'Reads one card with its picture and its fields.', 'pressylo' ),
			ActionEffect::Read,
			'create_photocards',
			InputFields::describe( array( 'photocard_id' => InputFields::id() ) ),
			InputFields::describe( Photocards::get_fields() )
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
		return $this->photocards->describe( $this->photocards->find( $input['photocard_id'], $context->actor ) );
	}
}
