<?php
/**
 * Makes images light.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * New images by itself, older ones when a person wants it. Without it,
 * WordPress works as always, and images that have light files keep them.
 */
final class ImageOptimizationModule extends Module {

	public const KEY = 'image_optimization';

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
		return __( 'Image optimization', 'pressylo' );
	}

	/**
	 * What it does.
	 */
	public function get_description(): string {
		return __( 'Makes images smaller and turns them into WebP by itself, so pages open faster.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'media_library' );
	}

	/**
	 * Connects it with WordPress. The services are made only when an image comes.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$get = static fn(): ImageConverter => $container->get( ImageConverter::class );
		foreach ( array( 'intermediate_image_sizes_advanced', 'wp_get_missing_image_subsizes' ) as $hook ) {
			add_filter(
				$hook,
				static function ( mixed $sizes, mixed $metadata, int $id ) use ( $get ): mixed {
					$get()->note_image( $id );
					return $sizes;
				},
				10,
				3
			);
		}
		add_filter(
			'image_resize_dimensions',
			static function ( mixed $result, int $from_width, int $from_height, mixed $width, mixed $height, mixed $crop ) use ( $get ): mixed {
				$get()->note_size( (int) $width, (int) $height, (bool) $crop );
				return $result;
			},
			10,
			6
		);
		add_filter( 'image_editor_output_format', static fn( mixed $formats, mixed $file ): mixed => $get()->choose_format( $formats, $file ), 10, 2 );
		add_filter( 'wp_editor_set_quality', static fn( mixed $quality, string $type ): mixed => $get()->choose_quality( $quality, $type ), 10, 2 );
		add_filter( 'wp_unique_filename', static fn( string $name, string $ending, string $folder ): string => $get()->choose_name( $name, $ending, $folder ), 10, 3 );
		// The editor of WordPress can cut sizes in the browser, but not in these formats.
		add_filter( 'wp_client_side_media_processing_enabled', static fn( bool $is_enabled ): bool => $is_enabled && ! $container->get( ImageSettings::class )->is_on_upload() );
		add_filter( 'pressylo_newsroom_start', static fn( array $values ): array => $values + array( 'shrinks_photos' => $container->get( ImageSettings::class )->is_shrunk_before() ) );
		add_filter( 'pressylo_makes_pictures_smaller', static fn( bool $is_done ): bool => $is_done || ( ImageConverter::can_write() && $container->get( ImageSettings::class )->is_on_upload() ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->settings_sections->add( ImageSettings::describe_section() );
		$registries->background_jobs->add( $container->get( OptimizeImagesJob::class ) );
		$registries->actions->add_classes( $container, GetImageWork::class, StartImageWork::class, PauseImageWork::class );
	}
}
