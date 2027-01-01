<?php
/**
 * Writes the address of a new file into articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It runs twice. After a day it also finds texts that somebody had open while
 * the file was replaced, and deletes the old files.
 */
final class ReplaceMediaJob extends BackgroundJob {

	public const KEY = 'media_library.replace_media';

	private const PORTION = 20;

	/**
	 * What is needed.
	 *
	 * @param MediaUseRepository $uses Which article shows which file.
	 * @param JobRunner          $jobs Runs it once more.
	 */
	public function __construct(
		private readonly MediaUseRepository $uses,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Show a new file in all articles', 'pressylo' );
	}

	/**
	 * Goes through the pages and articles with this file.
	 *
	 * @param array<string, mixed> $arguments "attachment_id", "paths" and "is_last_turn".
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$addresses = self::get_addresses( $arguments['paths'] );
		if ( ! $progress->get_position() ) {
			foreach ( $this->uses->find_elsewhere( 0, array_map( strval( ... ), array_keys( $arguments['paths'] ) ) ) as $id ) {
				self::change_text( $id, $addresses );
			}
		}
		while ( ! $progress->must_pause() ) {
			$ids = $this->uses->get_articles( $arguments['attachment_id'], self::PORTION, (int) ( $progress->get_position()['before_id'] ?? 0 ) );
			if ( ! $ids ) {
				$this->end( $arguments );
				$progress->finish();
				return;
			}
			_prime_post_caches( $ids, false, false );
			$progress->save_portion(
				static function () use ( $ids, $addresses ): array {
					foreach ( $ids as $id ) {
						self::change_text( $id, $addresses );
					}
					return array( array( 'before_id' => min( $ids ) ), count( $ids ) );
				}
			);
		}
	}

	/**
	 * Plans the second turn, or deletes the old files.
	 *
	 * @param array<string, mixed> $arguments As above.
	 */
	private function end( array $arguments ): void {
		if ( empty( $arguments['is_last_turn'] ) ) {
			$this->jobs->add( self::KEY, array( 'is_last_turn' => true ) + $arguments, 0, JobRunner::PRIORITY_NORMAL, time() + DAY_IN_SECONDS );
			return;
		}
		$folder = wp_upload_dir( null, false )['basedir'];
		foreach ( array_keys( $arguments['paths'] ) as $path ) {
			wp_delete_file_from_directory( "{$folder}/{$path}", $folder );
		}
	}

	/**
	 * Whole addresses.
	 *
	 * @param array<string, string> $paths New path by old one.
	 * @return array<string, string>
	 */
	private static function get_addresses( array $paths ): array {
		$folder    = wp_upload_dir( null, false )['baseurl'];
		$addresses = array();
		foreach ( $paths as $old => $new ) {
			$addresses[ "{$folder}/{$old}" ] = "{$folder}/{$new}";
		}
		return $addresses;
	}

	/**
	 * Changes one article.
	 *
	 * @param int                   $id        The article.
	 * @param array<string, string> $addresses New address by old one.
	 */
	private static function change_text( int $id, array $addresses ): void {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$content = strtr( $post->post_content, $addresses );
		if ( $content === $post->post_content ) {
			return;
		}
		// The text was checked when it was written. Nobody is signed in here, so
		// WordPress would remove what only some people may write.
		$is_filtered = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters();
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => $content,
				)
			)
		);
		if ( $is_filtered ) {
			kses_init_filters();
		}
	}
}
