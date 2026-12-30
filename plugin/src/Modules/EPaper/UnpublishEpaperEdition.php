<?php
/**
 * Takes an edition off the website.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It becomes a draft again.
 */
final class UnpublishEpaperEdition extends Action {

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
			'epaper.unpublish_epaper_edition',
			__( 'Take an edition off the website', 'pressylo' ),
			__( 'Readers do not see this edition any more. Nothing is deleted.', 'pressylo' ),
			ActionEffect::Write,
			'manage_epaper',
			InputFields::describe(
				array(
					'edition_id' => InputFields::id(),
					'version'    => InputFields::id(),
				)
			),
			InputFields::describe( EpaperEditions::get_fields() ),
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
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->epaper->change_status( $this->epaper->find( $input['edition_id'] ), $input['version'], EpaperEditionRepository::DRAFT, $context );
	}
}
