<?php
/**
 * Ends or declines a notice.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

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
 * Its contact data goes away for good.
 */
final class EndClassified extends Action {

	/**
	 * What is needed.
	 *
	 * @param Classifieds $classifieds Their rules.
	 */
	public function __construct( private readonly Classifieds $classifieds ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'classifieds.end_classified',
			__( 'End a notice', 'pressylo' ),
			__( 'Takes a notice off the website, or declines one that waits. Its contact data is deleted.', 'pressylo' ),
			ActionEffect::Write,
			'manage_classifieds',
			InputFields::describe(
				array(
					'classified_id' => InputFields::id(),
					'version'       => InputFields::id(),
				)
			),
			InputFields::describe( Classifieds::get_fields() ),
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
		$old = $this->classifieds->find( $input['classified_id'] );
		$new = $this->classifieds->end( $old, $input['version'] );
		$this->classifieds->report( $old, $new, $context );
		return $this->classifieds->describe( $new );
	}
}
