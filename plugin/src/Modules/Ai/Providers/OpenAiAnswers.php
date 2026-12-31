<?php
/**
 * The form that OpenAI and Azure share.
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
 * They call it "Responses".
 */
abstract class OpenAiAnswers extends AiProvider {

	/**
	 * Whether it reads PDF files.
	 */
	public function can_read_documents(): bool {
		return true;
	}

	/**
	 * What is asked, in their form.
	 *
	 * @param AiRequest $request What is asked.
	 * @param string    $model   Name of the model.
	 * @return array<string, mixed>
	 */
	final protected static function write_body( AiRequest $request, string $model ): array {
		$content = array_map(
			static fn( array $file ): array => 'application/pdf' === $file['mime_type'] ? array(
				'type'      => 'input_file',
				'filename'  => 'source.pdf',
				'file_data' => "data:application/pdf;base64,{$file['data']}",
			) : array(
				'type'      => 'input_image',
				'image_url' => "data:{$file['mime_type']};base64,{$file['data']}",
			),
			$request->files
		);
		$input   = array(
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
			array(
				'role'    => 'user',
				'content' => array(
					...$content,
					array(
						'type' => 'input_text',
						'text' => $request->text,
					),
				),
			),
		);
		foreach ( $request->exchanges as $exchange ) {
			array_push( $input, ...array_values( $exchange['answer']->raw ) );
			foreach ( $exchange['results'] as $result ) {
				$input[] = array(
					'type'    => 'function_call_output',
					'call_id' => $result['id'],
					'output'  => $result['text'],
				);
			}
		}
		$tools = array_map(
			static fn( AiTool $tool ): array => array(
				'type'        => 'function',
				'name'        => $tool->name,
				'description' => $tool->description,
				'parameters'  => self::simplify_schema( $tool->schema ),
				'strict'      => true,
			),
			$request->tools
		);
		if ( $request->may_search_web ) {
			$tools[] = array( 'type' => 'web_search' );
		}
		$body = array(
			'model'             => $model,
			'input'             => $input,
			'max_output_tokens' => $request->most_tokens,
			// Nothing is kept there. So its thoughts must come back with the next question.
			'store'             => false,
		);
		if ( $tools ) {
			$body['tools']   = $tools;
			$body['include'] = array( 'reasoning.encrypted_content' );
		}
		if ( $request->schema ) {
			$body['text'] = array(
				'format' => array(
					'type'   => 'json_schema',
					'name'   => 'answer',
					'schema' => self::simplify_schema( $request->schema ),
					'strict' => true,
				),
			);
		}
		return $body;
	}

	/**
	 * Reads a good answer.
	 *
	 * @param array<string, mixed> $body  Its values.
	 * @param string               $model Name of the model that was asked.
	 */
	final protected function read( array $body, string $model ): AiAnswer {
		$texts      = array();
		$calls      = array();
		$searches   = 0;
		$is_refused = false;
		foreach ( $body['output'] ?? array() as $item ) {
			switch ( $item['type'] ?? '' ) {
				case 'message':
					foreach ( $item['content'] ?? array() as $part ) {
						$is_refused = $is_refused || 'refusal' === ( $part['type'] ?? '' );
						$texts[]    = (string) ( $part['text'] ?? '' );
					}
					break;
				case 'function_call':
					$calls[] = array(
						'id'    => (string) $item['call_id'],
						'name'  => (string) $item['name'],
						'input' => AiAnswer::read_json( (string) $item['arguments'] ) ?? array(),
					);
					break;
				case 'web_search_call':
					++$searches;
			}
		}
		$text = trim( implode( "\n", $texts ) );
		return new AiAnswer(
			(string) ( $body['model'] ?? $model ),
			$text,
			(int) ( $body['usage']['input_tokens'] ?? 0 ),
			(int) ( $body['usage']['output_tokens'] ?? 0 ),
			match ( true ) {
				$is_refused || 'content_filter' === ( $body['incomplete_details']['reason'] ?? '' ) => AiAnswer::REFUSED,
				'incomplete' === ( $body['status'] ?? '' ) => AiAnswer::CUT,
				default => '',
			},
			AiAnswer::read_json( $text ),
			$calls,
			$body['output'] ?? array(),
			$searches
		);
	}

	/**
	 * Writes down what is said in a file.
	 *
	 * @param string                                                             $url     Where to.
	 * @param array<string, string>                                              $headers With the key.
	 * @param array{name: string, mime_type: string, data: string, seconds: int} $file    The file.
	 * @param string                                                             $model   Name of the model for speech.
	 * @param array<string, string>                                              $keys    By name of the field.
	 */
	final protected function send_file( string $url, array $headers, array $file, string $model, array $keys ): AiAnswer {
		$border = 'pressylo' . wp_generate_password( 32, false );
		$body   = "--{$border}\r\nContent-Disposition: form-data; name=\"model\"\r\n\r\n{$model}\r\n"
			. "--{$border}\r\nContent-Disposition: form-data; name=\"file\"; filename=\"" . sanitize_file_name( $file['name'] ) . "\"\r\nContent-Type: {$file['mime_type']}\r\n\r\n{$file['data']}\r\n--{$border}--\r\n";
		$answer = $this->send( $url, array( 'Content-Type' => "multipart/form-data; boundary={$border}" ) + $headers, $body, 180, $keys );
		return new AiAnswer( $model, trim( (string) ( $answer['text'] ?? '' ) ), 0, 0 );
	}
}
