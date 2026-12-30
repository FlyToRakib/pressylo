<?php
/**
 * Action: sign up for newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Never tells whether an address is known.
 */
final class SubscribeToNewsletter extends Action {

	private const MOST_AN_HOUR = 10;

	/**
	 * What is needed.
	 *
	 * @param Subscribers $subscribers Their rules.
	 * @param PublicForms $forms       Refuses programs.
	 */
	public function __construct(
		private readonly Subscribers $subscribers,
		private readonly PublicForms $forms,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.subscribe_to_newsletter',
			__( 'Sign up for a newsletter', 'pressylo' ),
			__( 'A reader signs up for newsletters. An email asks for confirmation first.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'newsletter_ids' => InputFields::ids( 30, 1 ),
					'email'          => array(
						'type'      => 'string',
						'format'    => 'email',
						'maxLength' => 190,
					),
					'has_agreed'     => InputFields::flag(),
				) + PublicForms::get_fields(),
				array( 'newsletter_ids', 'email', 'has_agreed', 'form_token' )
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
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
	 * @throws ActionException When something is missing.
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->forms->check( 'newsletter', $input, $context->actor, self::MOST_AN_HOUR );
		if ( ! $input['has_agreed'] ) {
			throw ActionException::invalid_input( array( 'has_agreed' => esc_html__( 'We need your agreement to send you emails.', 'pressylo' ) ) );
		}
		$newsletters = $this->subscribers->get_open( $input['newsletter_ids'] );
		if ( ! $newsletters ) {
			throw ActionException::invalid_input( array( 'newsletter_ids' => esc_html__( 'Please choose a newsletter.', 'pressylo' ) ) );
		}
		$this->subscribers->sign_up( $input['email'], $newsletters );
		$context->record_change( RecordChange::create( 'subscriber', 0, implode( ', ', $newsletters ), array(), array( 'status' => SubscriberRepository::UNCONFIRMED ) ) );
		return array( 'is_done' => true );
	}
}
