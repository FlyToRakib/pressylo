<?php
/**
 * Ready for Google News.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\Publication;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What Google wants to know about a newspaper. Google News needs no
 * application, and nobody can promise to be shown.
 */
final class NewsReadiness {

	/**
	 * What is needed.
	 *
	 * @param Publication   $publication Name, contact and pages.
	 * @param Brand         $brand       Logo.
	 * @param PublicAuthors $authors     Who writes.
	 */
	public function __construct(
		private readonly Publication $publication,
		private readonly Brand $brand,
		private readonly PublicAuthors $authors,
	) {
	}

	/**
	 * All points.
	 *
	 * @return list<array{key: string, label: string, is_ok: bool, help: string, path: string}>
	 */
	public function check(): array {
		$facts    = $this->publication->get();
		$pictures = $this->brand->get_picture_ids();
		$authors  = $this->authors->find_all( 200 );
		$silent   = count( array_filter( $authors, static fn( array $author ): bool => '' === trim( $author['biography'] ) ) );
		$page     = static fn( string $key ): bool => isset( $facts['pages'][ $key ] );
		return array(
			self::describe( 'visible', __( 'The website may be found', 'pressylo' ), (bool) get_option( 'blog_public' ), __( 'WordPress asks search engines to stay away. Change it under Settings, Reading.', 'pressylo' ), '' ),
			self::describe( 'addresses', __( 'Readable addresses', 'pressylo' ), '' !== (string) get_option( 'permalink_structure' ), __( 'Choose readable addresses.', 'pressylo' ), 'settings/addresses' ),
			self::describe( 'logo', __( 'Logo', 'pressylo' ), $pictures['logo'] > 0, __( 'Upload the logo of the newspaper.', 'pressylo' ), 'settings/appearance' ),
			self::describe( 'publisher', __( 'Publisher', 'pressylo' ), '' !== $facts['publisher'], __( 'Say who publishes the newspaper.', 'pressylo' ), 'settings/publication' ),
			self::describe( 'contact', __( 'Contact', 'pressylo' ), $page( 'contact' ) && ( '' !== $facts['email'] || '' !== $facts['phone'] ), __( 'Choose a page for contact, and enter an email address or phone number.', 'pressylo' ), 'settings/publication' ),
			self::describe( 'about', __( 'About us', 'pressylo' ), $page( 'about' ), __( 'Choose a page about the newspaper and its team.', 'pressylo' ), 'settings/publication' ),
			self::describe( 'rules', __( 'Editorial rules', 'pressylo' ), $page( 'rules' ), __( 'Choose a page with your editorial rules.', 'pressylo' ), 'settings/publication' ),
			self::describe( 'corrections', __( 'Rules for corrections', 'pressylo' ), $page( 'corrections' ), __( 'Choose a page that says how you correct mistakes.', 'pressylo' ), 'settings/publication' ),
			/* translators: %d: number of authors. */
			self::describe( 'authors', __( 'Authors', 'pressylo' ), $authors && ! $silent, $authors ? sprintf( _n( '%d author has written nothing about himself or herself.', '%d authors have written nothing about themselves.', $silent, 'pressylo' ), $silent ) : __( 'Add authors with a few sentences about their work.', 'pressylo' ), 'authors' ),
		);
	}

	/**
	 * One point.
	 *
	 * @param string $key   Its name.
	 * @param string $label What people see.
	 * @param bool   $is_ok Whether it is done.
	 * @param string $help  What to do.
	 * @param string $path  Screen of the Newsroom where it is done.
	 * @return array{key: string, label: string, is_ok: bool, help: string, path: string}
	 */
	private static function describe( string $key, string $label, bool $is_ok, string $help, string $path ): array {
		return array(
			'key'   => $key,
			'label' => $label,
			'is_ok' => $is_ok,
			'help'  => $is_ok ? '' : $help,
			'path'  => $path,
		);
	}
}
