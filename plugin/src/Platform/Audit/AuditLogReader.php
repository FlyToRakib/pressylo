<?php
/**
 * Reads the part of the audit log that a person may see.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the list and the file have in common.
 */
final class AuditLogReader {

	/**
	 * Permission that is needed besides "view_audit_log", by group.
	 */
	private const GROUP_PERMISSIONS = array(
		'editorial'      => 'edit_published_articles',
		'administration' => 'manage_people',
		'money'          => 'manage_ad_money',
		'security'       => 'manage_people',
	);

	/**
	 * What is needed.
	 *
	 * @param Policy $policy Decides which groups the person sees.
	 */
	public function __construct( private readonly Policy $policy ) {
	}

	/**
	 * What can be looked for.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_filters(): array {
		return array(
			'entry_group' => InputFields::choice( array_column( AuditGroup::cases(), 'value' ) ),
			'actor_id'    => InputFields::id( 0 ),
			'action'      => InputFields::text( 100 ),
			'record_type' => InputFields::text( 60 ),
			'record_id'   => InputFields::id(),
			'surface'     => InputFields::choice( array_column( Surface::cases(), 'value' ) ),
			'request_id'  => InputFields::text( 16 ),
			'from'        => InputFields::day(),
			'to'          => InputFields::day(),
		);
	}

	/**
	 * Adds what this person must not see.
	 *
	 * @param array<string, mixed> $filter What is wanted.
	 * @param Actor                $actor  Who is asking.
	 * @return array<string, mixed>
	 */
	public function limit( array $filter, Actor $actor ): array {
		// The log knows no sections. Who works only for some sees the history of each article there.
		$allowed = $this->policy->can( $actor, 'view_audit_log' )
			? array_keys( array_filter( self::GROUP_PERMISSIONS, fn( string $permission ): bool => $this->policy->get_scope( $actor, $permission )->is_everything ) )
			: array();
		$wanted  = $filter['entry_group'] ?? '';
		if ( '' !== $wanted || count( $allowed ) < count( self::GROUP_PERMISSIONS ) ) {
			$filter['entry_group'] = '' === $wanted ? $allowed : array_intersect( $allowed, array( $wanted ) );
		}
		return $filter;
	}
}
