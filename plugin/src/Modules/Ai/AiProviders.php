<?php
/**
 * All services that offer AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\AiProvider;
use Pressylo\Extension\Registry;
use Pressylo\Modules\Ai\Providers\Anthropic;
use Pressylo\Modules\Ai\Providers\AzureOpenAi;
use Pressylo\Modules\Ai\Providers\CompatibleService;
use Pressylo\Modules\Ai\Providers\Google;
use Pressylo\Modules\Ai\Providers\OpenAi;
use Pressylo\Modules\Ai\Providers\WordPressAi;
use Pressylo\Platform\Http\HttpClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made when first needed.
 */
final class AiProviders {

	/**
	 * All of them.
	 *
	 * @var Registry<AiProvider>|null
	 */
	private ?Registry $providers = null;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Sends requests.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * All of them.
	 *
	 * @return array<string, AiProvider> By key.
	 */
	public function get_all(): array {
		if ( ! $this->providers ) {
			$this->providers = new Registry( AiProvider::class );
			$this->providers->add(
				new Anthropic( $this->client ),
				new OpenAi( $this->client ),
				new Google( $this->client ),
				new AzureOpenAi( $this->client ),
				new CompatibleService( $this->client )
			);
			if ( function_exists( 'wp_ai_client_prompt' ) ) {
				$this->providers->add( new WordPressAi( $this->client ) );
			}
			/**
			 * Adds another service that offers AI.
			 *
			 * @since 1.0.0
			 *
			 * @param Registry<AiProvider> $registry All services.
			 * @param HttpClient           $client   For the constructor.
			 */
			do_action( 'pressylo_register_ai_providers', $this->providers, $this->client );
		}
		return $this->providers->get_all();
	}
}
