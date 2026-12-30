<?php
/**
 * Links in emails that work without signing in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each link is signed, so nobody can guess one for another person.
 */
final class SubscriberLinks {

	private const LEAVE   = 'leave';
	private const CONFIRM = 'confirm';

	private const CONFIRM_SECONDS = 7 * DAY_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param Encryptor   $encryptor Has the key.
	 * @param PublicPages $pages     Addresses.
	 */
	public function __construct(
		private readonly Encryptor $encryptor,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Address of the page where a person confirms.
	 *
	 * @param int $subscriber_id Who.
	 */
	public function get_confirm_url( int $subscriber_id ): string {
		return $this->pages->get_url( NewslettersPage::KEY, 'confirm' ) . '#token=' . $this->create( self::CONFIRM, $subscriber_id, time() );
	}

	/**
	 * Who confirms.
	 *
	 * @param string $token From the link.
	 * @return int The subscriber. 0 when the link is wrong or too old.
	 */
	public function read_confirm( string $token ): int {
		$found = $this->read( self::CONFIRM, $token );
		return $found && $found[1] > time() - self::CONFIRM_SECONDS ? $found[0] : 0;
	}

	/**
	 * What a leaving link needs. It works for ever, because emails are kept.
	 *
	 * @param int $subscriber_id Who.
	 * @param int $newsletter_id What.
	 */
	public function create_leave( int $subscriber_id, int $newsletter_id ): string {
		return $this->create( self::LEAVE, $subscriber_id, $newsletter_id );
	}

	/**
	 * Address of the page where a person leaves.
	 *
	 * @param string $token Of create_leave().
	 */
	public function get_leave_url( string $token ): string {
		return $this->pages->get_url( NewslettersPage::KEY, 'leave' ) . "#token={$token}";
	}

	/**
	 * Who leaves what.
	 *
	 * @param string $token From the link.
	 * @return array{0: int, 1: int}|null Subscriber and newsletter.
	 */
	public function read_leave( string $token ): ?array {
		return $this->read( self::LEAVE, $token );
	}

	/**
	 * Signs two numbers.
	 *
	 * @param string $kind   What the link does.
	 * @param int    $first  A number.
	 * @param int    $second Another one.
	 */
	private function create( string $kind, int $first, int $second ): string {
		return "{$first}-{$second}-" . substr( $this->encryptor->hash_for_search( "{$kind}-{$first}-{$second}", 'newsletter_links' ), 0, 40 );
	}

	/**
	 * Checks the signature.
	 *
	 * @param string $kind  What the link does.
	 * @param string $token From the link.
	 * @return array{0: int, 1: int}|null
	 */
	private function read( string $kind, string $token ): ?array {
		if ( 1 !== preg_match( '/^([0-9]{1,18})-([0-9]{1,18})-[0-9a-f]{40}$/', $token, $parts ) ) {
			return null;
		}
		return hash_equals( $this->create( $kind, (int) $parts[1], (int) $parts[2] ), $token ) ? array( (int) $parts[1], (int) $parts[2] ) : null;
	}
}
