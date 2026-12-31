<?php
/**
 * The AI service of this publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\AiProvider;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Http\ConnectedAccountRepository;
use Pressylo\Platform\Http\ServicePause;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * There is one at a time. Its key is kept encrypted and never shown again.
 */
final class AiAccount {

	private const SERVICE   = 'ai_service';
	private const CONNECTED = 'connected';
	private const BROKEN    = 'broken';

	/**
	 * What is needed.
	 *
	 * @param ConnectedAccountRepository $accounts  Keeps the key.
	 * @param AiProviders                $providers All services.
	 * @param ServicePause               $pauses    Knows which service does not answer.
	 */
	public function __construct(
		private readonly ConnectedAccountRepository $accounts,
		private readonly AiProviders $providers,
		private readonly ServicePause $pauses,
	) {
	}

	/**
	 * The service and its keys.
	 *
	 * @return array{AiProvider, array<string, string>}|null Null when none is connected.
	 */
	public function get(): ?array {
		$row      = $this->accounts->find_for_service( self::SERVICE );
		$saved    = $row ? $this->accounts->read_credentials( $row ) : array();
		$provider = $this->providers->get_all()[ $saved['provider'] ?? '' ] ?? null;
		return $provider ? array( $provider, $saved['keys'] ) : null;
	}

	/**
	 * Whether a service is connected.
	 */
	public function is_connected(): bool {
		return null !== $this->accounts->find_for_service( self::SERVICE );
	}

	/**
	 * What is wrong with the service.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		$row      = $this->accounts->find_for_service( self::SERVICE );
		$provider = $row ? $this->get()[0] ?? null : null;
		if ( ! $provider ) {
			return array();
		}
		if ( self::BROKEN === $row['status'] ) {
			/* translators: %s: name of a service. */
			return array( sprintf( __( '%s does not accept the key any more. Connect it again in the settings.', 'pressylo' ), $provider->get_label() ) );
		}
		$seconds = $this->pauses->get_pause( 'ai_' . $provider->get_key() );
		/* translators: 1: name of a service, 2: for example "5 minutes". */
		return $seconds > 0 ? array( sprintf( __( '%1$s does not answer. We ask again in %2$s. Writing and publishing go on without it.', 'pressylo' ), $provider->get_label(), human_time_diff( time(), time() + $seconds ) ) ) : array();
	}

	/**
	 * Saves checked keys.
	 *
	 * @param AiProvider            $provider The service.
	 * @param array<string, string> $keys     By name of the field.
	 * @param int                   $user_id  Who it is.
	 */
	public function save( AiProvider $provider, array $keys, int $user_id ): void {
		$this->accounts->replace(
			self::SERVICE,
			$provider->get_label(),
			array(
				'provider' => $provider->get_key(),
				'keys'     => $keys,
			),
			$user_id
		);
	}

	/**
	 * Forgets the service and its keys.
	 */
	public function forget(): void {
		$this->accounts->forget( self::SERVICE );
	}

	/**
	 * Remembers whether the service still knows the key.
	 *
	 * @param bool $is_working Whether it does.
	 */
	public function mark( bool $is_working ): void {
		$row   = $this->accounts->find_for_service( self::SERVICE );
		$state = $is_working ? self::CONNECTED : self::BROKEN;
		if ( $row && $state !== $row['status'] ) {
			$this->accounts->set_status( $row['id'], $state );
		}
	}

	/**
	 * Schema of describe_all().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		$flag = InputFields::flag();
		return array(
			'key'             => $text,
			'label'           => $text,
			'fields'          => InputFields::describe_list(
				array(
					'name'        => $text,
					'label'       => $text,
					'help'        => $text,
					'is_secret'   => $flag,
					'is_required' => $flag,
					'value'       => $text,
				)
			),
			'quick_model'     => $text,
			'strong_model'    => $text,
			'can_search_web'  => $flag,
			'can_transcribe'  => $flag,
			'can_use_tools'   => $flag,
			'has_known_price' => $flag,
			'is_connected'    => $flag,
			'is_working'      => $flag,
		);
	}

	/**
	 * All services for people.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function describe_all(): array {
		$row   = $this->accounts->find_for_service( self::SERVICE );
		$saved = $row ? $this->accounts->read_credentials( $row ) : array();
		$list  = array();
		foreach ( $this->providers->get_all() as $key => $provider ) {
			$is_connected = ( $saved['provider'] ?? '' ) === $key;
			$keys         = $is_connected ? $saved['keys'] : array();
			$fields       = array();
			foreach ( $provider->get_fields() as $name => $field ) {
				$fields[] = array(
					'name'        => $name,
					'label'       => $field['label'],
					'help'        => $field['help'],
					'is_secret'   => $field['is_secret'],
					'is_required' => ! ( $field['is_optional'] ?? false ),
					'value'       => $field['is_secret'] ? '' : (string) ( $keys[ $name ] ?? '' ),
				);
			}
			$quick  = $provider->get_model( false, $keys );
			$list[] = array(
				'key'             => $key,
				'label'           => $provider->get_label(),
				'fields'          => $fields,
				'quick_model'     => $quick,
				'strong_model'    => $provider->get_model( true, $keys ),
				'can_search_web'  => $provider->can_search_web(),
				'can_transcribe'  => $provider->can_transcribe(),
				'can_use_tools'   => $provider->can_use_tools(),
				'has_known_price' => null !== $provider->find_price( $quick, $keys ),
				'is_connected'    => $is_connected,
				'is_working'      => $is_connected && self::CONNECTED === ( $row['status'] ?? '' ),
			);
		}
		return $list;
	}
}
