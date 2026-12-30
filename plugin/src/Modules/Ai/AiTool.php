<?php
/**
 * Something that AI may ask us to do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI only asks for it. Whether it happens is decided by our own rules.
 */
final readonly class AiTool {

	/**
	 * Describes it.
	 *
	 * @param string               $name        Letters and "_".
	 * @param string               $description What it does, for the model.
	 * @param array<string, mixed> $schema      JSON Schema of its input.
	 */
	public function __construct(
		public string $name,
		public string $description,
		public array $schema,
	) {
	}
}
