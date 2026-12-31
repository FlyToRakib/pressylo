<?php
/**
 * Photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Data\PublicFiles;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ready pictures of articles for social networks.
 */
final class PhotocardsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'photocards';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Photocards', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Ready pictures with headline, photo and logo for Facebook, Instagram, WhatsApp and others. Made by themselves for each article.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles', 'authors', 'media_library' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'photocards_0001',
				array(
					'photocards'          => PhotocardRepository::get_table_definition(),
					'photocard_templates' => PhotocardTemplateRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		foreach ( array( 'article_published', 'article_updated' ) as $event ) {
			add_action(
				"pressylo_{$event}",
				static function ( array $payload ) use ( $container, $event ): void {
					$is_new = 'article_published' === $event;
					if ( $is_new || $container->get( PhotocardRepository::class )->find_for_article( $payload['article_id'] ) ) {
						$container->get( JobRunner::class )->add(
							DrawPhotocardsJob::KEY,
							array(
								'article_id' => $payload['article_id'],
								'is_new'     => $is_new,
							)
						);
					}
				}
			);
		}
		// "ready" is the stage after the last approval.
		add_action(
			'pressylo_article_stage_changed',
			static function ( array $payload ) use ( $container ): void {
				if ( 'ready' === $payload['to_stage'] ) {
					self::draw_early( $payload['article_id'], $container );
				}
			}
		);
		add_action( 'pressylo_article_scheduled', static fn( array $payload ) => self::draw_early( $payload['article_id'], $container ) );
		foreach ( array( 'article_unpublished', 'article_retracted' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( Photocards::class )->hide_all( $payload['article_id'] ) );
		}
		add_action(
			'deleted_post',
			static function ( int $id, WP_Post $post ) use ( $container ): void {
				if ( 'post' === $post->post_type ) {
					array_map( $container->get( Photocards::class )->remove( ... ), $container->get( PhotocardRepository::class )->find_for_article( $id ) );
				}
			},
			10,
			2
		);
		self::mark_own_photos( $container );
		add_filter( 'pressylo_social_card', static fn( ?array $card, int $id, int $card_id ): ?array => $card ?? self::find_social_card( $id, $card_id, $container ), 10, 3 );
		add_filter( 'pressylo_brand_share_image', static fn( ?array $image ): ?array => $image ?? $container->get( BrandShareImage::class )->find() );
		add_filter( 'pressylo_share_image', static fn( ?array $image, int $id ): ?array => self::find_share_image( $id, $container ) ?? $image, 10, 2 );
	}

	/**
	 * Draws the cards of an article before it is public, if the newspaper wants that.
	 *
	 * @param int       $article_id The article.
	 * @param Container $container  Services.
	 */
	private static function draw_early( int $article_id, Container $container ): void {
		if ( $container->get( PhotocardSettings::class )->read()['is_early'] ) {
			$container->get( JobRunner::class )->add(
				DrawPhotocardsJob::KEY,
				array(
					'article_id' => $article_id,
					'is_new'     => true,
				)
			);
		}
	}

	/**
	 * Own photos in articles have the watermark, if the newspaper wants that.
	 *
	 * @param Container $container Services.
	 */
	private static function mark_own_photos( Container $container ): void {
		add_action(
			'pressylo_media_updated',
			static function ( array $payload ) use ( $container ): void {
				if ( ! empty( $payload['is_replaced'] ) ) {
					array_map( static fn( int $id ): bool => delete_post_meta( max( 1, $id ), MarkedPhotos::META ), $payload['attachment_ids'] );
				}
				$has_mark = array_filter( $payload['attachment_ids'], static fn( int $id ): bool => '' !== MarkedPhotos::read( $id )['version'] );
				if ( $has_mark || $container->get( Watermark::class )->is_on_photos() ) {
					$container->get( JobRunner::class )->add( MarkPhotosJob::KEY, array( 'attachment_ids' => $payload['attachment_ids'] ) );
				}
			}
		);
		$renew_all = static function () use ( $container ): void {
			if ( $container->get( Watermark::class )->is_on_photos() || $container->get( MediaDetailsRepository::class )->find_own_or_marked( '', MarkedPhotos::META, 0 ) ) {
				$container->get( JobRunner::class )->add_once( MarkPhotosJob::KEY );
			}
		};
		add_action( 'add_option_pressylo_brand', $renew_all );
		add_action( 'update_option_pressylo_brand', $renew_all );
		// Another plugin has cut all sizes again.
		add_filter(
			'wp_generate_attachment_metadata',
			static function ( mixed $metadata, int $id ) use ( $container ): mixed {
				if ( delete_post_meta( max( 1, $id ), MarkedPhotos::META ) ) {
					$container->get( JobRunner::class )->add( MarkPhotosJob::KEY, array( 'attachment_ids' => array( $id ) ) );
				}
				return $metadata;
			},
			10,
			2
		);
		add_filter( 'wp_calculate_image_srcset', static fn( mixed $sources, array $size, string $src, array $metadata, int $id ): mixed => MarkedPhotos::choose_sources( $sources, $id, $metadata ), 10, 5 );
	}

	/**
	 * The card as picture for shared links, if the newspaper wants that.
	 *
	 * @param int       $article_id The article.
	 * @param Container $container  Services.
	 * @return array{url: string, width: int, height: int, alt: string}|null
	 */
	private static function find_share_image( int $article_id, Container $container ): ?array {
		if ( ! $container->get( PhotocardSettings::class )->read()['is_share_image'] ) {
			return null;
		}
		foreach ( $container->get( PhotocardRepository::class )->find_for_article( $article_id ) as $card ) {
			if ( CardSize::Wide->value === $card['size'] && CardStatus::Ready->value === $card['status'] ) {
				return array(
					'url'    => $container->get( PublicFiles::class )->get_picture_url( $card['file_name'] ),
					'width'  => CardSize::Wide->get_width(),
					'height' => CardSize::Wide->get_height(),
					'alt'    => get_the_title( $article_id ),
				);
			}
		}
		return null;
	}

	/**
	 * The card for a post in a social network.
	 *
	 * @param int       $article_id   The article.
	 * @param int       $photocard_id Chosen card, or 0 for the first one.
	 * @param Container $container    Services.
	 * @return array{status: string, url: string, path: string}|null Null when there will be none.
	 */
	private static function find_social_card( int $article_id, int $photocard_id, Container $container ): ?array {
		$files = $container->get( PublicFiles::class );
		$found = null;
		foreach ( $container->get( PhotocardRepository::class )->find_for_article( $article_id ) as $card ) {
			// Stories are too high for a post.
			if ( $photocard_id ? $photocard_id !== $card['id'] : CardSize::Story->value === $card['size'] ) {
				continue;
			}
			if ( '' !== $card['file_name'] ) {
				return array(
					'status' => 'ready',
					'url'    => $files->get_picture_url( $card['file_name'] ),
					'path'   => $files->get_picture_path( $card['file_name'] ),
				);
			}
			$found = CardStatus::Waiting->value === $card['status'] ? 'waiting' : $found;
		}
		// The first card of a new article is not in the list before its job has begun.
		$is_coming = 'waiting' === $found || $container->get( DrawPhotocardsJob::class )->will_draw( $article_id );
		return $is_coming ? array(
			'status' => 'waiting',
			'url'    => '',
			'path'   => '',
		) : null;
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'create_photocards', __( 'Make photocards', 'pressylo' ), 'photocards' ),
			new Permission( 'manage_photocard_templates', __( 'Change templates of photocards', 'pressylo' ), 'photocards' )
		);
		$registries->record_types->add(
			new RecordType(
				'photocard',
				__( 'Photocards', 'pressylo' ),
				'photocards',
				'create_photocards',
				null,
				static function ( Actor $actor, int $id ) use ( $container ): bool {
					try {
						$container->get( Photocards::class )->find( $id, $actor );
						return true;
					} catch ( ActionException ) {
						return false;
					}
				}
			)
		);
		$registries->settings_sections->add( PhotocardSettings::describe_section() );
		$registries->background_jobs->add( $container->get( DrawPhotocardsJob::class ), $container->get( MarkPhotosJob::class ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'photocards.old_cards',
				__( 'Photocards', 'pressylo' ),
				'photocards',
				90,
				static fn( string $moment ): int => $container->get( PhotocardRepository::class )->count_older( $moment ),
				static function ( string $moment, int $most ) use ( $container ): int {
					$cards = $container->get( PhotocardRepository::class )->find_older( $moment, $most );
					array_map( $container->get( Photocards::class )->remove( ... ), $cards );
					return count( $cards );
				}
			)
		);
		$registries->recurring_tasks->add( new RecurringTask( 'photocards.brand_share_image', __( 'Picture for shared links', 'pressylo' ), 'photocards', 'minute', static fn() => $container->get( BrandShareImage::class )->renew() ) );
		$registries->health_checks->add( new HealthCheck( 'photocards.library', __( 'Library for pictures', 'pressylo' ), 'photocards', static fn(): array => CardPainter::can_draw() ? array() : array( CardException::describe( 'no_library' ) ) ) );
		$registries->public_events->add(
			new PublicEvent( 'photocard_created', __( 'A photocard was made', 'pressylo' ), 'photocards', has_article: true )
		);
		$registries->actions->add_classes(
			$container,
			ListPhotocards::class,
			GetPhotocard::class,
			PreviewPhotocard::class,
			CreatePhotocard::class,
			UpdatePhotocard::class,
			DeletePhotocard::class,
			CreateTopStoriesCards::class,
			ListPhotocardTemplates::class,
			CreatePhotocardTemplate::class,
			UpdatePhotocardTemplate::class
		);
	}
}
