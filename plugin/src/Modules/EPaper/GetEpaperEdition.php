<?php
/**
 * Opens an edition.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With its pages.
 */
final class GetEpaperEdition extends Action {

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
			'epaper.get_epaper_edition',
			__( 'Open an edition of the e-paper', 'pressylo' ),
			__( 'Shows an edition of the e-paper with its pages.', 'pressylo' ),
			ActionEffect::Read,
			'manage_epaper',
			InputFields::describe( array( 'edition_id' => InputFields::id() ) ),
			InputFields::describe( EpaperEditions::get_fields() )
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
		return $this->epaper->describe( $this->epaper->find( $input['edition_id'] ) );
	}
}
