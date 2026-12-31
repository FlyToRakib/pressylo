<?php
/**
 * Words that the newspaper can change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notifications and emails have them. Our own words are ready in every language.
 */
interface MessageWords extends Registrable {

	/**
	 * Name that people see.
	 */
	public function get_label(): string;

	/**
	 * The words, in the language that is on now. They may use {placeholders}.
	 *
	 * @param array<string, mixed> $content What it is about. Empty for the standard words.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array;

	/**
	 * What the words may use, each with an explanation.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array;
}
