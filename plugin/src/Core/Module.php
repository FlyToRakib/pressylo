<?php
/**
 * A unit that can be switched on and off.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\WebsiteBlock;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a module has. It contains no business logic.
 */
abstract class Module {

	/**
	 * Name in code, e.g. "attendance".
	 */
	abstract public function get_key(): string;

	/**
	 * Name that people see. Called after "init", when texts can be translated.
	 */
	abstract public function get_label(): string;

	/**
	 * What it does, in one sentence. Shown where modules are switched on.
	 */
	public function get_description(): string {
		return '';
	}

	/**
	 * Number of the extension API it was made for.
	 */
	public function get_extension_api(): int {
		return 1;
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array();
	}

	/**
	 * A core module is always on.
	 */
	public function is_core(): bool {
		return false;
	}

	/**
	 * Whether it is on when nobody has decided yet.
	 */
	public function is_enabled_at_first(): bool {
		return true;
	}

	/**
	 * Steps that make its tables, oldest first.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array();
	}

	/**
	 * Kinds of records whose files, comments and places in the trash go when
	 * the newspaper deletes all data of the module. Null when its records have
	 * to be kept, such as money, marks and certificates.
	 *
	 * @return list<string>|null
	 */
	public function get_erasable_records(): ?array {
		return null;
	}

	/**
	 * Adds its hooks. Runs on every page, so it must cost almost nothing.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
	}

	/**
	 * Parts for pages of the website. Runs after "init" on every page, so it
	 * only describes them.
	 *
	 * @param Container $container Services.
	 * @return WebsiteBlock[]
	 */
	public function get_website_blocks( Container $container ): array {
		unset( $container );
		return array();
	}

	/**
	 * Adds what it has to the registries. Runs only when they are needed.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	abstract public function register( ExtensionRegistries $registries, Container $container ): void;
}
