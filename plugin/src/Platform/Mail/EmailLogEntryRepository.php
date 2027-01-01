<?php
/**
 * All emails, also those that wait.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address and text are encrypted. Emails with a secret link or code are never
 * kept, only that they were sent.
 */
final class EmailLogEntryRepository extends Repository {

	public const PURPOSE        = 'email_log_entries';
	private const CLAIM_SECONDS = 300;
	private const MOST_CLAIMS   = 6;

	/**
	 * What is needed.
	 *
	 * @param Database                   $database     The database.
	 * @param Encryptor                  $encryptor    Protects address and text.
	 * @param EmailSuppressionRepository $suppressions Makes the fingerprint of an address.
	 */
	public function __construct( Database $database, private readonly Encryptor $encryptor, private readonly EmailSuppressionRepository $suppressions ) {
		parent::__construct( $database );
	}

	/**
	 * Adds an email.
	 *
	 * @param EmailMessage $message    The email.
	 * @param EmailStatus  $status     Its state.
	 * @param int          $send_after Unix time.
	 * @param bool         $has_text   Whether its text may be kept.
	 */
	public function add( EmailMessage $message, EmailStatus $status, int $send_after, bool $has_text ): int {
		return $this->insert(
			array(
				'recipient_encrypted' => $this->encryptor->encrypt( $message->recipient, self::PURPOSE ),
				'recipient_hash'      => $this->suppressions->get_hash( $message->recipient ),
				'user_id'             => $message->user_id,
				'type'                => $message->type,
				'subject'             => mb_substr( '' === $message->log_subject ? $message->subject : $message->log_subject, 0, 190 ),
				'content_encrypted'   => $has_text ? $this->encryptor->encrypt( (string) wp_json_encode( get_object_vars( $message ) ), self::PURPOSE ) : '',
				'record_type'         => $message->record_type,
				'record_id'           => $message->record_id,
				'status'              => $status->value,
				'priority'            => $message->priority,
				'attempts'            => 0,
				'error'               => '',
				'send_after'          => $send_after,
				'claim'               => '',
				'claimed_until'       => EmailStatus::Sending === $status ? time() + self::CLAIM_SECONDS : 0,
				'sent_at'             => null,
			)
		);
	}

	/**
	 * Takes emails that are due, so no other process sends them, too.
	 *
	 * @param int $limit Most emails.
	 * @return list<array<string, mixed>>
	 */
	public function claim_due( int $limit ): array {
		$claim = bin2hex( random_bytes( 8 ) );
		$now   = time();
		$table = $this->get_full_table_name();
		// Each of these stopped its process again and again, or was sent but could not be noted.
		$this->database->execute( "UPDATE %i SET status = 'failed', claim = '' WHERE status = 'sending' AND claimed_until < %d AND attempts >= %d", array( $table, $now, self::MOST_CLAIMS ) );
		foreach ( array(
			"status = 'queued' AND send_after <= %d",
			// Without its text it was a code or link that somebody waited for. It is too late.
			"status = 'sending' AND content_encrypted <> '' AND claimed_until < %d",
		) as $condition ) {
			$claimed = $this->database->execute(
				"UPDATE %i SET attempts = attempts + 1, status = 'sending', claim = %s, claimed_until = %d WHERE {$condition} ORDER BY priority, id LIMIT %d",
				array( $table, $claim, $now + self::CLAIM_SECONDS, $now, $limit )
			);
			if ( $claimed > 0 ) {
				return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT * FROM %i WHERE claim = %s AND status = 'sending' ORDER BY priority, id", array( $table, $claim ) ) );
			}
		}
		return array();
	}

	/**
	 * The email of an entry, or null when its text was not kept.
	 *
	 * @param array<string, mixed> $entry Entry.
	 */
	public function read_message( array $entry ): ?EmailMessage {
		$values = '' === $entry['content_encrypted'] ? null : json_decode( $this->encryptor->decrypt( $entry['content_encrypted'], self::PURPOSE ), true );
		return is_array( $values ) ? new EmailMessage( ...$values ) : null;
	}

	/**
	 * The address of an entry.
	 *
	 * @param array<string, mixed> $entry Entry.
	 */
	public function read_recipient( array $entry ): string {
		return $this->encryptor->decrypt( $entry['recipient_encrypted'], self::PURPOSE );
	}

