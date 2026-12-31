<?php
/**
 * Claude, by Anthropic.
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
 * Its models think before they answer. How long is told by "effort".
 */
final class Anthropic extends AiProvider {

	private const URL        = 'https://api.anthropic.com/v1/messages';
	private const VERSION    = '2026-10-21';
	private const WEB_SEARCH = 'web_search_20260318';
	private const SEARCHES   = 6;

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'anthropic';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Anthropic (Claude)';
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
				'help'      => __( 'In the Claude Console: Settings, API keys. It begins with "sk-ant-".', 'pressylo' ),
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
			'quick'  => 'claude-sonnet-5-6',
			'strong' => 'claude-opus-5-6',
		);
	}

	/**
	 * Prices, read on 31 December 2026.
	 *
	 * @return array<string, array{float, float}>
	 */
	public function get_prices(): array {
		return array(
			'claude-fable-5-2' => array( 8.00, 40.00 ),
			'claude-fable-5-1' => array( 10.00, 50.00 ),
			'claude-fable-5'   => array( 10.00, 50.00 ),
			'claude-opus-5-6'  => array( 4.00, 20.00 ),
			'claude-opus-5-5'  => array( 4.00, 20.00 ),
			'claude-opus-5'    => array( 5.00, 25.00 ),
			'claude-opus-4'    => array( 5.00, 25.00 ),
			'claude-sonnet-5'  => array( 2.00, 10.00 ),
			'claude-sonnet-4'  => array( 3.00, 15.00 ),
			'claude-haiku-5-5' => array( 0.10, 0.50 ),
			'claude-haiku-4-5' => array( 1.00, 5.00 ),
		);
	}

	/**
	 * Whether it reads PDF files.
	 */
	public function can_read_documents(): bool {
		return true;
	}

	/**
	 * Whether it can look on the internet.
	 */
	public function can_search_web(): bool {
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
		$messages   = array_map(
			static fn( array $turn ): array => array(
				'role'    => $turn['role'],
				'content' => $turn['text'],
			),
			$request->turns
		);
		$content    = array_map(
			static fn( array $file ): array => array(
				'type'   => 'application/pdf' === $file['mime_type'] ? 'document' : 'image',
				'source' => array(
					'type'       => 'base64',
					'media_type' => $file['mime_type'],
					'data'       => $file['data'],
				),
			),
			$request->files
		);
		$content[]  = array(
			'type' => 'text',
			'text' => $request->text,
		);
		$messages[] = array(
			'role'    => 'user',
			'content' => $content,
		);
		foreach ( $request->exchanges as $exchange ) {
			// What it has thought must come back unchanged.
			$messages[] = array(
				'role'    => 'assistant',
				'content' => $exchange['answer']->raw,
			);
			if ( $exchange['results'] ) {
				$messages[] = array(
					'role'    => 'user',
					'content' => array_map(
						static fn( array $result ): array => array(
							'type'        => 'tool_result',
							'tool_use_id' => $result['id'],
							'content'     => $result['text'],
						),
						$exchange['results']
					),
				);
			}
		}
		$output = array( 'effort' => $request->is_difficult ? 'medium' : 'low' );
		if ( $request->schema ) {
			$output['format'] = array(
				'type'   => 'json_schema',
				'schema' => self::simplify_schema( $request->schema ),
			);
		}
		$tools = array_map(
			static fn( AiTool $tool ): array => array(
				'name'         => $tool->name,
				'description'  => $tool->description,
				'input_schema' => self::simplify_schema( $tool->schema ),
				'strict'       => true,
			),
			$request->tools
		);
		if ( $request->may_search_web ) {
			$tools[] = array(
				'type'     => self::WEB_SEARCH,
				'name'     => 'web_search',
				'max_uses' => self::SEARCHES,
			);
		}
		$headers = array(
			'x-api-key'         => $keys['key'],
			'anthropic-version' => self::VERSION,
		);
		$body    = array(
			'model'         => $model,
			'max_tokens'    => $request->most_tokens,
			'system'        => $request->instructions,
			'messages'      => $messages,
			'output_config' => $output,
		) + ( $tools ? array( 'tools' => $tools ) : array() );
		if ( 1 === preg_match( '/^claude-(?:opus|sonnet|fable)-5/', $model ) ) {
			// Another model answers when the first one declines a harmless question by mistake.
			$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
			$body['fallbacks']         = 'default';
		}
		return array(
			'url'     => self::URL,
			'headers' => $headers,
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
		$texts = array();
		$calls = array();
		foreach ( $body['content'] ?? array() as $block ) {
			if ( 'text' === ( $block['type'] ?? '' ) ) {
				$texts[] = (string) $block['text'];
			} elseif ( 'tool_use' === ( $block['type'] ?? '' ) ) {
				$calls[] = array(
					'id'    => (string) $block['id'],
					'name'  => (string) $block['name'],
					'input' => (array) $block['input'],
				);
			}
		}
		$usage  = $body['usage'] ?? array();
		$reason = $body['stop_reason'] ?? '';
		return new AiAnswer(
			(string) ( $body['model'] ?? $model ),
			trim( implode( "\n", $texts ) ),
			(int) ( $usage['input_tokens'] ?? 0 ) + (int) ( $usage['cache_read_input_tokens'] ?? 0 ) + (int) ( $usage['cache_creation_input_tokens'] ?? 0 ),
			(int) ( $usage['output_tokens'] ?? 0 ),
			match ( $reason ) {
				'max_tokens', 'model_context_window_exceeded', 'pause_turn' => AiAnswer::CUT,
				'refusal'                                                  => AiAnswer::REFUSED,
				'schema_enforcement_failed'                                => AiAnswer::MALFORMED,
				default                                                    => '',
			},
			// With a search there can be words before it. The values stand at the end.
			$texts ? AiAnswer::read_json( $texts[ count( $texts ) - 1 ] ) : null,
			'tool_use' === $reason ? $calls : array(),
			$body['content'] ?? array(),
			(int) ( $usage['server_tool_use']['web_search_requests'] ?? 0 )
		);
	}
}
