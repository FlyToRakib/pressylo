<?php
/**
 * What a step of an automation knows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The words are filled in before a step gets its settings.
 */
final readonly class StepContext {

	/**
	 * What has happened.
	 *
	 * @param string       $event      Name of the event, or "" for a time.
	 * @param int          $article_id The article, or 0.
	 * @param Actor        $actor      The person who made the automation.
	 * @param ActionRunner $actions    Does things with the rights of this person.
	 * @param string       $run_key    The same for every try of this run.
	 */
	public function __construct(
		public string $event,
		public int $article_id,
		public Actor $actor,
		private ActionRunner $actions,
		public string $run_key,
	) {
	}

	/**
	 * Runs an action.
	 *
	 * @param string               $name  Its name.
	 * @param array<string, mixed> $input Its input.
	 * @return array<string, mixed>
	 */
	public function run( string $name, array $input ): array {
		return $this->actions->run( $name, $input, $this->actor );
	}
}