	/**
	 * Writes down what happened.
	 *
	 * @param int         $id     Entry.
	 * @param EmailStatus $status New state.
	 * @param string      $error  Why it was not sent.
	 */
	public function finish( int $id, EmailStatus $status, string $error = '' ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'  => $status->value,
				'error'   => mb_substr( $error, 0, 500 ),
				'claim'   => '',
				'sent_at' => EmailStatus::Sent === $status ? gmdate( 'Y-m-d H:i:s' ) : null,
			),
			'id = %d',
			array( $id )
		);
	}

	/**
	 * Lets an email wait for another try.
	 *
	 * @param int    $id         Entry.
	 * @param int    $send_after Unix time.
	 * @param string $error      Why it was not sent.
	 * @param bool   $is_new     Whether the tries are counted from the beginning.
	 */
	public function queue_again( int $id, int $send_after, string $error = '', bool $is_new = false ): void {
		$changes = array(
			'status'     => EmailStatus::Queued->value,
			'error'      => mb_substr( $error, 0, 500 ),
			'claim'      => '',
			'send_after' => $send_after,
		);
		$this->database->update( $this->get_table_name(), $changes + ( $is_new ? array( 'attempts' => 0 ) : array() ), 'id = %d', array( $id ) );
	}

	/**
	 * The last email to an address came back.
	 *
	 * @param string $recipient_hash Fingerprint of the address.
	 */
	public function mark_as_returned( string $recipient_hash ): void {
		$this->database->execute( 'UPDATE %i SET status = %s WHERE recipient_hash = %s AND status = %s ORDER BY id DESC LIMIT 1', array( $this->get_full_table_name(), EmailStatus::Bounced->value, $recipient_hash, EmailStatus::Sent->value ) );
	}

	/**
	 * Emails that were sent since a time.
	 *
	 * @param int $since Unix time.
	 */
	public function count_sent_since( int $since ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE sent_at >= %s', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', $since ) ) );
	}

	/**
	 * States of the last emails, the newest first.
	 *
	 * @param int $limit Most emails.
	 * @return list<string>
	 */
	public function get_last_states( int $limit ): array {
		return array_map( strval( ... ), array_column( $this->database->select_rows( "SELECT status FROM %i WHERE status IN ( 'sent', 'failed' ) ORDER BY id DESC LIMIT %d", array( $this->get_full_table_name(), $limit ) ), 'status' ) );
	}

	/**
	 * How many entries are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Deletes older entries.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $limit  Most entries.
	 */
	public function delete_older( string $before, int $limit ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_full_table_name(), $before, $limit ) );
	}

	/**
	 * All emails to one address, for WordPress's privacy tools.
	 *
	 * @param string $email The address.
	 * @return list<array{id: int, data: array<string, string>}>
	 */
	public function find_personal_data( string $email ): array {
		$rows = $this->database->select_rows( 'SELECT id, subject, created_at FROM %i WHERE recipient_hash = %s ORDER BY id', array( $this->get_full_table_name(), $this->suppressions->get_hash( $email ) ) );
		return array_map(
			static fn( array $row ): array => array(
				'id'   => (int) $row['id'],
				'data' => array(
					__( 'Date', 'pressylo' )          => (string) $row['created_at'],
					__( 'Email address', 'pressylo' ) => $email,
					__( 'Subject', 'pressylo' )       => (string) $row['subject'],
				),
			),
			$rows
		);
	}

	/**
	 * Deletes one.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Forgets a person whose account is deleted.
	 *
	 * @param int $user_id Account.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_full_table_name(), $user_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'email_log_entries';
	}

	/**
	 * Columns and their types.
	 *
	 * @return array<string, string>
	 */
	protected function get_columns(): array {
		return array(
			'id'                  => 'int',
			'recipient_encrypted' => 'text',
			'recipient_hash'      => 'text',
			'user_id'             => 'int',
			'type'                => 'text',
			'subject'             => 'text',
			'content_encrypted'   => 'text',
			'record_type'         => 'text',
			'record_id'           => 'int',
			'status'              => 'text',
			'priority'            => 'int',
			'attempts'            => 'int',
			'error'               => 'text',
			'send_after'          => 'int',
			'claim'               => 'text',
			'claimed_until'       => 'int',
			'sent_at'             => 'text',
			'created_at'          => 'text',
		);
	}

	/**
	 * What a list can be limited to.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'         => 'status',
			'recipient_hash' => 'recipient_hash',
		);
	}

	/**
	 * The table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				recipient_encrypted varchar(600) NOT NULL,
				recipient_hash char(64) NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				type varchar(60) NOT NULL,
				subject varchar(190) NOT NULL,
				content_encrypted longtext NOT NULL,
				record_type varchar(60) NOT NULL,
				record_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL,
				priority tinyint(3) unsigned NOT NULL,
				attempts tinyint(3) unsigned NOT NULL,
				error varchar(500) NOT NULL,
				send_after bigint(20) unsigned NOT NULL,
				claim varchar(16) NOT NULL,
				claimed_until bigint(20) unsigned NOT NULL,
				sent_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY status_priority (status,priority,id),
				KEY status_id (status,id),
				KEY recipient_hash (recipient_hash,id),
				KEY user_id (user_id),
				KEY record (record_type,record_id),
				KEY claim (claim),
				KEY sent_at (sent_at),
				KEY created_at (created_at)';
	}
}
