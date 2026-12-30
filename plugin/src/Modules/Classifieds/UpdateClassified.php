<?php
/**
 * Changes a notice.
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
 * What is not sent stays as it is.
 */
final class UpdateClassified extends Action {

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
			'classifieds.update_classified',
			__( 'Change a notice', 'pressylo' ),
			__( 'Changes texts, kind or days of a notice.', 'pressylo' ),
			ActionEffect::Write,
			'manage_classifieds',
			InputFields::describe(
				array(
					'classified_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + Classifieds::get_input_fields(),
				array( 'classified_id', 'version' )
			),
			InputFields::describe( Classifieds::get_fields() ),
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
		$old = $this->classifieds->find( $input['classified_id'] );
		$new = $this->classifieds->change( $old, $input, $input['version'] );
		$this->classifieds->report( $old, $new, $context );
		return $this->classifieds->describe( $new );
	}
}
