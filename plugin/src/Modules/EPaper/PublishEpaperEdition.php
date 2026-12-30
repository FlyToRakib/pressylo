<?php
/**
 * Puts an edition on the website.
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
 * It needs a page or a PDF.
 */
final class PublishEpaperEdition extends Action {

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
			'epaper.publish_epaper_edition',
			__( 'Publish an edition of the e-paper', 'pressylo' ),
			__( 'Shows an edition to readers.', 'pressylo' ),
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
		$row = $this->epaper->find( $input['edition_id'] );
		if ( ! $row['file_id'] && ! $this->epaper->describe( $row )['page_count'] ) {
			throw new ActionException( 'edition_empty', esc_html__( 'Please add a PDF or pages first.', 'pressylo' ), 409 );
		}
		return $this->epaper->change_status( $row, $input['version'], EpaperEditionRepository::PUBLISHED, $context );
	}
}
