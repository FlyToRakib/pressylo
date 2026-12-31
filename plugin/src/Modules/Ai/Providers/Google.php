<?php
/**
 * Gemini, by Google.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai\Providers;

use Pressylo\Extension\AiProvider;
use Pressylo\Modules\Ai\AiAnswer;
use Pressylo\Modules\Ai\AiRequest;
use Pressylo\Modules\Ai\AiTool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its search on the internet is not used: Google wants its own buttons to be shown with the result.
 */
final class Google extends AiProvider {

	private const ADDRESS = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'google';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Google (Gemini)';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'key' => array(
				'label'     => __( 'Key', 'pressylo' ),
				'help'      => __( 'In Google AI Studio: "Get API key".', 'pressylo' ),
				'is_secret' => true,
			),
		) + self::get_model_fields();
	}

	/**
	 * Models that fit.
	 *
	 * @return array{quick: string, strong: string}
	 */
	public function get_models(): array {
		return array(
			'quick'  => 'gemini-3.8-flash',
			'strong' => 'gemini-4-neon',
		);
	}

	/**
	 * Prices, read on 31 December 2026.
	 *
	 * @return array<string, array{float, float}>
	 */
	public function get_prices(): array {
		return array(
			'gemini-4-carbon'       => array( 4.00, 20.00 ),
			'gemini-4-neon'         => array( 3.00, 15.00 ),
			'gemini-4-hydrogen'     => array( 1.50, 7.50 ),
			'gemini-3.8-flash'      => array( 1.50, 7.50 ),
			'gemini-3.5-flash-lite' => array( 0.30, 2.50 ),
		);
	}

	/**
	 * Whether it can write down what is said in a file.
	 */
	public function can_transcribe(): bool {
		return true;
	}

	/**
	 * Writes down what is said in a file.
	 *
	 * @param array{name: string, mime_type: string, data: string, seconds: int} $file  The file.
	 * @param string                                                             $model Name of the strong model.
	 * @param array<string, string>                                              $keys  By name of the field.
	 */
	public function transcribe( array $file, string $model, array $keys ): AiAnswer {
		$sound = array(
			'mime_type' => $file['mime_type'],
			'data'      => base64_encode( $file['data'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Files are sent like this.
		);
		return $this->ask( new AiRequest( 'You write down speech.', 'Write down every word that is said, in the language that is spoken. Start a new paragraph when another person speaks. Write nothing else.', files: array( $sound ), most_tokens: 32000, most_seconds: 180 ), $model, $keys );
	}

	/**
	 * Whether it reads PDF files.
	 */
	public function can_read_documents(): bool {
		return true;
	}

	/**
	 * The request.
	 *
	 * @param AiRequest             $request What is asked.
	 * @param string                $model   Name of the model.
	 * @param array<string, string> $keys    By name of the field.
	 * @return array{url: string, headers: array<string, string>, body: array<string, mixed>}
	 */
	protected function prepare( AiRequest $request, string $model, array $keys ): array {
		$contents   = array_map(
			static fn( array $turn ): array => array(
				'role'  => 'user' === $turn['role'] ? 'user' : 'model',
				'parts' => array( array( 'text' => $turn['text'] ) ),
			),
			$request->turns
		);
		$parts      = array_map(
			static fn( array $file ): array => array(
				'inlineData' => array(
					'mimeType' => $file['mime_type'],
					'data'     => $file['data'],
				),
			),
			$request->files
		);
		$contents[] = array(
			'role'  => 'user',
			'parts' => array( ...$parts, array( 'text' => $request->text ) ),
		);
		foreach ( $request->exchanges as $exchange ) {
			$contents[] = $exchange['answer']->raw;
			$contents[] = array(
				'role'  => 'user',
				'parts' => array_map(
					static fn( array $result ): array => array(
						'functionResponse' => array(
							'name'     => $result['name'],
							'response' => array( 'result' => $result['text'] ),
						) + ( str_starts_with( $result['id'], 'call_' ) ? array() : array( 'id' => $result['id'] ) ),
					),
					$exchange['results']
				),
			);
		}
		$config = array( 'maxOutputTokens' => $request->most_tokens );
		if ( $request->schema ) {
			$config['responseFormat'] = array(
				'text' => array(
					'mimeType' => 'APPLICATION_JSON',
					'schema'   => self::simplify_schema( $request->schema ),
				),
			);
		}
		$body = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => $request->instructions ) ) ),
			'contents'          => $contents,
			'generationConfig'  => $config,
		);
		if ( $request->tools ) {
			$body['tools'] = array(
				array(
					'functionDeclarations' => array_map(
						static fn( AiTool $tool ): array => array(
							'name'                 => $tool->name,
							'description'          => $tool->description,
							'parametersJsonSchema' => self::simplify_schema( $tool->schema ),
						),
						$request->tools
					),
				),
			);
		}
		return array(
			'url'     => self::ADDRESS . rawurlencode( $model ) . ':generateContent',
			'headers' => array( 'x-goog-api-key' => $keys['key'] ),
			'body'    => $body,
		);
	}

	/**
	 * Reads a good answer.
	 *
	 * @param array<string, mixed> $body  Its values.
	 * @param string               $model Name of the model that was asked.
	 */
	protected function read( array $body, string $model ): AiAnswer {
		$candidate = $body['candidates'][0] ?? array();
		$texts     = array();
		$calls     = array();
		foreach ( $candidate['content']['parts'] ?? array() as $place => $part ) {
			if ( isset( $part['functionCall'] ) ) {
				$calls[] = array(
					'id'    => (string) ( $part['functionCall']['id'] ?? "call_{$place}" ),
					'name'  => (string) $part['functionCall']['name'],
					'input' => (array) ( $part['functionCall']['args'] ?? array() ),
				);
			} elseif ( empty( $part['thought'] ) ) {
				$texts[] = (string) ( $part['text'] ?? '' );
			}
		}
		$text  = trim( implode( '', $texts ) );
		$usage = $body['usageMetadata'] ?? array();
		return new AiAnswer(
			(string) ( $body['modelVersion'] ?? $model ),
			$text,
			(int) ( $usage['promptTokenCount'] ?? 0 ),
			(int) ( $usage['candidatesTokenCount'] ?? 0 ) + (int) ( $usage['thoughtsTokenCount'] ?? 0 ),
			match ( $candidate['finishReason'] ?? 'BLOCKED' ) {
				'STOP'       => '',
				'MAX_TOKENS' => AiAnswer::CUT,
				default      => AiAnswer::REFUSED,
			},
			AiAnswer::read_json( $text ),
			$calls,
			$candidate['content'] ?? array()
		);
	}
}
