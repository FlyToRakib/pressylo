<?php
/**
 * Checks the keys of an AI service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\AiProvider;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\ActionException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With one tiny question. It costs almost nothing.
 */
final class ConnectedAiKeys {

	/**
	 * What is needed.
	 *
	 * @param AiAccount   $account   Keeps the keys.
	 * @param AiProviders $providers All services.
	 */
	public function __construct(
		private readonly AiAccount $account,
		private readonly AiProviders $providers,
	) {
	}

	/**
	 * Checks keys and saves them.
	 *
	 * @param string                $key     Name of the service.
	 * @param array<string, string> $given   What the person has filled in.
	 * @param int                   $user_id The person.
	 * @throws ActionException When something is missing or wrong.
	 */
	public function connect( string $key, array $given, int $user_id ): AiProvider {
		$provider = $this->providers->get_all()[ $key ] ?? throw ActionException::not_found();
		$saved    = $this->account->get();
		$old      = $saved && $saved[0]->get_key() === $key ? $saved[1] : array();
		$keys     = array();
		$missing  = array();
		foreach ( $provider->get_fields() as $name => $field ) {
			$value = trim( $given[ $name ] ?? '' );
			// A secret is never shown again, so an empty one means "as before".
			$keys[ $name ] = '' === $value && $field['is_secret'] ? $old[ $name ] ?? '' : $value;
			if ( '' === $keys[ $name ] && ! ( $field['is_optional'] ?? false ) ) {
				$missing[ $name ] = esc_html__( 'Please fill this in.', 'pressylo' );
			}
		}
		if ( $missing ) {
			throw ActionException::invalid_input( $missing ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		$user = get_userdata( $user_id );
		if ( $provider->is_in_own_network( $keys ) && ! ( $user && Policy::is_administrator( $user ) ) ) {
			throw new ActionException( 'own_network', esc_html__( 'Only an administrator can connect a service in the own network.', 'pressylo' ), 403 );
		}
		try {
			$this->test( $provider, $keys );
		} catch ( AiFailure $error ) {
			throw ActionException::invalid_input( array( 'keys' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
		}
		$this->account->save( $provider, $keys, $user_id );
		return $provider;
	}

	/**
	 * Asks both models.
	 *
	 * @param AiProvider            $provider The service.
	 * @param array<string, string> $keys     Its keys.
	 */
	public function test( AiProvider $provider, array $keys ): void {
		foreach ( array_unique( array( $provider->get_model( false, $keys ), $provider->get_model( true, $keys ) ) ) as $model ) {
			$provider->ask( new AiRequest( 'You answer in one word.', 'Say hello.', most_tokens: 1000, most_seconds: 30 ), $model, $keys );
		}
	}
}
