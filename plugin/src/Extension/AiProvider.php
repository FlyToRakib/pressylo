<?php
/**
 * A service that offers AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Modules\Ai\AiAnswer;
use Pressylo\Modules\Ai\AiFailure;
use Pressylo\Modules\Ai\AiRequest;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add one with the action "pressylo_register_ai_providers".
 */
abstract class AiProvider implements Registrable {

	/**
	 * Limits that services do not know. We check them ourselves.
	 */
	private const LIMITS = array( 'minLength', 'maxLength', 'minimum', 'maximum', 'minItems', 'maxItems', 'pattern', 'format', 'default' );

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Sends requests.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * Name of the service.
	 */
	abstract public function get_label(): string;

	/**
	 * What a person enters. "is_secret" is never shown again. "is_optional" may stay empty.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	abstract public function get_fields(): array;

	/**
	 * Models that fit. Empty when a person must name them.
	 *
	 * @return array{quick: string, strong: string}
	 */
	abstract public function get_models(): array;

	/**
	 * Prices in US dollars for a million tokens of question and answer.
	 *
	 * @return array<string, array{float, float}> By the beginning of the name of a model.
	 */
	abstract public function get_prices(): array;

	/**
	 * The request. It is always a POST.
	 *
	 * @param AiRequest             $request What is asked.
	 * @param string                $model   Name of the model.
	 * @param array<string, string> $keys    By name of the field.
	 * @return array{url: string, headers: array<string, string>, body: array<string, mixed>}
	 */
	abstract protected function prepare( AiRequest $request, string $model, array $keys ): array;

	/**
	 * Reads a good answer.
	 *
	 * @param array<string, mixed> $body  Its values.
	 * @param string               $model Name of the model that was asked.
	 */
	abstract protected function read( array $body, string $model ): AiAnswer;

	/**
	 * Fields for people who want other models than ours.
	 *
	 * @param bool $is_needed Whether we know none.
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	final protected static function get_model_fields( bool $is_needed = false ): array {
		return array(
			'quick_model'  => array(
				'label'       => __( 'Model for small tasks', 'pressylo' ),
				'help'        => $is_needed ? __( 'Its exact name.', 'pressylo' ) : __( 'Leave it empty. Then we choose a fitting one.', 'pressylo' ),
				'is_secret'   => false,
				'is_optional' => ! $is_needed,
			),
			'strong_model' => array(
				'label'       => __( 'Model for difficult tasks', 'pressylo' ),
				'help'        => $is_needed ? __( 'Leave it empty to use the same one.', 'pressylo' ) : __( 'Leave it empty. Then we choose a fitting one.', 'pressylo' ),
				'is_secret'   => false,
				'is_optional' => true,
			),
		);
	}

	/**
	 * Name of a model.
	 *
	 * @param bool                  $is_strong For difficult tasks.
	 * @param array<string, string> $keys      By name of the field.
	 */
	final public function get_model( bool $is_strong, array $keys ): string {
		$models = $this->get_models();
		$names  = $is_strong
			? array( $keys['strong_model'] ?? '', $models['strong'], $keys['quick_model'] ?? '' )
			: array( $keys['quick_model'] ?? '', $models['quick'] );
		return current( array_filter( $names, static fn( string $name ): bool => '' !== $name ) ) ?: ''; // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- No name is an empty one.
	}

	/**
	 * What an answer has cost.
	 *
	 * @param AiAnswer              $answer The answer.
	 * @param array<string, string> $keys   By name of the field.
	 * @return int In millionths of a US dollar. 0 when nobody knows the price.
	 */
	final public function get_cost( AiAnswer $answer, array $keys ): int {
		list( $input, $output ) = $this->find_price( $answer->model, $keys ) ?? array( 0.0, 0.0 );
		return (int) ceil( $answer->input_tokens * $input + $answer->output_tokens * $output + $answer->search_count * $this->get_search_price() * 1_000_000 );
	}

	/**
	 * Price of a model.
	 *
	 * @param string                $model Its name.
	 * @param array<string, string> $keys  By name of the field.
	 * @return array{float, float}|null US dollars for a million tokens. Null when nobody knows it.
	 */
	final public function find_price( string $model, array $keys ): ?array {
		if ( is_numeric( $keys['input_price'] ?? '' ) && is_numeric( $keys['output_price'] ?? '' ) ) {
			return array( (float) $keys['input_price'], (float) $keys['output_price'] );
		}
		$best = '';
		foreach ( array_keys( $this->get_prices() ) as $name ) {
			$best = str_starts_with( $model, $name ) && strlen( $name ) > strlen( $best ) ? $name : $best;
		}
		return $this->get_prices()[ $best ] ?? null;
	}

