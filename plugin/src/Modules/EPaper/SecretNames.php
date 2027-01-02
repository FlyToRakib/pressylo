<?php
/**
 * Names of files that nobody can guess.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Modules\MediaLibrary\MediaUseRepository;
use Pressylo\Modules\MediaLibrary\WebsitePictures;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page of tomorrow's newspaper must not be found under "page-1.jpg".
 */
final readonly class SecretNames {

	private const MARK = '_pressylo_secret_name';

	/**
	 * What is needed.
	 *
	 * @param MediaUseRepository $uses Where files are shown.
	 */
	public function __construct( private MediaUseRepository $uses ) {
	}

	/**
	 * Gives a picture and its sizes new names. One that an article shows is
	 * public already and keeps its address.
	 *
	 * @param int $id The picture.
	 */
	public function protect( int $id ): void {
		$path  = get_attached_file( $id, true );
		$image = wp_get_attachment_metadata( $id, true );
		if ( ! $path || ! isset( $image['file'] ) || get_post_meta( $id, self::MARK, true ) || $this->uses->count_articles( $id ) > 0 ) {
			return;
		}
		$start = strtolower( wp_generate_password( 16, false ) ) . '-';
		$kept  = WebsitePictures::get_kept_files( $id );
		$files = array_filter( array( wp_basename( $path ), $image['original_image'] ?? '', ...array_column( $image['sizes'] ?? array(), 'file' ), ...array_column( $kept, 'file' ) ) );
		$done  = array();
		foreach ( array_unique( $files ) as $file ) {
			$old = path_join( dirname( $path ), $file );
			if ( ! is_file( $old ) ) {
				continue;
			}
			if ( ! copy( $old, path_join( dirname( $path ), $start . $file ) ) ) {
				array_map( wp_delete_file( ... ), array_values( $done ) );
				return;
			}
			$done[ $old ] = path_join( dirname( $path ), $start . $file );
		}
		$image['file'] = path_join( dirname( $image['file'] ), $start . wp_basename( $image['file'] ) );
		if ( isset( $image['original_image'] ) ) {
			$image['original_image'] = $start . $image['original_image'];
		}
		foreach ( $image['sizes'] ?? array() as $name => $size ) {
			$image['sizes'][ $name ]['file'] = $start . $size['file'];
		}
		update_attached_file( $id, path_join( dirname( $path ), $start . wp_basename( $path ) ) );
		wp_update_attachment_metadata( $id, $image );
		if ( $kept ) {
			WebsitePictures::rename_kept_files( $id, $start );
		}
		update_post_meta( $id, self::MARK, 1 );
		array_map( wp_delete_file( ... ), array_keys( $done ) );
	}
}
