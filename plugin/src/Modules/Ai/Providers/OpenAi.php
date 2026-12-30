<?php
/**
 * ChatGPT, by OpenAI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai\Providers;

use Pressylo\Modules\Ai\AiAnswer;
use Pressylo\Modules\Ai\AiRequest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * We ask it to keep nothing of what we send.
 */
final class OpenAi extends OpenAiAnswers {

	private const ADDRESS      = 'https://api.openai.com/v1/';
	private const SPEECH_MODEL = 'gpt-transcribe';
	private const MINUTE_PRICE = 0.0045;

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'openai';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'OpenAI (ChatGPT)';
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
				'help'      => __( 'On platform.openai.com: Settings, API keys. It begins with "sk-".', 'pressylo' ),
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
			'quick'  => 'gpt-6.1-terra',
			'strong' => 'gpt-6.2-sol',
		);
	}

	/**
	 * Prices, read on 31 December 2026.
	 *
	 * @return array<string, array{float, float}>
	 */
	public function get_prices(): array {
		return array(
			'gpt-6.3-astra'  => array( 8.00, 40.00 ),
			'gpt-6.2-sol'    => array( 2.00, 10.00 ),
			'gpt-6.1-terra'  => array( 1.00, 5.00 ),
			'gpt-6-luna'     => array( 0.10, 0.50 ),
			'gpt-transcribe' => array( 1.00, 0.00 ),
		);
	}

	/**
	 * Whether it can look on the internet.
	 */
	public function can_search_web(): bool {
		return true;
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
	 * @param string                                                             $model Not needed, there is an own model for it.
	 * @param array<string, string>                                              $keys  By name of the field.
	 */
	public function transcribe( array $file, string $model, array $keys ): AiAnswer { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed -- For other services.
		$answer = $this->send_file( self::ADDRESS . 'audio/transcriptions', array( 'Authorization' => "Bearer {$keys['key']}" ), $file, self::SPEECH_MODEL, $keys );
		// It is paid by the minute. The number of tokens gives the same price with the price of the model, see get_prices().
		return new AiAnswer( $answer->model, $answer->text, (int) ceil( $file['seconds'] / 60 * self::MINUTE_PRICE * 1_000_000 ), 0 );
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
		return array(
			'url'     => self::ADDRESS . 'responses',
			'headers' => array( 'Authorization' => "Bearer {$keys['key']}" ),
			'body'    => self::write_body( $request, $model ),
		);
	}
}
