<?php
/**
 * One kind of message for people.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says who must know when something happens, and with which words. A new kind
 * of message is one class like this, nothing else.
 */
abstract class NotificationType implements MessageWords {

	/**
	 * Unique name, e.g. "accounts.role_changed".
	 */
	abstract public function get_key(): string;

	/**
	 * Name that people see.
	 */
	abstract public function get_label(): string;

	/**
	 * Name of the event, without "pressylo_".
	 */
	abstract public function get_event(): string;

	/**
	 * What is remembered about it, or null when nobody has to know.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 */
	abstract public function describe( array $payload ): ?NewNotification;

	/**
	 * Accounts that must know. Whoever did it is left out later.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	abstract public function get_recipients( array $payload ): array;

	/**
	 * The words, in the language that is on now. They may use {placeholders}.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	abstract public function write( array $content ): array;

	/**
	 * Values for the placeholders, as people read them. E.g. the name of a stage and not its key.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array<string, mixed>
	 */
	public function get_values( array $content ): array {
		return $content;
	}

	/**
	 * What the words may use, each with an explanation.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array();
	}

	/**
	 * Channels besides the bell that are on at first.
	 *
	 * @return list<string> "push", "email" or both.
	 */
	public function get_start_channels(): array {
		return array();
	}

	/**
	 * Whether it goes everywhere at once and cannot be switched off. For the
	 * security of an account.
	 */
	public function is_required(): bool {
		return false;
	}

	/**
	 * Whether it also comes in quiet hours.
	 */
	public function is_urgent(): bool {
		return $this->is_required();
	}

	/**
	 * Whether readers of the website get it, too. Then it leads to the website.
	 */
	public function is_for_readers(): bool {
		return false;
	}

	/**
	 * Permission without which nobody gets it. Empty for all.
	 */
	public function get_permission(): string {
		return '';
	}

	/**
	 * Kind of the record whose work can be done by somebody else, e.g. "comment". Then is_done() is asked every minute.
	 */
	public function get_watched_record(): string {
		return '';
	}

	/**
	 * Whether nothing is left to do. Then the message disappears for everybody who has not read it.
	 *
	 * @param int $record_id The record of the message.
	 */
	public function is_done( int $record_id ): bool {
		return false;
	}

	/**
	 * Whether the person may still know about it. Asked again before it is
	 * sent and shown.
	 *
	 * @param array<string, mixed> $notification Row of the table.
	 * @param Actor                $actor        Who gets it.
	 */
	public function may_see( array $notification, Actor $actor ): bool {
		return true;
	}

	/**
	 * Whether the words may be on a locked screen. If not, only the name of the
	 * type is shown there.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 */
	public function is_public( array $content ): bool {
		return true;
	}
}
