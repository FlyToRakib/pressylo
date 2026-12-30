<?php
/**
 * Reads and saves files of the media library.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A file is an attachment of WordPress with our details.
 */
final class MediaItems {

	/**
	 * Private folders of the library.
	 */
	public const COLLECTION = 'pressylo_collection';

	/**
	 * What is needed.
	 *
	 * @param MediaDetailsRepository $details Our details.
	 */
	public function __construct( private readonly MediaDetailsRepository $details ) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'               => $number,
			'media_type'       => $text,
			'mime_type'        => $text,
			'file_name'        => $text,
			'byte_size'        => $number,
			'width'            => $number,
			'height'           => $number,
			'url'              => $text,
			'preview_url'      => $text,
			'title'            => $text,
			'alt_text'         => $text,
			'caption'          => $text,
			'credit'           => $text,
			'source_name'      => $text,
			'licence'          => $text,
			'licence_ends_on'  => array( 'type' => array( 'string', 'null' ) ),
			'focal_x'          => $number,
			'focal_y'          => $number,
			'collections'      => InputFields::describe_list(
				array(
					'id'   => $number,
					'name' => $text,
				)
			),
			'uploaded_by'      => $number,
			'uploaded_by_name' => $text,
			'uploaded_at'      => $text,
		);
	}

	/**
	 * One page of the library.
	 *
	 * @param AccessScope $scope What the person may see.
	 * @param ListQuery   $query Filters and order.
	 */
	public function list( AccessScope $scope, ListQuery $query ): ListPage {
		return $this->details->list( $scope, $query );
	}

	/**
	 * Some files that the person may change.
	 *
	 * @param list<int>   $ids   Files.
	 * @param AccessScope $scope Which ones.
	 * @return array<int, array<string, mixed>> Details by file.
	 * @throws ActionException When one is missing.
	 */
	public function find( array $ids, AccessScope $scope ): array {
		$found = $this->details->find_by_attachments( $ids, $scope );
		_prime_post_caches( array_keys( $found ), true, true );
		foreach ( $ids as $id ) {
			if ( ! isset( $found[ $id ] ) || ! get_post( $id ) ) {
				throw ActionException::not_found();
			}
		}
		return $found;
	}

	/**
	 * What the app gets.
	 *
	 * @param list<array<string, mixed>> $rows Details.
	 * @return list<array<string, mixed>>
	 */
	public function describe_all( array $rows ): array {
		$ids = array_column( $rows, 'attachment_id' );
		_prime_post_caches( $ids, true, true );
		cache_users( array_values( array_unique( array_column( $rows, 'uploaded_by' ) ) ) );
		$items = array();
		foreach ( $rows as $row ) {
			$post = get_post( $row['attachment_id'] );
			if ( $post instanceof WP_Post ) {
				$items[] = $this->describe( $row, $post );
			}
		}
		return $items;
	}

	/**
	 * Changes a file.
	 *
	 * @param array<string, mixed> $before  Details from find().
	 * @param array<string, mixed> $changes Fields that were sent.
	 * @throws ActionException When WordPress refuses it.
	 */
	public function save( array $before, array $changes ): RecordChange {
		$id   = $before['attachment_id'];
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post ) {
			throw ActionException::not_found();
		}
		$old   = $this->describe_for_log( $before, $post );
		$words = array_filter(
			array(
				'post_title'   => isset( $changes['title'] ) ? sanitize_text_field( $changes['title'] ) : null,
				'post_excerpt' => isset( $changes['caption'] ) ? wp_kses( $changes['caption'], 'user_description' ) : null,
			),
			static fn( ?string $value ): bool => null !== $value
		);
		if ( $words ) {
			$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $words ), true );
			if ( is_wp_error( $result ) ) {
				throw new ActionException( 'not_saved', esc_html( $result->get_error_message() ), 409 );
			}
		}
		if ( isset( $changes['alt_text'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $changes['alt_text'] ) ) );
		}
		if ( isset( $changes['collections'] ) ) {
			wp_set_object_terms( $id, array_values( array_filter( array_map( sanitize_text_field( ... ), $changes['collections'] ) ) ), self::COLLECTION );
		}
		$details = array_map( static fn( mixed $value ): mixed => is_string( $value ) ? sanitize_text_field( $value ) : $value, array_intersect_key( $changes, array_flip( array( 'credit', 'source_name', 'licence', 'licence_ends_on', 'focal_x', 'focal_y' ) ) ) );
		if ( $details ) {
			$this->details->save( $id, $details );
		}
		$post = get_post( $id );
		$row  = $details + $before;
		if ( $post instanceof WP_Post ) {
			$this->update_search_text( $post, $row );
			return RecordChange::create( 'attachment', $id, $post->post_title, $old, $this->describe_for_log( $row, $post ) );
		}
		throw ActionException::not_found();
	}

	/**
	 * Keeps our details of a file that is new or was changed in WordPress.
	 *
	 * @param int $id The file.
	 */
	public function add_details( int $id ): void {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'attachment' !== $post->post_type ) {
			return;
		}
		$this->details->save(
			$id,
			array(
				'media_type'  => self::get_media_type( $post->post_mime_type ),
				'uploaded_by' => (int) $post->post_author,
			)
		);
		$this->update_search_text( $post, $this->details->find_by_attachments( array( $id ), AccessScope::everything() )[ $id ] ?? array() );
	}

	/**
	 * Cameras and agencies write the credit into the photo.
	 *
	 * @param int                  $id       The file.
	 * @param array<string, mixed> $metadata From WordPress.
	 */
	public function read_credit( int $id, array $metadata ): void {
		$found  = $metadata['image_meta'] ?? array();
		$credit = is_array( $found ) ? sanitize_text_field( (string) ( ( $found['credit'] ?? '' ) ?: ( $found['copyright'] ?? '' ) ) ) : ''; // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Short and clear.
		$row    = $this->details->find_by_attachments( array( $id ), AccessScope::everything() )[ $id ] ?? null;
		if ( '' !== $credit && $row && '' === $row['credit'] ) {
			$this->details->save( $id, array( 'credit' => mb_substr( $credit, 0, 200 ) ) );
			$this->add_details( $id );
		}
	}

	/**
	 * All words by which a file is found.
	 *
	 * @param WP_Post              $post The file.
	 * @param array<string, mixed> $row  Its details.
	 */
	private function update_search_text( WP_Post $post, array $row ): void {
		$words = array( $post->post_title, wp_strip_all_tags( $post->post_excerpt ), $row['credit'] ?? '', $row['source_name'] ?? '', wp_basename( (string) get_attached_file( $post->ID ) ) );
		$this->details->save( $post->ID, array( 'search_text' => mb_substr( implode( ' ', array_filter( $words ) ), 0, 5000 ) ) );
	}

	/**
	 * Kind of a file.
	 *
	 * @param string $mime_type E.g. "image/jpeg".
	 */
	private static function get_media_type( string $mime_type ): string {
		$type = strstr( $mime_type, '/', true );
		return in_array( $type, array( 'image', 'video', 'audio' ), true ) ? $type : 'document';
	}

	/**
	 * One file.
	 *
	 * @param array<string, mixed> $row  Its details.
	 * @param WP_Post              $post It.
	 * @return array<string, mixed>
	 */
	private function describe( array $row, WP_Post $post ): array {
		$metadata    = wp_get_attachment_metadata( $post->ID );
		$metadata    = is_array( $metadata ) ? $metadata : array();
		$collections = get_the_terms( $post->ID, self::COLLECTION );
		$collections = is_array( $collections ) ? $collections : array();
		$person      = get_userdata( $row['uploaded_by'] );
		return array(
			'id'               => $post->ID,
			'media_type'       => $row['media_type'],
			'mime_type'        => $post->post_mime_type,
			'file_name'        => wp_basename( (string) get_attached_file( $post->ID ) ),
			'byte_size'        => (int) ( $metadata['filesize'] ?? 0 ),
			'width'            => (int) ( $metadata['width'] ?? 0 ),
			'height'           => (int) ( $metadata['height'] ?? 0 ),
			'url'              => (string) wp_get_attachment_url( $post->ID ),
			'preview_url'      => (string) wp_get_attachment_image_url( $post->ID, 'medium' ),
			'title'            => $post->post_title,
			'alt_text'         => (string) get_post_meta( $post->ID, '_wp_attachment_image_alt', true ),
			'caption'          => $post->post_excerpt,
			'credit'           => $row['credit'],
			'source_name'      => $row['source_name'],
			'licence'          => $row['licence'],
			'licence_ends_on'  => $row['licence_ends_on'],
			'focal_x'          => $row['focal_x'],
			'focal_y'          => $row['focal_y'],
			'collections'      => array_map(
				static fn( WP_Term $term ): array => array(
					'id'   => $term->term_id,
					'name' => htmlspecialchars_decode( $term->name, ENT_QUOTES ),
				),
				$collections
			),
			'uploaded_by'      => $row['uploaded_by'],
			'uploaded_by_name' => $person ? $person->display_name : '',
			'uploaded_at'      => $post->post_date_gmt,
		);
	}

	/**
	 * What the audit log keeps.
	 *
	 * @param array<string, mixed> $row  Details.
	 * @param WP_Post              $post The file.
	 * @return array<string, mixed>
	 */
	private function describe_for_log( array $row, WP_Post $post ): array {
		$item = $this->describe( $row, $post );
		return array( 'collections' => implode( ', ', array_column( $item['collections'], 'name' ) ) ) + array_intersect_key( $item, array_flip( array( 'title', 'alt_text', 'caption', 'credit', 'source_name', 'licence', 'licence_ends_on', 'focal_x', 'focal_y' ) ) );
	}
}
