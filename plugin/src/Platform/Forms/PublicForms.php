<?php
/**
 * Protection of all forms that everybody may send.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Forms;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Rest\ActionRoutes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * No picture puzzle of another company: a field that people do not see, a
 * least time, and a limit for each connection. Pages stay the same for all
 * readers, so the script asks for a token when somebody begins to write.
 */
final class PublicForms {

	/**
	 * Field that only programs fill in.
	 */
	public const TRAP = 'fax_number';

	private const SCRIPT        = 'pressylo-forms';
	private const LEAST_SECONDS = 2;
	private const MOST_SECONDS  = DAY_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param RateLimiter $limiter Counts.
	 */
	public function __construct( private readonly RateLimiter $limiter ) {
	}

	/**
	 * Fields that every such action has.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'form_token' => InputFields::text( 120, 1 ),
			self::TRAP   => InputFields::text( 200 ),
		);
	}

	/**
	 * A token that says when somebody began.
	 *
	 * @param string $form Name of the form.
	 */
	public static function create_token( string $form ): string {
		$time = (string) time();
		return "{$time}." . self::sign( $form, $time );
	}

	/**
	 * Refuses programs and floods.
	 *
	 * @param string               $form    Name of the form.
	 * @param array<string, mixed> $input   With the fields above.
	 * @param Actor                $visitor Who sends it.
	 * @param int                  $most    How many are allowed from one connection.
	 * @param int                  $seconds In which time.
	 * @throws ActionException When it is refused.
	 */
	public function check( string $form, array $input, Actor $visitor, int $most, int $seconds = HOUR_IN_SECONDS ): void {
		$parts = explode( '.', $input['form_token'], 2 );
		$age   = time() - (int) $parts[0];
		if ( '' !== $input[ self::TRAP ] || ! hash_equals( self::sign( $form, $parts[0] ), $parts[1] ?? '' ) || $age > self::MOST_SECONDS || $age < self::LEAST_SECONDS ) {
			throw new ActionException( 'form_refused', esc_html__( 'This could not be sent. Please wait a moment and try again.', 'pressylo' ), 400 );
		}
		$wait_seconds = $this->limiter->count( "form:{$form}:" . RateLimiter::get_connection( $visitor->address ), $most, $seconds );
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
	}

	/**
	 * Signature of a token.
	 *
	 * @param string $form Name of the form.
	 * @param string $time When it was made.
	 */
	private static function sign( string $form, string $time ): string {
		return substr( hash_hmac( 'sha256', "pressylo_form|{$form}|{$time}", wp_salt( 'nonce' ) ), 0, 40 );
	}

	/**
	 * Loads the script and the few styles. Call it when a form is printed.
	 */
	public static function enqueue(): void {
		if ( wp_script_is( self::SCRIPT ) ) {
			return;
		}
		wp_enqueue_script(
			self::SCRIPT,
			plugins_url( 'assets/forms.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		$data = array(
			'url'      => rest_url( ActionRoutes::REST_NAMESPACE . '/' ),
			'tooLarge' => __( 'These files are too large.', 'pressylo' ),
			'failed'   => __( 'This did not work. Please check your connection and try again.', 'pressylo' ),
		);
		wp_add_inline_script( self::SCRIPT, 'window.pressyloForms=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
		wp_enqueue_style( self::SCRIPT, plugins_url( 'assets/forms.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION );
	}

	/**
	 * Prints a form. It says itself what is wrong and that it was sent.
	 *
	 * @param string                                                                                                                                                                                                                                               $action Name of the action, e.g. "readers.register_reader".
	 * @param array<string, array{label: string, kind?: string, help?: string, is_required?: bool, most?: int, autocomplete?: string, value?: string|int|bool, choices?: list<array{value: string|int, label: string, is_chosen?: bool}>, endings?: list<string>}> $fields By name. "kind" is "text", "email", "password", "long_text", "choice", "checkbox", "checkboxes", "number", "files" or "hidden".
	 * @param string                                                                                                                                                                                                                                               $submit Words on the button.
	 * @param string                                                                                                                                                                                                                                               $done   What it says afterwards.
	 * @param string                                                                                                                                                                                                                                               $form   Name for the token. Empty for people who are signed in.
	 */
	public static function print( string $action, array $fields, string $submit, string $done, string $form = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The template uses them.
		self::enqueue();
		require dirname( PRESSYLO_FILE ) . '/templates/forms/form.php';
	}
}
