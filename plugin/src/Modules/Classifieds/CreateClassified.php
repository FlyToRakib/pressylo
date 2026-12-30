<?php
/**
 * Adds a notice.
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
 * From people of the newspaper, so it is public at once or on its first day.
 */
final class CreateClassified extends Action {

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
			'classifieds.create_classified',
			__( 'Add a notice', 'pressylo' ),
			__( 'Adds a notice with its first and last day. Readers see it between these days.', 'pressylo' ),
			ActionEffect::Write,
			'manage_classifieds',
			InputFields::describe( Classifieds::get_input_fields(), array( 'category', 'title', 'body', 'contact' ) ),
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
		$new = $this->classifieds->add( $input, ClassifiedRepository::PUBLISHED, $context->actor->user_id );
		$this->classifieds->report( array(), $new, $context );
		return $this->classifieds->describe( $new );
	}
}
