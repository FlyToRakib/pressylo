<?php
/**
 * Rules of news tips.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Privacy\PersonalData;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that a reader wrote is encrypted. Who it was is never stored.
 */
final class NewsTips {

	public const PURPOSE = 'news_tip';

	/**
	 * What is needed.
	 *
	 * @param NewsTipRepository $tips      All tips.
	 * @param TipFiles          $files     Their files.
	 * @param Encryptor         $encryptor Protects them.
	 * @param Database          $database  Waits until everything is saved.
	 */
	public function __construct(
		private readonly NewsTipRepository $tips,
		private readonly TipFiles $files,
		private readonly Encryptor $encryptor,
		private readonly Database $database,
	) {
	}

	/**
	 * A tip.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->tips->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Saves what a reader wrote.
	 *
	 * @param string                                   $subject What it is about.
	 * @param string                                   $body    The tip.
	 * @param string                                   $contact How we can reach the person, or empty.
	 * @param list<array{name: string, bytes: string}> $files   Files.
	 * @return int Its id.
	 */
	public function add( string $subject, string $body, string $contact, array $files ): int {
		$saved = array();
		foreach ( $files as $file ) {
			$name    = $this->files->write( $file['bytes'] );
			$saved[] = array(
				'name' => $file['name'],
				'size' => strlen( $file['bytes'] ),
				'file' => $name,
			);
			$this->database->after_rollback( fn() => $this->files->delete( $name ) );
		}
		return $this->tips->insert(
			array(
				'subject_encrypted' => $this->encryptor->encrypt( $subject, self::PURPOSE ),
				'body_encrypted'    => $this->encryptor->encrypt( $body, self::PURPOSE ),
				'contact_encrypted' => $this->encryptor->encrypt( $contact, self::PURPOSE ),
				'files_encrypted'   => $this->encryptor->encrypt( (string) wp_json_encode( $saved ), self::PURPOSE ),
				'file_count'        => count( $saved ),
				'status'            => 'new',
			),
			0
		);
	}

	/**
	 * Files of a tip.
	 *
	 * @param array<string, mixed> $row The tip.
	 * @return list<array{name: string, size: int, file: string}>
	 */
	public function read_files( array $row ): array {
		$files = json_decode( $this->encryptor->decrypt( $row['files_encrypted'], self::PURPOSE ), true );
		return is_array( $files ) ? array_values( $files ) : array();
	}

	/**
	 * Encrypts the files of a tip with the present key.
	 *
	 * @param array<string, mixed> $row The tip.
	 */
	public function renew_files( array $row ): void {
		foreach ( $this->read_files( $row ) as $file ) {
			$this->files->renew( $file['file'] );
		}
	}

	/**
	 * Changes who looks after it, or what became of it.
	 *
	 * @param array<string, mixed> $row     The tip.
	 * @param int                  $version What the person has seen.
	 * @param array<string, mixed> $changes New values.
	 * @return array<string, mixed>
	 */
	public function update( array $row, int $version, array $changes ): array {
		$this->tips->update( $row['id'], $changes, $version );
		return $this->find( $row['id'] );
	}

	/**
	 * Deletes a tip with its files.
	 *
	 * @param array<string, mixed> $row The tip.
	 */
	public function delete( array $row ): void {
		$files = array_column( $this->read_files( $row ), 'file' );
		$this->tips->delete( $row['id'] );
		$this->database->after_commit(
			function () use ( $files ): void {
				array_walk( $files, $this->files->delete( ... ) );
			}
		);
	}

	/**
	 * Tips with an email address in their contact data. They are encrypted, so each one is read.
	 *
	 * @param string $email The address.
	 * @return list<array{id: int, data: array<string, string>}>
	 */
	public function find_personal_data( string $email ): array {
		$found = array();
		$last  = 0;
		do {
			$rows = $this->tips->find_next( $last, 200 );
			foreach ( $rows as $row ) {
				$last    = $row['id'];
				$contact = $this->encryptor->decrypt( $row['contact_encrypted'], self::PURPOSE );
				if ( PersonalData::has_address( $contact, $email ) ) {
					$found[] = array(
						'id'   => $row['id'],
						'data' => array(
							__( 'Date', 'pressylo' )    => $row['created_at'],
							__( 'Subject', 'pressylo' ) => $this->encryptor->decrypt( $row['subject_encrypted'], self::PURPOSE ),
							__( 'Text', 'pressylo' )    => $this->encryptor->decrypt( $row['body_encrypted'], self::PURPOSE ),
							__( 'Contact', 'pressylo' ) => $contact,
							__( 'Files', 'pressylo' )   => implode( ', ', array_column( $this->read_files( $row ), 'name' ) ),
						),
					);
				}
			}
		} while ( $rows );
		return $found;
	}

	/**
	 * Deletes old ones.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 */
	public function delete_older( string $before, int $most ): int {
		$rows = $this->tips->find_older( $before, min( $most, 100 ) );
		array_walk( $rows, fn( array $row ) => $this->delete( $row ) );
		return count( $rows );
	}

	/**
	 * Schema of describe_for_list().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_list_fields(): array {
		$number = array( 'type' => 'integer' );
		return array(
			'id'            => $number,
			'version'       => $number,
			'subject'       => array( 'type' => 'string' ),
			'status'        => InputFields::choice( NewsTipRepository::STATES ),
			'assigned_to'   => $number,
			'assigned_name' => array( 'type' => 'string' ),
			'assignment_id' => $number,
			'file_count'    => $number,
			'created_at'    => array( 'type' => 'string' ),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return self::get_list_fields() + array(
			'text'    => array( 'type' => 'string' ),
			'contact' => array( 'type' => 'string' ),
			'files'   => InputFields::describe_list(
				array(
					'name' => array( 'type' => 'string' ),
					'size' => array( 'type' => 'integer' ),
				)
			),
		);
	}

	/**
	 * A line of the list.
	 *
	 * @param array<string, mixed> $row The tip.
	 * @return array<string, mixed>
	 */
	public function describe_for_list( array $row ): array {
		$person = $row['assigned_to'] ? get_userdata( $row['assigned_to'] ) : false;
		return array(
			'id'            => $row['id'],
			'version'       => $row['lock_version'],
			'subject'       => $this->encryptor->decrypt( $row['subject_encrypted'], self::PURPOSE ),
			'status'        => $row['status'],
			'assigned_to'   => $row['assigned_to'],
			'assigned_name' => $person ? $person->display_name : '',
			'assignment_id' => $row['assignment_id'],
			'file_count'    => $row['file_count'],
			'created_at'    => Moment::format( $row['created_at'] ),
		);
	}

	/**
	 * The whole tip.
	 *
	 * @param array<string, mixed> $row The tip.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		return $this->describe_for_list( $row ) + array(
			'text'    => $this->encryptor->decrypt( $row['body_encrypted'], self::PURPOSE ),
			'contact' => $this->encryptor->decrypt( $row['contact_encrypted'], self::PURPOSE ),
			'files'   => array_map( static fn( array $file ): array => array_diff_key( $file, array( 'file' => true ) ), $this->read_files( $row ) ),
		);
	}

	/**
	 * What the log calls it. Never its subject.
	 *
	 * @param int $id The tip.
	 */
	public static function name( int $id ): string {
		/* translators: %d: number of the news tip. */
		return sprintf( __( 'News tip %d', 'pressylo' ), $id );
	}
}
