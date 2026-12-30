<?php
/**
 * A reader sends a notice.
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
use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It waits until somebody of the newspaper approves it.
 */
final class SubmitClassified extends Action {

	private const MOST_AN_HOUR = 5;

	/**
	 * What is needed.
	 *
	 * @param Classifieds $classifieds Their rules.
	 * @param PublicForms $forms       Refuses programs.
	 */
	public function __construct(
		private readonly Classifieds $classifieds,
		private readonly PublicForms $forms,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'classifieds.submit_classified',
			__( 'Send a notice', 'pressylo' ),
			__( 'A reader sends a notice for the classifieds.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( Classifieds::get_text_fields() + PublicForms::get_fields(), array( 'category', 'title', 'body', 'contact', 'form_token' ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_audited: false,
			is_public: true,
			calls_per_minute: 10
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
		$this->forms->check( ClassifiedsPage::FORM, $input, $context->actor, self::MOST_AN_HOUR );
		$new = $this->classifieds->add( array_intersect_key( $input, Classifieds::get_text_fields() ), ClassifiedRepository::WAITING, 0 );
		$context->raise_event( 'classified_submitted', array( 'classified_id' => $new['id'] ) );
		return array( 'is_done' => true );
	}
}
