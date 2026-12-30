<?php
/**
 * Removes data whose time is over.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Retention;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs every night, in small portions and for 10 minutes at most. One line in
 * the audit log tells how much of each kind went.
 */
final class RemoveOldDataJob extends BackgroundJob {

	public const KEY = 'platform.remove_old_data';

	private const MOST_ROWS    = 5000;
	private const MOST_SECONDS = 600;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All kinds of data.
	 * @param DataRetention       $retention  What was chosen.
	 * @param AuditLog            $audit_log  For the line about it.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly DataRetention $retention,
		private readonly AuditLog $audit_log,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Remove old data', 'pressylo' );
	}

	/**
	 * Does portions until the time is over or nothing is left.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$rules = array_values( $this->registries->retention_rules->get_all() );
		while ( ! $progress->must_pause() ) {
			$position = $progress->get_position() + array(
				'rule'       => 0,
				'removed'    => 0,
				'started_at' => time(),
			);
			$rule     = $rules[ $position['rule'] ] ?? null;
			if ( ! $rule || time() - $position['started_at'] > self::MOST_SECONDS ) {
				// The next night goes on.
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $rule, $position ): array {
					$days   = $this->retention->get( $rule )['days'];
					$moment = DataRetention::get_moment( $days );
					$count  = $days > 0 ? ( $rule->delete_due )( $moment, self::MOST_ROWS ) : 0;

					$position['removed'] += $count;
					if ( $count < self::MOST_ROWS || time() - $position['started_at'] > self::MOST_SECONDS ) {
						if ( $position['removed'] > 0 ) {
							$this->audit_log->add_entries(
								Actor::for_system(),
								AuditGroup::Administration,
								self::KEY,
								array(
									RecordChange::create(
										'retention_rule',
										0,
										$rule->label,
										array(),
										array(
											'removed'     => $position['removed'],
											'older_than'  => $moment,
										)
									),
								)
							);
						}
						++$position['rule'];
						$position['removed'] = 0;
					}
					return array( $position, $count );
				}
			);
		}
	}
}
