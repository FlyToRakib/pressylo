<?php
/**
 * Tables for accounts and sign-in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use use Pressylo\Core\Plugin;;
use use Pressylo\Platform\Access\RoleRepository;;
use use Pressylo\Platform\Data\Migration;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accounts themselves stay in WordPress.
 */
final class AccountsTables {

	/**
	 * Steps that make the tables, oldest first.
	 *
	 * @return Migration[]
	 */
	public static function get_migrations(): array {
		return array(
			new Migration(
				'accounts_0001',
				array(
					'access_scopes'      => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				role_key varchar(60) NOT NULL,
				scope_type varchar(20) NOT NULL,
				scope_id bigint(20) unsigned NOT NULL,
				ends_at datetime NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY assignment (user_id,role_key,scope_type,scope_id),
				KEY scope (scope_type,scope_id)',
					'two_factor_methods' => "
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				method_type varchar(20) NOT NULL,
				secret_encrypted varchar(500) NOT NULL DEFAULT '',
				code_hash char(64) NOT NULL DEFAULT '',
				last_time_step bigint(20) unsigned NOT NULL DEFAULT 0,
				confirmed_at datetime NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_method (user_id,method_type)",
					'passkeys'           => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				credential_id text NOT NULL,
				credential_id_hash char(64) NOT NULL,
				public_key text NOT NULL,
				algorithm int(11) NOT NULL,
				signature_counter bigint(20) unsigned NOT NULL,
				name varchar(100) NOT NULL,
				last_used_at datetime NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY credential_id_hash (credential_id_hash),
				KEY user_id (user_id)',
					'access_tokens'      => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				purpose varchar(40) NOT NULL,
				token_hash char(64) NOT NULL,
				subject_type varchar(40) NOT NULL,
				subject_id bigint(20) unsigned NOT NULL,
				details_encrypted text NOT NULL,
				expires_at datetime NOT NULL,
				used_at datetime NULL,
				created_by bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY token_hash (token_hash),
				KEY subject (purpose,subject_type,subject_id),
				KEY expires_at (expires_at)',
				),
				static fn() => Plugin::get_container()->get( RoleRepository::class )->save_in_wordpress()
			),
		);
	}
}
