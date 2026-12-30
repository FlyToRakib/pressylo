<?php
/**
 * The connection that WordPress itself has.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai\Providers;

use Pressylo\Extension\AiProvider;
use Pressylo\Modules\Ai\AiAnswer;
use Pressylo\Modules\Ai\AiFailure;
use Pressylo\Modules\Ai\AiRequest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Other plugins can read its keys, so it is not the first choice. It chooses the model by itself.
 */
final class WordPressAi extends AiProvider {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- A name in code.
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return __( 'The AI connection of WordPress', 'pressylo' );
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array();
	}

	/**
	 * WordPress chooses.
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
	 * Nobody tells us the prices.
	 *
	 * @return array<string, array{float, float}>
	 */
	public function get_prices(): array {
		return array();
	}

	/**
	 * Whether it can call tools. Ours need more than it offers.
	 */
	public function can_use_tools(): bool {
		return false;
	}

	/**
	 * Asks the service.
	 *
	 * @param AiRequest             $request What is asked.
	 * @param string                $model   Not used.
	 * @param array<string, string> $keys    Not used.
	 * @throws AiFailure When there is no answer.
	 */
	public function ask( AiRequest $request, string $model, array $keys ): AiAnswer { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress has its own.
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			throw new AiFailure( esc_html__( 'This WordPress has no AI connection.', 'pressylo' ) );
		}
		$prompt = wp_ai_client_prompt( $request->text )->using_system_instruction( $request->instructions )->using_max_tokens( $request->most_tokens );
		foreach ( $request->files as $file ) {
			$prompt = $prompt->with_file( "data:{$file['mime_type']};base64,{$file['data']}", $file['mime_type'] );
		}
		if ( $request->schema ) {
			$prompt = $prompt->as_json_response( self::simplify_schema( $request->schema ) );
		}
		$wait = static fn(): int => $request->most_seconds;
		add_filter( 'wp_ai_client_default_request_timeout', $wait );
		try {
			$result = $prompt->generate_text_result();
		} finally {
			remove_filter( 'wp_ai_client_default_request_timeout', $wait );
		}
		if ( is_wp_error( $result ) ) {
			throw new AiFailure( esc_html( mb_substr( wp_strip_all_tags( $result->get_error_message() ), 0, 300 ) ), true );
		}
		$text  = trim( $result->toText() );
		$usage = $result->getTokenUsage();
		$data  = $request->schema ? AiAnswer::read_json( $text ) : null;
		return new AiAnswer( $result->getModelMetadata()->getId(), $text, $usage->getPromptTokens(), $usage->getCompletionTokens(), $request->schema && null === $data ? AiAnswer::MALFORMED : '', $data );
	}

	/**
	 * Not used: WordPress sends the request.
	 *
	 * @param AiRequest             $request What is asked.
	 * @param string                $model   Name of the model.
	 * @param array<string, string> $keys    By name of the field.
	 * @return array{url: string, headers: array<string, string>, body: array<string, mixed>}
	 */
	protected function prepare( AiRequest $request, string $model, array $keys ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- See above.
		return array(
			'url'     => '',
			'headers' => array(),
			'body'    => array(),
		);
	}

	/**
	 * Not used: WordPress reads the answer.
	 *
	 * @param array<string, mixed> $body  Its values.
	 * @param string               $model Name of the model that was asked.
	 */
	protected function read( array $body, string $model ): AiAnswer { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed -- See above.
		return new AiAnswer( $model, '', 0, 0 );
	}
}
