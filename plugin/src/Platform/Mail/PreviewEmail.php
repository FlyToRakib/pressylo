<?php
/**
 * Shows how an email looks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Accounts\AccountMailer;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All emails besides notifications and newsletters, each with an example.
 */
final class PreviewEmail extends Action {

	/**
	 * What is needed.
	 *
	 * @param AccountMailer $accounts Emails about accounts.
	 * @param EmailLayout   $layout   Design of emails.
	 */
	public function __construct(
		private readonly AccountMailer $accounts,
		private readonly EmailLayout $layout,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.preview_email',
			__( 'Look at an email', 'pressylo' ),
			__( 'Shows how the emails of the website look, with an example.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array( 'email' => array( 'default' => 'account_invitation' ) + InputFields::text( 100, 1 ) ), array() ),
			InputFields::describe(
				array(
					'emails' => InputFields::describe_list(
						array(
							'key'   => $text,
							'label' => $text,
						)
					),
					'page'   => $text,
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Which one.
	 * @param ActionContext        $context Who is asking.
	 * @return array{emails: list<array{key: string, label: string}>, page: string}
	 * @throws ActionException When there is no such email.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = get_userdata( $context->actor->user_id );
		/**
		 * Adds examples of emails.
		 *
		 * @param array<string, array{label: string, message: EmailMessage}> $samples By kind.
		 * @param WP_User                                                    $user    Who looks.
		 */
		$samples = $user instanceof WP_User ? (array) apply_filters( 'pressylo_email_samples', $this->accounts->get_samples( $user ), $user ) : array();
		$chosen  = $samples[ $input['email'] ]['message'] ?? null;
		if ( ! $chosen instanceof EmailMessage ) {
			throw ActionException::not_found();
		}
		$emails = array();
		foreach ( $samples as $key => $sample ) {
			$emails[] = array(
				'key'   => (string) $key,
				'label' => $sample['label'],
			);
		}
		return array(
			'emails' => $emails,
			'page'   => $this->layout->create_page( $chosen ),
		);
	}
}
