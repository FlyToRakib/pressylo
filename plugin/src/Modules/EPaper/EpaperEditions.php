<?php
/**
 * What people do with editions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds, checks, saves and describes editions.
 */
final class EpaperEditions {

	/**
	 * What is needed.
	 *
	 * @param EpaperEditionRepository $editions     The editions.
	 * @param EpaperPageRepository    $pages        Their pages.
	 * @param PublicEpaper            $public_epaper Addresses and titles.
	 * @param PdfPages                $pdf          Files that were made from a PDF.
	 * @param JobRunner               $jobs         Reads a PDF.
	 * @param SecretNames             $names        Hides where a page lies.
	 */
	public function __construct(
		private readonly EpaperEditionRepository $editions,
		private readonly EpaperPageRepository $pages,
		private readonly PublicEpaper $public_epaper,
		private readonly PdfPages $pdf,
		private readonly JobRunner $jobs,
		private readonly SecretNames $names,
	) {
	}

	/**
	 * An edition.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->editions->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'edition_on'   => InputFields::day(),
			'edition_name' => array_diff_key( InputFields::text( 80 ), array( 'default' => true ) ),
			'file_id'      => array_diff_key( InputFields::id( 0 ), array( 'default' => true ) ),
			'pages'        => array(
				'type'     => 'array',
				'maxItems' => EpaperPageRepository::MOST,
				'items'    => InputFields::describe(
					array(
						// A page that is there already. 0 for a new one.
						'page_id'  => InputFields::id( 0 ),
						'image_id' => InputFields::id( 0 ),
						'title'    => InputFields::text( 120 ),
					),
					array()
				),
			),
		);
	}

	/**
	 * Checks what a person filled in. What was not sent is left out.
	 *
	 * @param array<string, mixed>      $input Fields of get_input_fields().
	 * @param array<string, mixed>|null $row   The edition, null for a new one.
	 * @return array<string, mixed> Values for the table.
	 * @throws ActionException When something is wrong.
	 */
	public function read( array $input, ?array $row = null ): array {
		$values = array_intersect_key( $input, array_flip( array( 'edition_on', 'edition_name', 'file_id' ) ) );
		if ( isset( $values['edition_name'] ) ) {
			$values['edition_name'] = sanitize_text_field( $values['edition_name'] );
		}
		if ( ! empty( $values['file_id'] ) && 'application/pdf' !== get_post_mime_type( $values['file_id'] ) ) {
			throw ActionException::invalid_input( array( 'file_id' => esc_html__( 'Please choose a PDF.', 'pressylo' ) ) );
		}
		$place = $values + ( $row ?? array() ) + array( 'edition_name' => '' );
		$slug  = PublicEpaper::write_path( $place );
		$id    = $row['id'] ?? 0;
		foreach ( $this->editions->find_by_day( $place['edition_on'] ) as $other ) {
			if ( $id !== $other['id'] && PublicEpaper::write_path( $other ) === $slug ) {
				throw ActionException::invalid_input( array( 'edition_name' => esc_html__( 'There is an edition for this day already. Give this one another name, for example "City".', 'pressylo' ) ) );
			}
		}
		return $values;
	}

