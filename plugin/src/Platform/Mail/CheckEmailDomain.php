<?php
/**
 * Looks at the public entries of the sender's domain.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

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
 * Without SPF, DKIM and DMARC many emails end in the spam folder.
 */
final class CheckEmailDomain extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailDomainCheck $check    Looks at the entries.
	 * @param EmailSettings    $settings Address of the sender.
	 */
	public function __construct(
		private readonly EmailDomainCheck $check,
		private readonly EmailSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.check_email_domain',
			__( 'Check the domain of the sender', 'pressylo' ),
			__( 'Looks at the public entries SPF, DKIM and DMARC.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array( 'dkim_selector' => InputFields::text( 63 ) ), array() ),
			InputFields::describe(
				array(
					'domain'  => $text,
					'results' => InputFields::describe_list(
						array(
							'check' => $text,
							'state' => $text,
							'text'  => $text,
						)
					),
				)
			),
			is_interactive_only: true,
			calls_per_minute: 10
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Name of the signature.
	 * @param ActionContext        $context Who is asking.
	 * @return array{domain: string, results: list<array{check: string, state: string, text: string}>}
	 * @throws ActionException When the domain is not on the internet.
	 */
	public function run( array $input, ActionContext $context ): array {
		$selector = $input['dkim_selector'];
		if ( '' !== $selector && 1 !== preg_match( '/^[A-Za-z0-9]([A-Za-z0-9._-]*[A-Za-z0-9])?$/D', $selector ) ) {
			throw ActionException::invalid_input( array( 'dkim_selector' => esc_html__( 'Use letters, numbers, dots and dashes.', 'pressylo' ) ) );
		}
		$address = $this->settings->get_from_address();
		$domain  = '' === $address ? (string) preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) : substr( (string) strrchr( $address, '@' ), 1 );
		if ( ! str_contains( $domain, '.' ) ) {
			throw new ActionException( 'no_domain', esc_html__( 'First enter the address that emails come from.', 'pressylo' ), 422 );
		}
		return array(
			'domain'  => $domain,
			'results' => $this->check->check( $domain, $selector ),
		);
	}
}
