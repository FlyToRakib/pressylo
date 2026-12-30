<?php
/**
 * The small file that browsers of readers look at.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The web server gives it out without PHP, so thousands of readers of a live
 * blog do not load WordPress. Where no file can be written, REST answers.
 */
final class LiveFile {

	private const FOLDER = 'pressylo/public';

	/**
	 * Where browsers find it.
	 *
	 * @param string $public_key Key of the live blog.
	 */
	public function get_url( string $public_key ): string {
		$folder = wp_upload_dir( null, false );
		$is_own = wp_parse_url( $folder['baseurl'], PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
		return $is_own && is_file( $this->get_path( $public_key ) ) ? set_url_scheme( $folder['baseurl'] . '/' . self::FOLDER . "/live-{$public_key}.json" ) : rest_url( LiveBlogRoute::NAMESPACE . "/live/{$public_key}" );
	}

	/**
	 * Writes the file. A reader never gets half of it.
	 *
	 * @param string               $public_key Key of the live blog.
	 * @param array<string, mixed> $content    What browsers get.
	 */
	public function write( string $public_key, array $content ): void {
		$path   = $this->get_path( $public_key );
		$folder = dirname( $path );
		$text   = (string) wp_json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! wp_mkdir_p( $folder ) || ! wp_is_writable( $folder ) ) {
			return;
		}
		if ( ! is_file( "{$folder}/index.html" ) ) {
			file_put_contents( "{$folder}/index.html", '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- In the uploads folder, where WordPress writes the same way.
		}
		$part = "{$path}." . wp_generate_password( 8, false ) . '.tmp';
		// phpcs:disable WordPress.WP.AlternativeFunctions -- One step, so nobody reads a file that is not finished.
		if ( false !== file_put_contents( $part, $text ) && ! rename( $part, $path ) ) {
			unlink( $part );
		}
		// phpcs:enable
	}

	/**
	 * Takes the file away.
	 *
	 * @param string $public_key Key of the live blog.
	 */
	public function remove( string $public_key ): void {
		wp_delete_file( $this->get_path( $public_key ) );
	}

	/**
	 * Where it lies.
	 *
	 * @param string $public_key Key of the live blog.
	 */
	private function get_path( string $public_key ): string {
		return wp_upload_dir( null, false )['basedir'] . '/' . self::FOLDER . '/live-' . sanitize_key( $public_key ) . '.json';
	}
}