	/**
	 * Whether it reads PDF files.
	 */
	public function can_read_documents(): bool {
		return false;
	}

	/**
	 * Whether it can look on the internet.
	 */
	public function can_search_web(): bool {
		return false;
	}

	/**
	 * Whether it can call tools. The assistant needs that.
	 */
	public function can_use_tools(): bool {
		return true;
	}

	/**
	 * Whether it can write down what is said in a file.
	 */
	public function can_transcribe(): bool {
		return false;
	}

	/**
	 * Price of one search on the internet, in US dollars.
	 */
	public function get_search_price(): float {
		return 0.01;
	}

	/**
	 * Whether the address lies in the own network.
	 *
	 * @param array<string, string> $keys By name of the field.
	 */
	public function is_in_own_network( array $keys ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- For the services that can.
		return false;
	}

	/**
	 * Asks the service.
	 *
	 * @param AiRequest             $request What is asked.
	 * @param string                $model   Name of the model.
	 * @param array<string, string> $keys    By name of the field.
	 * @throws AiFailure When there is no answer.
	 */
	public function ask( AiRequest $request, string $model, array $keys ): AiAnswer {
		$sent    = $this->prepare( $request, $model, $keys );
		$headers = array( 'Content-Type' => 'application/json' ) + $sent['headers'];
		$answer  = $this->read( $this->send( $sent['url'], $headers, (string) wp_json_encode( $sent['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $request->most_seconds, $keys ), $model );
		$is_done = null === $request->schema || null !== $answer->data || $answer->calls || '' !== $answer->problem;
		return $is_done ? $answer : new AiAnswer( $answer->model, $answer->text, $answer->input_tokens, $answer->output_tokens, AiAnswer::MALFORMED );
	}

	/**
	 * Writes down what is said in a file.
	 *
	 * @param array{name: string, mime_type: string, data: string, seconds: int} $file The file. "data" as it is.
	 * @param string                                                             $model Name of the strong model.
	 * @param array<string, string>                                              $keys  By name of the field.
	 * @throws AiFailure When it cannot.
	 */
	public function transcribe( array $file, string $model, array $keys ): AiAnswer { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- For the services that can.
		throw new AiFailure( esc_html__( 'This AI service cannot write down what is said.', 'pressylo' ) );
	}

	/**
	 * Sends something and gives back the values of the answer.
	 *
	 * @param string                $url          Full address.
	 * @param array<string, string> $headers      Headers by name.
	 * @param string                $body         What is sent.
	 * @param int                   $most_seconds How long we wait.
	 * @param array<string, string> $keys         By name of the field.
	 * @return array<string, mixed>
	 * @throws AiFailure When it was refused.
	 */
	final protected function send( string $url, array $headers, string $body, int $most_seconds, array $keys ): array {
		try {
			$answer = $this->client->request( 'ai_' . $this->get_key(), 'POST', $url, $headers, $body, $most_seconds, $this->is_in_own_network( $keys ) );
		} catch ( OutsideRequestException $error ) {
			throw new AiFailure( $error->getMessage(), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it was made.
		}
		$values = json_decode( $answer['body'], true );
		if ( 200 === $answer['status'] && is_array( $values ) ) {
			return $values;
		}
		$words = is_array( $values ) ? ( $values['error']['message'] ?? $values['message'] ?? '' ) : '';
		$words = mb_substr( wp_strip_all_tags( is_string( $words ) ? $words : '' ), 0, 300 );
		$code  = $answer['status'];
		/* translators: 1: name of a service, 2: its words or a number. */
		$text         = sprintf( __( '%1$s says: %2$s', 'pressylo' ), $this->get_label(), '' === $words ? (string) $code : $words );
		$is_busy      = in_array( $code, array( 408, 409, 429 ), true ) || $code >= 500;
		$is_key_wrong = in_array( $code, array( 401, 403 ), true );
		throw new AiFailure( esc_html( $text ), $is_busy, $is_key_wrong ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Two yes or no.
	}

	/**
	 * A schema as services want it: every field needed, no others, and
	 * without limits that they do not know.
	 *
	 * @param array<string, mixed> $schema JSON Schema.
	 * @return array<string, mixed>
	 */
	final public static function simplify_schema( array $schema ): array {
		$schema = array_diff_key( $schema, array_flip( self::LIMITS ) );
		if ( isset( $schema['properties'] ) ) {
			$schema['properties']           = array_map( self::simplify_schema( ... ), $schema['properties'] );
			$schema['required']             = array_keys( $schema['properties'] );
			$schema['additionalProperties'] = false;
		}
		if ( isset( $schema['items'] ) ) {
			$schema['items'] = self::simplify_schema( $schema['items'] );
		}
		return $schema;
	}
}
