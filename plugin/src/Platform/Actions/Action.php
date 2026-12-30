<?php
/**
 * Base of every operation.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Extension\Registrable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One thing that can be done. The only way to change data.
 */
abstract class Action implements Registrable {

	/**
	 * The definition, made once.
	 *
	 * @var ActionDefinition|null
	 */
	private ?ActionDefinition $definition = null;

	/**
	 * Describes the action.
	 */
	abstract protected function define(): ActionDefinition;

	/**
	 * Does the work. Runs in a transaction when it changes data.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking, and where changes are reported.
	 * @return array<string, mixed>
	 */
	abstract public function run( array $input, ActionContext $context ): array;

	/**
	 * Whether everybody who is signed in may ask. Then the action itself has to
	 * check what the person may do.
	 *
	 * @param array<string, mixed> $input Checked input.
	 */
	public function is_open_to_all( array $input ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Other actions decide by it.
		return $this->get_definition()->is_about_own_account;
	}

	/**
	 * Permission that is needed for this input.
	 *
	 * @param array<string, mixed> $input Checked input.
	 * @return string Empty when the thing does not exist. Then nobody may do it.
	 */
	public function get_permission( array $input ): string {
		return $this->get_definition()->permission;
	}

	/**
	 * Where the record of this input belongs, e.g. its section.
	 *
	 * @param array<string, mixed> $input Checked input.
	 * @return array<string, int>|null Null when it is about no single record.
	 */
	public function get_record_scope( array $input ): ?array {
		return null;
	}

	/**
	 * The description.
	 */
	final public function get_definition(): ActionDefinition {
		return $this->definition ??= $this->define();
	}

	/**
	 * Its name.
	 */
	final public function get_key(): string {
		return $this->get_definition()->name;
	}
}
