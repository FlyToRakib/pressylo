<?php
/**
 * Reads and saves desks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A desk with its people.
 */
final class Desks {

	/**
	 * What is needed.
	 *
	 * @param DeskRepository       $desks   Desks.
	 * @param DeskMemberRepository $members Their people.
	 * @param Policy               $policy  Who belongs to the Newsroom.
	 */
	public function __construct(
		private readonly DeskRepository $desks,
		private readonly DeskMemberRepository $members,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		return array(
			'id'           => $number,
			'name'         => array( 'type' => 'string' ),
			'lead_user_id' => $number,
			'section_ids'  => array(
				'type'  => 'array',
				'items' => $number,
			),
			'members'      => InputFields::describe_list(
				array(
					'id'   => $number,
					'name' => array( 'type' => 'string' ),
				)
			),
			'version'      => $number,
		);
	}

	/**
	 * Fields that can be sent.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'         => InputFields::text( 100, 1 ),
			'lead_user_id' => InputFields::id( 0 ),
			'section_ids'  => InputFields::ids( 200 ),
			'member_ids'   => InputFields::ids( 200 ),
		);
	}

	/**
	 * All desks.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function list(): array {
		$members = $this->members->get_all();
		cache_users( array_merge( array(), ...array_values( $members ) ) );
		return array_map( static fn( array $desk ): array => self::describe( $desk, $members[ $desk['id'] ] ?? array() ), $this->desks->get_all() );
	}

	/**
	 * One desk.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed> As the app gets it.
	 * @throws ActionException When there is none.
	 */
	public function find( int $id ): array {
		$desk = $this->desks->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
		return self::describe( $desk, $this->members->get_all()[ $id ] ?? array() );
	}

	/**
	 * Makes or changes a desk.
	 *
	 * @param array<string, mixed>      $input   All fields, and "version" of an old desk.
	 * @param int                       $user_id Who does it.
	 * @param array<string, mixed>|null $before  From find(). Null for a new desk.
	 * @return array{0: array<string, mixed>, 1: RecordChange}
	 * @throws ActionException When somebody or something cannot be chosen.
	 */
	public function save( array $input, int $user_id, ?array $before = null ): array {
		$name = sanitize_text_field( $input['name'] );
		if ( '' === $name ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		$section_ids = array_values( array_unique( $input['section_ids'] ) );
		foreach ( $section_ids as $section_id ) {
			if ( ! term_exists( $section_id, Terms::SECTION ) ) {
				throw ActionException::invalid_input( array( 'section_ids' => esc_html__( 'One of these sections does not exist any more.', 'pressylo' ) ) );
			}
		}
		$member_ids = array_values( array_unique( array_filter( array( $input['lead_user_id'], ...$input['member_ids'] ) ) ) );
		foreach ( $member_ids as $member_id ) {
			$user = get_userdata( $member_id );
			if ( ! $user || ! $this->policy->is_staff( $user ) ) {
				throw ActionException::invalid_input( array( 'member_ids' => esc_html__( 'One of these people does not belong to the Newsroom.', 'pressylo' ) ) );
			}
		}
		$record = array(
			'name'         => $name,
			'lead_user_id' => $input['lead_user_id'],
			'section_ids'  => $section_ids,
		);
		if ( $before ) {
			$id = $before['id'];
			$this->desks->update( $id, $record, $input['version'] );
		} else {
			$id = $this->desks->insert( $record, $user_id );
		}
		$this->members->save( $id, $member_ids );
		$after = $this->find( $id );
		return array( $after, RecordChange::create( 'desk', $id, $name, $before ? self::describe_for_log( $before ) : array(), self::describe_for_log( $after ) ) );
	}

	/**
	 * Removes a desk.
	 *
	 * @param array<string, mixed> $desk From find().
	 */
	public function delete( array $desk ): RecordChange {
		$this->members->save( $desk['id'], array() );
		$this->desks->delete( $desk['id'] );
		return RecordChange::create( 'desk', $desk['id'], $desk['name'], self::describe_for_log( $desk ), array() );
	}

	/**
	 * What the app gets. Sections and people that are gone are left out.
	 *
	 * @param array<string, mixed> $desk       The row.
	 * @param list<int>            $member_ids Its people.
	 * @return array<string, mixed>
	 */
	private static function describe( array $desk, array $member_ids ): array {
		$members = array();
		foreach ( $member_ids as $member_id ) {
			$user = get_userdata( $member_id );
			if ( $user ) {
				$members[] = array(
					'id'   => $member_id,
					'name' => $user->display_name,
				);
			}
		}
		return array(
			'id'           => $desk['id'],
			'name'         => $desk['name'],
			'lead_user_id' => $desk['lead_user_id'],
			'section_ids'  => array_values( array_filter( $desk['section_ids'], static fn( int $id ): bool => (bool) term_exists( $id, Terms::SECTION ) ) ),
			'members'      => $members,
			'version'      => $desk['lock_version'],
		);
	}

	/**
	 * What the audit log keeps.
	 *
	 * @param array<string, mixed> $desk From describe().
	 * @return array<string, mixed>
	 */
	private static function describe_for_log( array $desk ): array {
		return array(
			'name'         => $desk['name'],
			'lead_user_id' => $desk['lead_user_id'],
			'section_ids'  => $desk['section_ids'],
			'members'      => implode( ', ', array_column( $desk['members'], 'name' ) ),
		);
	}
}
