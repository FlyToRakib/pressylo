<?php
/**
 * Addresses of the Newsroom and of the area for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Installation;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page of the website is never hidden. When it already uses "/newsroom" or
 * "/account", people choose another address for ours.
 */
final class PageAddresses {

	public const NEWSROOM = 'newsroom';

	public const ACCOUNT = 'account';

	private const OTHER_ACCOUNT_BASES = array( 'my-account', 'reader-account', 'pressylo-account' );

	/**
	 * What is needed.
	 *
	 * @param NewsroomAddress $newsroom     Address of the Newsroom.
	 * @param Installation    $installation Holds the address of the area for readers.
	 * @param PublicPages     $pages        Its page. Missing when the module is off.
	 * @param SiteAddresses   $addresses    What else Pressylo uses.
	 */
	public function __construct(
		private readonly NewsroomAddress $newsroom,
		private readonly Installation $installation,
		private readonly PublicPages $pages,
		private readonly SiteAddresses $addresses,
	) {
	}

	/**
	 * The addresses, and which wanted one is taken.
	 *
	 * @return list<array{key: string, base: string, url: string, conflict: string, suggestion: string}>
	 */
	public function get_all(): array {
		$base  = $this->newsroom->get_base();
		$pages = array(
			array(
				'key'        => self::NEWSROOM,
				'base'       => $base,
				'url'        => $this->newsroom->get_url(),
				'conflict'   => NewsroomAddress::STANDARD_BASE === $base ? '' : $this->newsroom->find_conflict( NewsroomAddress::STANDARD_BASE ),
				'suggestion' => $base,
			),
		);
		$url   = $this->pages->get_url( self::ACCOUNT );
		if ( '' !== $url ) {
			$base     = $this->installation->get_account_bases()[0];
			$conflict = $this->newsroom->find_conflict( $base );
			$free     = array_filter( self::OTHER_ACCOUNT_BASES, fn( string $other ): bool => '' === $this->find_conflict( self::ACCOUNT, $other ) );
			$pages[]  = array(
				'key'        => self::ACCOUNT,
				'base'       => $base,
				'url'        => $url,
				'conflict'   => $conflict,
				'suggestion' => '' === $conflict ? $base : ( reset( $free ) ?: '' ), // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- "false" when all are taken.
			);
		}
		return $pages;
	}

	/**
	 * Why an address cannot be used.
	 *
	 * @param string $key  NEWSROOM or ACCOUNT.
	 * @param string $base First part of the address.
	 * @return string Empty when it is free.
	 */
	public function find_conflict( string $key, string $base ): string {
		$conflict = $this->newsroom->find_conflict( $base );
		if ( '' !== $conflict ) {
			return $conflict;
		}
		$own = self::NEWSROOM === $key ? $this->newsroom->get_all_bases() : array( self::ACCOUNT, ...$this->installation->get_account_bases() );
		if ( ! in_array( $base, $own, true ) && in_array( $base, $this->addresses->get_own_addresses(), true ) ) {
			return __( 'Pressylo uses this address for another page.', 'pressylo' );
		}
		return SiteAddresses::has_section( $base, 0 ) ? __( 'A section uses this address.', 'pressylo' ) : '';
	}

	/**
	 * Moves one of them. Links to the old address keep working.
	 *
	 * @param string $key  NEWSROOM or ACCOUNT.
	 * @param string $base A free address.
	 */
	public function change( string $key, string $base ): void {
		if ( self::NEWSROOM === $key ) {
			$this->newsroom->change_base( $base );
			return;
		}
		$this->installation->change_account_base( $base );
		flush_rewrite_rules( false );
	}
}
