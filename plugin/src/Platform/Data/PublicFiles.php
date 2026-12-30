<?php
/**
 * Small files that everybody may read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The web server gives them out without PHP. They lie in the uploads folder.
 */
final class PublicFiles {

	private const FOLDER = 'pressylo/public';

	/**
	 * Address of a file. Empty when there is none, or when another host has the
	 * uploads, because browsers do not read data from there.
	 *
	 * @param string $name Its name without ".json".
	 */
	public function get_url( string $name ): string {
		$folder = wp_upload_dir( null, false );
		$is_own = wp_parse_url( $folder['baseurl'], PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
		return $is_own && is_file( $this->get_path( $name ) ) ? set_url_scheme( $folder['baseurl'] . '/' . self::FOLDER . "/{$name}.json" ) : '';
	}

	/**
	 * Writes a file. A reader never gets half of it.
	 *
	 * @param string                  $name    Its name without ".json".
	 * @param array<array-key, mixed> $content What browsers get.
	 */
	public function write( string $name, array $content ): void {
		$this->write_file( $this->get_path( $name ), (string) wp_json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Writes a picture.
	 *
	 * @param string $name  Its name without the ending.
	 * @param string $type  "jpg" or "png".
	 * @param string $bytes The picture.
	 * @return string Name of the file. Empty when it could not be written.
	 */
	public function write_picture( string $name, string $type, string $bytes ): string {
		$file = sanitize_key( $name ) . '.' . ( 'png' === $type ? 'png' : 'jpg' );
		$path = $this->get_picture_path( $file );
		$this->write_file( $path, $bytes );
		return is_file( $path ) ? $file : '';
	}

	/**
	 * Where a picture lies.
	 *
	 * @param string $file Name of the file, as write_picture() gave it.
	 */
	public function get_picture_path( string $file ): string {
		return wp_upload_dir( null, false )['basedir'] . '/' . self::FOLDER . '/' . basename( $file );
	}

	/**
	 * Address of a picture.
	 *
	 * @param string $file Name of the file.
	 */
	public function get_picture_url( string $file ): string {
		return set_url_scheme( wp_upload_dir( null, false )['baseurl'] . '/' . self::FOLDER . '/' . basename( $file ) );
	}

	/**
	 * Takes a picture away.
	 *
	 * @param string $file Name of the file.
	 */
	public function remove_picture( string $file ): void {
		if ( '' !== $file ) {
			wp_delete_file( $this->get_picture_path( $file ) );
		}
	}

	/**
	 * Writes a file in one step.
	 *
	 * @param string $path Where it lies.
	 * @param string $text Its content.
	 */
	private function write_file( string $path, string $text ): void {
		$folder = dirname( $path );
		if ( is_file( $path ) && file_get_contents( $path ) === $text ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
			return;
		}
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
	 * Takes a file away.
	 *
	 * @param string $name Its name without ".json".
	 */
	public function remove( string $name ): void {
		wp_delete_file( $this->get_path( $name ) );
	}

	/**
	 * Where it lies.
	 *
	 * @param string $name Its name without ".json".
	 */
	private function get_path( string $name ): string {
		return wp_upload_dir( null, false )['basedir'] . '/' . self::FOLDER . '/' . sanitize_key( $name ) . '.json';
	}
}
