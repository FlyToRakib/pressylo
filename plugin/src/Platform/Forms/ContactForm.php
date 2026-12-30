<?php
/**
 * The contact form.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Forms;


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Always there. What people write goes to an email address and is not stored.
 */
final class ContactForm {

	public const FORM     = 'contact';
	public const SUBJECTS = array( 'question', 'mistake', 'advertising', 'privacy' );

	/**
	 * Lets themes print it.
	 */
	public static function start(): void {
		add_action( 'pressylo_contact_form', self::print( ... ) );
	}

	/**
	 * Words of the subjects.
	 *
	 * @return array<string, string>
	 */
	public static function get_labels(): array {
		return array(
			'question'    => __( 'A question', 'pressylo' ),
			'mistake'     => __( 'A mistake in an article', 'pressylo' ),
			'advertising' => __( 'Advertising', 'pressylo' ),
			'privacy'     => __( 'Privacy and my data', 'pressylo' ),
		);
	}

	/**
	 * Prints the form.
	 */
	private static function print(): void {
		$labels = self::get_labels();
		PublicForms::print(
			'platform.send_contact_message',
			array(
				'subject' => array(
					'label'       => __( 'What is it about?', 'pressylo' ),
					'kind'        => 'choice',
					'is_required' => true,
					'choices'     => array_map(
						static fn( string $subject ): array => array(
							'value'     => $subject,
							'label'     => $labels[ $subject ],
							'is_chosen' => 'question' === $subject,
						),
						self::SUBJECTS
					),
				),
				'name'    => array(
					'label'        => __( 'Your name', 'pressylo' ),
					'is_required'  => true,
					'most'         => 100,
					'autocomplete' => 'name',
				),
				'email'   => array(
					'label'        => __( 'Email address', 'pressylo' ),
					'kind'         => 'email',
					'is_required'  => true,
					'most'         => 190,
					'autocomplete' => 'email',
				),
				'text'    => array(
					'label'       => __( 'Your message', 'pressylo' ),
					'kind'        => 'long_text',
					'help'        => __( 'If it is about an article, please add its address.', 'pressylo' ),
					'is_required' => true,
					'most'        => 5000,
				),
			),
			__( 'Send', 'pressylo' ),
			__( 'Thank you. We have got your message.', 'pressylo' ),
			self::FORM
		);
	}
}
