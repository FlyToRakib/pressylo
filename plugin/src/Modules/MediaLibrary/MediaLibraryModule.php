<?php
/**
 * Pictures, videos and documents.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Newsroom\ListSearch;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Always on.
 */
final class MediaLibraryModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'media_library';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Media', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'media_library_0001',
				array(
					'media_details' => MediaDetailsRepository::get_table_definition(),
					'media_uses'    => MediaUseRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Listens to the media library of WordPress, wherever a file comes from.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'init', self::register_collections( ... ) );
		WebsitePictures::register( $container->get( Brand::class ) );
		add_filter( 'wp_handle_upload', static fn( array $file ): array => self::remove_place( $container, $file ) );
		foreach ( array( 'add_attachment', 'attachment_updated' ) as $hook ) {
			add_action( $hook, static fn( int $id ) => $container->get( MediaItems::class )->add_details( $id ) );
		}
		add_filter(
			'wp_generate_attachment_metadata',
			static function ( mixed $metadata, int $id ) use ( $container ): mixed {
				$container->get( MediaItems::class )->read_credit( $id, is_array( $metadata ) ? $metadata : array() );
				return $metadata;
			},
			10,
			2
		);
		add_action(
			'delete_attachment',
			static function ( int $id ) use ( $container ): void {
				$container->get( MediaDetailsRepository::class )->forget( $id );
				$container->get( MediaUseRepository::class )->forget( $id );
			}
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'upload_media', __( 'Upload media', 'pressylo' ), 'media_library', true ),
			new Permission( 'manage_media', __( "Change everybody's media", 'pressylo' ), 'media_library', true ),
		);
		$registries->record_types->add( new RecordType( 'attachment', __( 'Media', 'pressylo' ), 'media_library', 'access_newsroom', static fn( int $id ): ?array => 'attachment' === get_post_type( $id ) ? array() : null, static fn( Actor $actor ): bool => $container->get( Policy::class )->is_colleague( $actor ) ) );
		$registries->background_jobs->add( $container->get( AddMediaDetailsJob::class ), $container->get( ReplaceMediaJob::class ) );
		$registries->notification_types->add( $container->get( LicenceEndsSoon::class ) );
		$registries->recurring_tasks->add(
			new RecurringTask( 'media_library.find_old_files', __( 'Prepare older files', 'pressylo' ), 'media_library', 'day', static fn() => self::find_old_files( $container ) ),
			new RecurringTask( 'media_library.report_licences', __( 'Report licences that end', 'pressylo' ), 'media_library', 'day', static fn() => self::report_licences( $container ) ),
		);
		$registries->search_providers->add(
			new ListSearch(
				$container,
				'media',
				__( 'Media', 'pressylo' ),
				'upload_media',
				'media_library.list_media',
				static fn( array $record ): array => array(
					'record_id' => $record['id'],
					'title'     => '' === $record['title'] ? $record['file_name'] : $record['title'],
					'subtitle'  => $record['credit'],
					'route'     => "/media?item={$record['id']}",
				)
			)
		);
		$registries->actions->add_classes(
			$container,
			ListMedia::class,
			ListMediaCollections::class,
			GetMediaUses::class,
			UpdateMedia::class,
			CropMedia::class,
			ReplaceMedia::class,
			DeleteMedia::class
		);
	}

	/**
	 * Files from before Pressylo, or from an import that told nobody.
	 *
	 * @param Container $container Services.
	 */
	private static function find_old_files( Container $container ): void {
		if ( $container->get( MediaDetailsRepository::class )->find_without_details( 0, 1 ) ) {
			$container->get( JobRunner::class )->add_once( AddMediaDetailsJob::KEY );
		}
	}

	/**
	 * Tells the picture desk which licences end in two weeks.
	 *
	 * @param Container $container Services.
	 */
	private static function report_licences( Container $container ): void {
		$day = wp_date( 'Y-m-d', time() + 14 * DAY_IN_SECONDS );
		foreach ( $container->get( MediaDetailsRepository::class )->find_ending_on( (string) $day, 100 ) as $id ) {
			Events::send(
				LicenceEndsSoon::EVENT,
				array(
					'attachment_id' => $id,
					'title'         => get_the_title( $id ),
					'ends_on'       => $day,
				),
				Actor::for_system()
			);
		}
	}

	/**
	 * Collections are only for the Newsroom. Readers never see them.
	 */
	private static function register_collections(): void {
		register_taxonomy(
			MediaItems::COLLECTION,
			'attachment',
			array(
				'label'                 => __( 'Collections', 'pressylo' ),
				'public'                => false,
				'rewrite'               => false,
				'show_in_rest'          => false,
				'update_count_callback' => '_update_generic_term_count',
			)
		);
	}

	/**
	 * Removes the place from a new file, or refuses the file.
	 *
	 * @param Container             $container Services.
	 * @param array<string, string> $file      "file", "url" and "type", or "error".
	 * @return array<string, string>
	 */
	private static function remove_place( Container $container, array $file ): array {
		if ( ! isset( $file['file'], $file['type'] ) || $container->get( LocationRemover::class )->clean( $file['file'], $file['type'] ) ) {
			return $file;
		}
		wp_delete_file( $file['file'] );
		return array( 'error' => __( 'The place could not be removed from this file. Please save it again as JPEG or MP4 and send it once more.', 'pressylo' ) );
	}
}
