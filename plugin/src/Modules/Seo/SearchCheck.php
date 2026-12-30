<?php
/**
 * One question about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Closure;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shown in the editor, counted in Search health, and used by the tests.
 */
final readonly class SearchCheck {

	/**
	 * A question.
	 *
	 * @param string                                          $key         Unique name.
	 * @param string                                          $label       Name that people see.
	 * @param string                                          $repaired_by "rule", "ai" or "person".
	 * @param Closure(WP_Post, array<string, mixed>): string $find_problem What is wrong and what to do. Empty when it is right.
	 */
	public function __construct(
		public string $key,
		public string $label,
		public string $repaired_by,
		public Closure $find_problem,
	) {
	}
}
