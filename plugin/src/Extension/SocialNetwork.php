<?php
/**
 * A network where articles are posted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Modules\SocialPublishing\SocialException;
use Pressylo\Modules\SocialPublishing\SocialMessage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add one with the action "pressylo_register_social_networks".
 */
interface SocialNetwork extends Registrable {

	/**
	 * Name of the network.
	 */
	public function get_label(): string;

	/**
	 * What a person enters to connect an account. "is_secret" is never shown again.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool}>
	 */
	public function get_fields(): array;

	/**
	 * Most characters of a text.
	 */
	public function get_text_limit(): int;

	/**
	 * Characters of a text, as the network counts them.
	 *
	 * @param string $text The text.
	 */
	public function count_text( string $text ): int;

	/**
	 * Asks the network whether these keys are right.
	 *
	 * @param array<string, string> $keys By name of the field.
	 * @return array{name: string, keys: array<string, string>, expires_at: int} Keys to keep. "expires_at" is 0 when they stay.
	 * @throws SocialException When they are not.
	 */
	public function check( array $keys ): array;

	/**
	 * Posts something.
	 *
	 * @param SocialMessage         $message What.
	 * @param array<string, string> $keys    From check().
	 * @return array{id: string, url: string} "url" may be empty.
	 * @throws SocialException When it was not posted, or when nobody knows.
	 */
	public function publish( SocialMessage $message, array $keys ): array;

	/**
	 * Takes a post away.
	 *
	 * @param string                $id   From publish().
	 * @param array<string, string> $keys From check().
	 * @throws SocialException When it is still there.
	 */
	public function delete( string $id, array $keys ): void;
}