	/**
	 * Saves the pages of an edition.
	 *
	 * @param int                        $id     The edition.
	 * @param list<array<string, mixed>> $wanted "page_id" or "image_id", and "title".
	 * @throws ActionException When a picture does not exist.
	 */
	public function save_pages( int $id, array $wanted ): void {
		$old   = array_column( $this->pages->find_for( $id ), null, 'id' );
		$pages = array();
		$kept  = array();
		foreach ( $wanted as $number => $page ) {
			$found = $old[ $page['page_id'] ?? 0 ] ?? null;
			$image = $found ? null : wp_get_attachment_metadata( $page['image_id'] ?? 0 );
			if ( ! $found && ( ! is_array( $image ) || ! wp_attachment_is_image( $page['image_id'] ) ) ) {
				throw ActionException::invalid_input( array( "pages.{$number}" => esc_html__( 'This picture does not exist.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only a number.
			}
			if ( ! $found ) {
				$this->names->protect( $page['image_id'] );
			} else {
				$kept[ $found['id'] ] = true;
			}
			$pages[] = array( 'title' => sanitize_text_field( $page['title'] ?? '' ) ) + ( $found ?? array(
				'image_id'  => $page['image_id'],
				'file_name' => '',
				'width'     => (int) ( $image['width'] ?? 0 ),
				'height'    => (int) ( $image['height'] ?? 0 ),
			) );
		}
		$this->pages->replace( $id, $pages );
		array_map( $this->pdf->remove( ... ), array_diff_key( $old, $kept ) );
	}

	/**
	 * Makes pages from a PDF that was just chosen.
	 *
	 * @param int $id      The edition.
	 * @param int $file_id The PDF. 0 for none.
	 * @param int $user_id Who wants it.
	 * @return string State of the PDF.
	 */
	public function read_pdf( int $id, int $file_id, int $user_id ): string {
		if ( ! $file_id ) {
			return 'none';
		}
		$this->jobs->add(
			ReadPdfJob::KEY,
			array(
				'edition_id' => $id,
				'file_id'    => $file_id,
			),
			$user_id
		);
		return 'waiting';
	}

	/**
	 * Puts an edition on the website, or takes it away.
	 *
	 * @param array<string, mixed> $row     The edition.
	 * @param int                  $version What the person has seen.
	 * @param string               $status  The new state.
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 */
	public function change_status( array $row, int $version, string $status, ActionContext $context ): array {
		$changes = array( 'status' => $status );
		if ( EpaperEditionRepository::PUBLISHED === $status && ! $row['published_at'] ) {
			$changes['published_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		$this->editions->update( $row['id'], $changes, $version );
		$context->record_change( RecordChange::create( 'epaper_edition', $row['id'], $this->public_epaper->write_title( $row ), array( 'status' => $row['status'] ), array( 'status' => $status ) ) );
		$this->protect_files( $this->list_files( $row ) );
		$this->report( $row, EpaperEditionRepository::PUBLISHED === $status ? 'epaper_published' : 'epaper_unpublished', $context );
		return $this->describe( $this->find( $row['id'] ) );
	}

	/**
	 * Tells caches that readers see something else now.
	 *
	 * @param array<string, mixed> $row     The edition.
	 * @param string               $event   Name of the event.
	 * @param ActionContext        $context Who did it.
	 */
	public function report( array $row, string $event, ActionContext $context ): void {
		$context->raise_event(
			$event,
			array(
				'edition_id' => $row['id'],
				'url'        => $this->public_epaper->get_url( $row ),
			)
		);
	}

	/**
	 * Deletes an edition with the pictures that were made for it. Files of the
	 * media library stay.
	 *
	 * @param array<string, mixed> $row The edition.
	 */
	public function delete( array $row ): void {
		$files = $this->list_files( $row );
		$this->save_pages( $row['id'], array() );
		$this->editions->delete( $row['id'] );
		$this->protect_files( $files );
	}

	/**
	 * Files of the media library that belong to an edition.
	 *
	 * @param array<string, mixed> $row The edition.
	 * @return list<int>
	 */
	public function list_files( array $row ): array {
		return array_values( array_unique( array_filter( array( $row['file_id'], ...array_column( $this->pages->find_for( $row['id'] ), 'image_id' ) ) ) ) );
	}

	/**
	 * Strangers can list the media library through WordPress. What no public
	 * edition shows is not in their list, so nobody reads tomorrow's newspaper today.
	 *
	 * @param list<int> $ids Files.
	 */
	public function protect_files( array $ids ): void {
		foreach ( $ids as $id ) {
			$status = $this->editions->is_file_public( $id ) ? 'inherit' : 'private';
			if ( 'attachment' === get_post_type( $id ) && get_post_field( 'post_status', $id ) !== $status ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => $status,
					)
				);
			}
		}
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
			'id'           => $number,
			'version'      => $number,
			'edition_on'   => $text,
			'edition_name' => $text,
			'title'        => $text,
			'url'          => $text,
			'status'       => InputFields::choice( array( EpaperEditionRepository::DRAFT, EpaperEditionRepository::PUBLISHED ) ),
			'file_id'      => $number,
			'file_name'    => $text,
			'pdf_state'    => InputFields::choice( array( 'none', 'waiting', 'finished', 'failed' ) ),
			'problem'      => $text,
			'cover_url'    => $text,
			'page_count'   => $number,
			'pages'        => InputFields::describe_list(
				array(
					'page_id'     => $number,
					'image_id'    => $number,
					'title'       => $text,
					'preview_url' => $text,
				)
			),
		);
	}

	/**
	 * An edition with its pages.
	 *
	 * @param array<string, mixed> $row The edition.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$pages = $this->pages->find_for( $row['id'] );
		return array(
			'pages' => array_map(
				fn( array $page ): array => array(
					'page_id'     => $page['id'],
					'image_id'    => $page['image_id'],
					'title'       => $page['title'],
					'preview_url' => $this->public_epaper->describe_page( $page )['small_url'],
				),
				$pages
			),
		) + $this->describe_for_list( $row, $pages[0] ?? null, count( $pages ) );
	}

	/**
	 * An edition without its pages.
	 *
	 * @param array<string, mixed>      $row   The edition.
	 * @param array<string, mixed>|null $first Its first page.
	 * @param int                       $count How many pages it has.
	 * @return array<string, mixed>
	 */
	public function describe_for_list( array $row, ?array $first, int $count ): array {
		return array(
			'id'           => $row['id'],
			'version'      => $row['lock_version'],
			'edition_on'   => $row['edition_on'],
			'edition_name' => $row['edition_name'],
			'title'        => $this->public_epaper->write_title( $row ),
			'url'          => $this->public_epaper->get_url( $row ),
			'status'       => $row['status'],
			'file_id'      => $row['file_id'],
			'file_name'    => $row['file_id'] ? wp_basename( (string) get_attached_file( $row['file_id'] ) ) : '',
			'pdf_state'    => $row['pdf_state'],
			'problem'      => $row['problem'],
			'cover_url'    => $first ? $this->public_epaper->describe_page( $first )['small_url'] : '',
			'page_count'   => $count,
		);
	}
}
