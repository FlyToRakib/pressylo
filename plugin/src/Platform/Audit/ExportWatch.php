<?php
/**
 * Notices when somebody saves many files.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Limits\RateLimiter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It stops nobody. Administrators hear about it.
 */
final class ExportWatch {

	/**
	 * More files in one hour are unusual.
	 */
	private const USUAL = 5;

	/**
	 * What is needed.
	 *
	 * @param RateLimiter $limiter  Counts.
	 * @param Database    $database Tells when the export is saved.
	 */
	public function __construct( private readonly RateLimiter $limiter, private readonly Database $database ) {
	}

	/**
	 * A person saves a file.
	 *
	 * @param Actor $actor Who.
	 */
	public function note( Actor $actor ): void {
		if ( $this->limiter->count( "exports:{$actor->user_id}", self::USUAL, HOUR_IN_SECONDS ) > 0 ) {
			$this->database->after_commit( static fn() => Events::send( 'many_exports', array( 'user_id' => $actor->user_id ), $actor ) );
		}
	}
}
