<?php
/**
 * What an action knows and reports.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects changes for the audit log and events for listeners.
 */
final class ActionContext {

	/**
	 * What was changed.
	 *
	 * @var RecordChange[]
	 */
	private array $changes = array();

	/**
	 * What happened.
	 *
	 * @var list<array{0: string, 1: array<string, mixed>}>
	 */
	private array $events = array();

	/**
	 * One call of an action.
	 *
	 * @param Actor       $actor Who is asking.
	 * @param AccessScope $scope What the person may see or change with the permission of this action.
	 */
	public function __construct(
		public readonly Actor $actor,
		public readonly AccessScope $scope,
	) {
	}

	/**
	 * Reports a change. It is saved in the same transaction.
	 *
	 * @param RecordChange $change What was changed.
	 */
	public function record_change( RecordChange $change ): void {
		$this->changes[] = $change;
	}

	/**
	 * Reports a fact. Listeners hear it after everything is saved.
	 *
	 * @param string               $name    Noun and past tense, e.g. "article_published". The hook is "pressylo_article_published".
	 * @param array<string, mixed> $payload What listeners get. Ids, no personal data.
	 */
	public function raise_event( string $name, array $payload ): void {
		$this->events[] = array( $name, $payload );
	}

	/**
	 * All changes.
	 *
	 * @return RecordChange[]
	 */
	public function get_changes(): array {
		return $this->changes;
	}

	/**
	 * All events.
	 *
	 * @return list<array{0: string, 1: array<string, mixed>}>
	 */
	public function get_events(): array {
		return $this->events;
	}
}
