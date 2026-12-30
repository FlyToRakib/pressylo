<?php
/**
 * A service that speaks like OpenAI did first.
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
 * Many services and programs on the own server offer this form.
 */
final class CompatibleService extends AiProvider {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'compatible';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return __( 'Another service (OpenAI-compatible)', 'pressylo' );
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'address'      => array(
				'label'     => __( 'Address', 'pressylo' ),
				'help'      => __( 'It usually ends with /v1. An address in your own network can be entered only by an administrator of WordPress.', 'pressylo' ),
				'is_secret' => false,
			),
			'key'          => array(
				'label'       => __( 'Key', 'pressylo' ),
				'help'        => __( 'Programs on your own server often need none.', 'pressylo' ),
				'is_secret'   => true,
				'is_optional' => true,
			),
			'input_price'  => array(
				'label'       => __( 'Price of a million tokens of text that is sent, in US dollars', 'pressylo' ),
				'help'        => __( 'Without prices the monthly limit cannot work.', 'pressylo' ),
				'is_secret'   => false,
				'is_optional' => true,
			),
			'output_price' => array(
				'label'       => __( 'Price of a million tokens of the answer, in US dollars', 'pressylo' ),
				'help'        => '',
				'is_secret'   => false,
				'is_optional' => true,
			),
		) + self::get_model_fields( true );
	}

	/**
	 * Models that fit.
	 *
	 * @return array{quick: string, strong: string}
	 */
	public function get_models(): array {
		return array(
			'quick'  => '',
			'strong' => '',
		);
	}

	/**
	 * Prices, read on 31 December 2026.
	 *
	 * @return array<string, array{float, float}>
	 */
	public function get_prices(): array {
		return array();
	}

	/**
	 * Whether the address lies in the own network.
	 *
	 * @param array<string, string> $keys By name of the field.
	 */
	public function is_in_own_network( array $keys ): bool {
		$parts = wp_parse_url( $keys['address'] );
		$host  = is_array( $parts ) ? (string) ( $parts['host'] ?? '' ) : '';
		return ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || isset( $parts['port'] ) || ! str_contains( $host, '.' ) || false !== filter_var( $host, FILTER_VALIDATE_IP );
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
		$messages   = array(
			array(
				'role'    => 'system',
				'content' => $request->instructions,
			),
			...array_map(
				static fn( array $turn ): array => array(
					'role'    => $turn['role'],
					'content' => $turn['text'],
				),
				$request->turns
			),
		);
		$pictures   = array_map(
			static fn( array $file ): array => array(
				'type'      => 'image_url',
				'image_url' => array( 'url' => "data:{$file['mime_type']};base64,{$file['data']}" ),
			),
			$request->files
		);
		$messages[] = array(
			'role'    => 'user',
			'content' => $pictures ? array(
				...$pictures,
				array(
					'type' => 'text',
					'text' => $request->text,
				),
			) : $request->text,
		);
		foreach ( $request->exchanges as $exchange ) {
			$messages[] = $exchange['answer']->raw;
			foreach ( $exchange['results'] as $result ) {
				$messages[] = array(
					'role'         => 'tool',
					'tool_call_id' => $result['id'],
					'content'      => $result['text'],
				);
			}
		}
		$body = array(
			'model'      => $model,
			'messages'   => $messages,
			'max_tokens' => $request->most_tokens,
		);
		if ( $request->schema ) {
			$body['response_format'] = array(
				'type'        => 'json_schema',
				'json_schema' => array(
					'name'   => 'answer',
					'schema' => self::simplify_schema( $request->schema ),
					'strict' => true,
				),
			);
		}
		if ( $request->tools ) {
			$body['tools'] = array_map(
				static fn( AiTool $tool ): array => array(
					'type'     => 'function',
					'function' => array(
						'name'        => $tool->name,
						'description' => $tool->description,
						'parameters'  => self::simplify_schema( $tool->schema ),
					),
				),
				$request->tools
			);
		}
		return array(
			'url'     => untrailingslashit( $keys['address'] ) . '/chat/completions',
			'headers' => '' === $keys['key'] ? array() : array( 'Authorization' => "Bearer {$keys['key']}" ),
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
		$choice  = $body['choices'][0] ?? array();
		$message = $choice['message'] ?? array();
		$text    = trim( is_string( $message['content'] ?? null ) ? $message['content'] : '' );
		$reason  = $choice['finish_reason'] ?? '';
		return new AiAnswer(
			(string) ( $body['model'] ?? $model ),
			$text,
			(int) ( $body['usage']['prompt_tokens'] ?? 0 ),
			(int) ( $body['usage']['completion_tokens'] ?? 0 ),
			match ( true ) {
				'length' === $reason => AiAnswer::CUT,
				'content_filter' === $reason || ! empty( $message['refusal'] ) => AiAnswer::REFUSED,
				default => '',
			},
			AiAnswer::read_json( $text ),
			array_map(
				static fn( array $call ): array => array(
					'id'    => (string) $call['id'],
					'name'  => (string) $call['function']['name'],
					'input' => AiAnswer::read_json( (string) $call['function']['arguments'] ) ?? array(),
				),
				array_values( (array) ( $message['tool_calls'] ?? array() ) )
			),
			$message
		);
	}
}
