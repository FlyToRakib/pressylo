<?php
/**
 * Tables that every module uses.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Planned in docs/plugin-architecture.md, Section 9.7.
 */
final class PlatformTables {

	/**
	 * All steps. A step that was released is never changed, only a new one added.
	 *
	 * @return Migration[]
	 */
	public static function get_migrations(): array {
		return array(
			new Migration(
				'platform_0001',
				array(
					'database_migrations' => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				migration_key varchar(100) NOT NULL,
				applied_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY migration_key (migration_key)',
					'idempotency_keys'    => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				key_hash char(64) NOT NULL,
				request_hash char(64) NOT NULL,
				result_encrypted longtext NOT NULL,
				expires_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY key_hash (key_hash),
				KEY expires_at (expires_at)',
					'rate_limits'         => '
				bucket_hash char(64) NOT NULL,
				hit_count int(10) unsigned NOT NULL,
				resets_at datetime NOT NULL,
				PRIMARY KEY  (bucket_hash),
				KEY resets_at (resets_at)',
					'audit_log_entries'   => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				entry_group varchar(20) NOT NULL,
				actor_id bigint(20) unsigned NOT NULL,
				actor_name varchar(190) NOT NULL,
				surface varchar(20) NOT NULL,
				surface_id bigint(20) unsigned NOT NULL,
				address varchar(45) NOT NULL,
				action varchar(100) NOT NULL,
				record_type varchar(60) NOT NULL,
				record_id bigint(20) unsigned NOT NULL,
				record_label varchar(190) NOT NULL,
				changes longtext NOT NULL,
				revision_id bigint(20) unsigned NOT NULL,
				reason varchar(500) NOT NULL,
				request_id char(16) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY record (record_type,record_id,id),
				KEY actor (actor_id,id),
				KEY action (action,id),
				KEY group_created (entry_group,created_at),
				KEY created_at (created_at),
				KEY request_id (request_id)',
					'background_jobs'     => "
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				job_type varchar(100) NOT NULL,
				arguments longtext NOT NULL,
				position longtext NOT NULL,
				done_count int(10) unsigned NOT NULL DEFAULT 0,
				total_count int(10) unsigned NOT NULL DEFAULT 0,
				portion_count int(10) unsigned NOT NULL DEFAULT 0,
				status varchar(20) NOT NULL,
				priority smallint(5) unsigned NOT NULL,
				attempt_count smallint(5) unsigned NOT NULL DEFAULT 0,
				run_after datetime NOT NULL,
				claim varchar(16) NOT NULL DEFAULT '',
				claimed_until datetime NULL,
				error_reference varchar(20) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY status_run_after (status,run_after),
				KEY job_type_status (job_type,status)",
				)
			),
		);
	}
}
