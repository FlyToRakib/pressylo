<?php
/**
 * Models of OpenAI in Microsoft Azure.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai\Providers;

use Pressylo\Modules\Ai\AiRequest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The owner has made them there and given them names.
 */
final class AzureOpenAi extends OpenAiAnswers {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'azure_openai';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Microsoft Azure OpenAI';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'address' => array(
				'label'     => __( 'Address', 'pressylo' ),
				'help'      => __( 'The endpoint of your resource, for example https://my-newspaper.openai.azure.com', 'pressylo' ),
				'is_secret' => false,
			),
			'key'     => array(
				'label'     => __( 'Key', 'pressylo' ),
				'help'      => __( 'In the Azure portal: your resource, "Keys and Endpoint".', 'pressylo' ),
				'is_secret' => true,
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
		return array(
			'gpt-6.3-astra'  => array( 8.00, 40.00 ),
			'gpt-6.2-sol'    => array( 2.00, 10.00 ),
			'gpt-6.1-terra'  => array( 1.00, 5.00 ),
			'gpt-6-luna'     => array( 0.10, 0.50 ),
			'gpt-transcribe' => array( 1.00, 0.00 ),
		);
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
			'url'     => untrailingslashit( $keys['address'] ) . '/openai/v1/responses',
			'headers' => array( 'api-key' => $keys['key'] ),
			'body'    => self::write_body( $request, $model ),
		);
	}
}
