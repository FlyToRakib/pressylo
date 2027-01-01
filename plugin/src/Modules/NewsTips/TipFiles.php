<?php
/**
 * Files that came with a tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use finfo;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Crypto\Encryptor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Encrypted, with a name that nobody can guess. They never leave the website
 * except through a checked action.
 */
final class TipFiles {

	public const MOST_FILES = 3;
	public const MOST_BYTES = 8 * MB_IN_BYTES;
	public const ENDINGS    = array( 'jpg', 'jpeg', 'png', 'webp', 'heic', 'pdf', 'txt', 'docx', 'xlsx', 'mp3', 'm4a', 'mp4' );

	/**
	 * What must be inside, by ending. Sound and video have too many kinds to
	 * know them all.
	 */
	private const CONTENTS = array(
		'jpg'  => '~^image/jpeg$~',
		'jpeg' => '~^image/jpeg$~',
		'png'  => '~^image/png$~',
		'webp' => '~^image/webp$~',
		'heic' => '~^(image/hei[cf]|application/octet-stream)~',
		'pdf'  => '~^application/pdf$~',
		'txt'  => '~^(text/plain|application/(json|csv|octet-stream))~',
		'docx' => '~^application/(zip|octet-stream|vnd\.openxmlformats)~',
		'xlsx' => '~^application/(zip|octet-stream|vnd\.openxmlformats)~',
		'mp3'  => '~^(audio/|application/octet-stream)~',
		'm4a'  => '~^(audio/|video/|application/octet-stream)~',
		'mp4'  => '~^(audio/|video/|application/octet-stream)~',
	);

	private const FOLDER  = 'pressylo/private';
	private const PURPOSE = 'news_tip_file';

	/**
	 * What is needed.
	 *
	 * @param Encryptor $encryptor Protects them.
	 */
	public function __construct( private readonly Encryptor $encryptor ) {
	}

	/**
	 * How much all files of a tip may have, on this server. They grow by a third on their way.
	 */
	public static function get_most_bytes(): int {
		$server = wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
		return $server > 0 ? min( self::MOST_BYTES, (int) ( $server * 0.7 ) ) : self::MOST_BYTES;
	}

	/**
	 * Reads what a browser has sent.
	 *
	 * @param list<array{name: string, content: string}> $files Content in Base64.
	 * @return list<array{name: string, bytes: string}>
	 * @throws ActionException When a file is not allowed.
	 */
	public static function read( array $files ): array {
		$found = array();
		$size  = 0;
		foreach ( $files as $file ) {
			$name  = sanitize_file_name( $file['name'] );
			$bytes = base64_decode( $file['content'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A file inside of JSON.
			if ( false === $bytes || '' === $bytes || ! in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), self::ENDINGS, true ) || ! self::is_what_it_says( $name, $bytes ) ) {
				throw ActionException::invalid_input( array( 'files' => esc_html__( 'Please send only pictures, PDF, text, Word, Excel, sound or video.', 'pressylo' ) ) );
			}
			$size   += strlen( $bytes );
			$found[] = array(
				'name'  => $name,
				'bytes' => $bytes,
			);
		}
		if ( $size > self::MOST_BYTES ) {
			throw ActionException::invalid_input( array( 'files' => esc_html__( 'The files are too large. Together they may have 8 MB.', 'pressylo' ) ) );
		}
		return $found;
	}

	/**
	 * Whether the content fits the ending.
	 *
	 * @param string $name  Name of the file.
	 * @param string $bytes Its content.
	 */
	private static function is_what_it_says( string $name, string $bytes ): bool {
		if ( ! class_exists( finfo::class ) ) {
			return true;
		}
		$type = (string) ( new finfo( FILEINFO_MIME_TYPE ) )->buffer( $bytes );
		return 1 === preg_match( self::CONTENTS[ strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ], $type );
	}

	/**
	 * Saves a file.
	 *
	 * @param string $bytes Its content.
	 * @return string Its name in the folder.
	 * @throws ActionException When the server cannot write it.
	 */
	public function write( string $bytes ): string {
		$folder = self::get_folder();
		$name   = bin2hex( random_bytes( 16 ) ) . '.bin';
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- In the uploads folder, where WordPress writes the same way.
		if ( wp_mkdir_p( $folder ) && ! is_file( "{$folder}/index.html" ) ) {
			file_put_contents( "{$folder}/index.html", '' );
			file_put_contents( "{$folder}/.htaccess", "Require all denied\n" );
		}
		$is_written = is_dir( $folder ) && false !== file_put_contents( "{$folder}/{$name}", $this->encryptor->encrypt( $bytes, self::PURPOSE ), LOCK_EX );
		// phpcs:enable
		if ( ! $is_written ) {
			throw new ActionException( 'file_not_saved', esc_html__( 'The files could not be saved. Please send your message without them.', 'pressylo' ), 503 );
		}
		return $name;
	}

	/**
	 * Reads a file.
	 *
	 * @param string $name Its name in the folder.
	 * @return string|null Its content. Null when it is gone.
	 */
	public function open( string $name ): ?string {
		$path = self::get_folder() . '/' . basename( $name );
		return is_file( $path ) ? $this->encryptor->decrypt( (string) file_get_contents( $path ), self::PURPOSE ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
	}

	/**
	 * Encrypts a file with the present key when it still has an old one.
	 *
	 * @param string $name Its name in the folder.
	 * @throws ActionException When the server cannot write it.
	 */
	public function renew( string $name ): void {
		$path = self::get_folder() . '/' . basename( $name );
		if ( ! is_file( $path ) ) {
			return;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions -- In the uploads folder, where WordPress writes the same way. The new file takes the place of the old one in one step.
		$bytes = file_get_contents( $path );
		// A file that cannot be read now must never be replaced by an empty one.
		$is_written = is_string( $bytes ) && Encryptor::is_encrypted( $bytes ) && false !== file_put_contents( "{$path}.new", $this->encryptor->renew( $bytes, self::PURPOSE ), LOCK_EX ) && rename( "{$path}.new", $path );
		// phpcs:enable
		if ( ! $is_written ) {
			throw new ActionException( 'file_not_saved', 'A file of a news tip could not be read or written.', 503 );
		}
	}

	/**
	 * Deletes a file.
	 *
	 * @param string $name Its name in the folder.
	 */
	public function delete( string $name ): void {
		wp_delete_file( self::get_folder() . '/' . basename( $name ) );
	}

	/**
	 * Where they lie.
	 */
	private static function get_folder(): string {
		return wp_upload_dir( null, false )['basedir'] . '/' . self::FOLDER;
	}
}
