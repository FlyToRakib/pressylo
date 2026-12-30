<?php
/**
 * Something that an automation can do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It works with the rights of the person who made the automation. It must not
 * publish, delete, or change accounts and settings.
 */
abstract class AutomationStep implements Registrable {

	/**
	 * Name that people see, e.g. "Post in a social network".
	 */
	abstract public function get_label(): string;

	/**
	 * What the maker of the automation must be allowed to do.
	 */
	abstract public function get_permission(): string;

	/**
	 * What a person fills in. "kind" is "text", "long_text", "choice", "person" or "people".
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	abstract public function get_fields(): array;

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened, and for whom it is done.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When there is nothing to do.
	 */
	abstract public function run( StepContext $context, array $settings ): string;

	/**
	 * Whether it needs an article.
	 */
	public function needs_article(): bool {
		return false;
	}

	/**
	 * Whether readers see the result. Then the article must be public and new.
	 */
	public function is_public(): bool {
		return false;
	}
}
