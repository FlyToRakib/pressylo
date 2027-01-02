<?php
/**
 * Action: get push messages on a device.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Push\PushSubscriptionRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also changes what it wants to hear about. Nobody has to sign in.
 */
final class SubscribeToPush extends Action {

	public const TYPES = array( 'section', 'topic', 'author' );

	/**
	 * New devices and changes from one connection. An office shares one.
	 */
	private const AN_HOUR = 60;

	private const SERVICES = array( 'fcm.googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com' );

	/**
	 * What is needed.
	 *
	 * @param ReaderDeviceRepository $devices All devices.
	 * @param PublicAuthors          $authors Names.
	 * @param RateLimiter            $limiter Counts.
	 */
	public function __construct(
		private readonly ReaderDeviceRepository $devices,
		private readonly PublicAuthors $authors,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'web_push.subscribe_to_push',
			__( 'Get push messages', 'pressylo' ),
			__( 'A browser of a reader gets push messages about breaking news, sections, topics and authors.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'endpoint'       => InputFields::text( 1000, 10 ),
					'key'            => InputFields::text( 100, 80 ),
					'secret'         => InputFields::text( 30, 20 ),
					'wants_breaking' => InputFields::flag(),
					'topics'         => array(
						'type'     => 'array',
						'maxItems' => 100,
						'items'    => InputFields::describe(
							array(
								'type' => InputFields::choice( self::TYPES ),
								'id'   => InputFields::id(),
							)
						),
					),
				)
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_audited: false,
			is_public: true,
			calls_per_minute: 20
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is no device, or there are too many.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! PushSubscriptionRepository::is_device( $input['endpoint'], $input['key'], $input['secret'] ) || ! self::is_known_service( $input['endpoint'] ) ) {
			throw new ActionException( 'invalid_device', esc_html__( 'This browser cannot get push messages.', 'pressylo' ), 422 );
		}
		$wait_seconds = $this->limiter->count( 'push_device:' . RateLimiter::get_connection( $context->actor->address ), self::AN_HOUR, HOUR_IN_SECONDS );
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
		$topics = array();
		foreach ( $input['topics'] as $topic ) {
			if ( $this->exists( $topic['type'], $topic['id'] ) ) {
				$topics[ "{$topic['type']} {$topic['id']}" ] = $topic;
			}
		}
		$this->devices->save( $input['endpoint'], $input['key'], $input['secret'], $input['wants_breaking'], array_values( $topics ) );
		return array( 'is_done' => true );
	}

	/**
	 * Only services of browsers. Otherwise a stranger could make this website
	 * send requests to any server.
	 *
	 * @param string $endpoint Address that the browser has told.
	 */
	private static function is_known_service( string $endpoint ): bool {
		$host = strtolower( (string) wp_parse_url( $endpoint, PHP_URL_HOST ) );
		/**
		 * Push services of browsers. A name stands for the domain and everything
		 * below it.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $hosts Names.
		 */
		foreach ( (array) apply_filters( 'pressylo_push_services', self::SERVICES ) as $name ) {
			if ( is_string( $name ) && ( $host === $name || str_ends_with( $host, ".{$name}" ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether it can be followed.
	 *
	 * @param string $type "section", "topic" or "author".
	 * @param int    $id   Its number.
	 */
	private function exists( string $type, int $id ): bool {
		return 'author' === $type ? null !== $this->authors->find( $id ) : (bool) term_exists( $id, 'section' === $type ? Terms::SECTION : Terms::TOPIC );
	}
}
