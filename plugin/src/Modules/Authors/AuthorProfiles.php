<?php
/**
 * Reads and saves profiles of authors.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name, photo and words about a person, as readers see them.
 */
final class AuthorProfiles {

	/**
	 * Places on the web that a profile can link to.
	 */
	private const LINKS = array( 'website', 'facebook', 'x', 'instagram', 'linkedin', 'youtube', 'threads', 'mastodon', 'bluesky', 'email' );

	/**
	 * What is needed.
	 *
	 * @param AuthorProfileRepository $profiles Profiles.
	 * @param ArticleBylineRepository $bylines  Who made what.
	 * @param DeskRepository          $desks    Desks of the newsroom.
	 */
	public function __construct(
		private readonly AuthorProfileRepository $profiles,
		private readonly ArticleBylineRepository $bylines,
		private readonly DeskRepository $desks,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'            => $number,
			'user_id'       => $number,
			'display_name'  => $text,
			'slug'          => $text,
			'job_title'     => $text,
			'biography'     => $text,
			'expertise'     => $text,
			'photo_id'      => $number,
			'photo_url'     => $text,
			'desk_id'       => $number,
			'links'         => array(
				'type'                 => 'object',
				'additionalProperties' => $text,
			),
			'is_public'     => array( 'type' => 'boolean' ),
			'article_count' => $number,
			'version'       => $number,
		);
	}

	/**
	 * Fields that can be sent.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		$text = static fn( int $most ): array => array(
			'type'      => 'string',
			'maxLength' => $most,
		);
		return array(
			'display_name' => InputFields::text( 150, 1 ),
			'slug'         => $text( 150 ),
			'job_title'    => $text( 150 ),
			'biography'    => $text( 5000 ),
			'expertise'    => $text( 500 ),
			'photo_id'     => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
			'desk_id'      => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
			'links'        => array(
				'type'                 => 'object',
				'properties'           => array_fill_keys( self::LINKS, $text( 500 ) ),
				'additionalProperties' => false,
			),
			'is_public'    => array( 'type' => 'boolean' ),
			'user_id'      => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
		);
	}

	/**
	 * One page of the list.
	 *
	 * @param ListQuery $query Filters and order.
	 */
	public function list( ListQuery $query ): ListPage {
		return $this->profiles->list( AccessScope::everything(), $query );
	}

	/**
	 * One profile.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed> The row.
	 * @throws ActionException When there is none.
	 */
	public function find( int $id ): array {
		return $this->profiles->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * The profile of an account. It is made when somebody writes for the first
	 * time.
	 *
	 * @param int $user_id WordPress user.
	 * @return int Its id. 0 when there is no such account.
	 */
	public function get_id_for_user( int $user_id ): int {
		$profile = $this->profiles->find_by_user( $user_id );
		if ( $profile ) {
			return $profile['id'];
		}
		$user = get_userdata( $user_id );
		return $user ? $this->save( $this->describe_user( $user ), $user_id )[0]['id'] : 0;
	}

	/**
	 * First words of a new profile.
	 *
	 * @param WP_User $user An account.
	 * @return array<string, mixed>
	 */
	private function describe_user( WP_User $user ): array {
		return array(
			'display_name' => $user->display_name,
			'slug'         => $user->user_nicename,
			'biography'    => $user->description,
			'user_id'      => $user->ID,
		);
	}

	/**
	 * Makes or changes a profile. What is not sent stays as it is.
	 *
	 * @param array<string, mixed>      $input   Fields, and "version" of an old profile.
	 * @param int                       $user_id Who does it.
	 * @param array<string, mixed>|null $before  From find(). Null for a new profile.
	 * @return array{0: array<string, mixed>, 1: RecordChange}
	 * @throws ActionException When something cannot be chosen.
	 */
	public function save( array $input, int $user_id, ?array $before = null ): array {
		$old  = $before ?? array(
			'user_id'      => null,
			'display_name' => '',
			'slug'         => '',
			'job_title'    => '',
			'biography'    => '',
			'expertise'    => '',
			'photo_id'     => 0,
			'desk_id'      => 0,
			'links'        => array(),
			'is_public'    => true,
		);
		$name = isset( $input['display_name'] ) ? sanitize_text_field( $input['display_name'] ) : $old['display_name'];
		if ( '' === $name ) {
			throw ActionException::invalid_input( array( 'display_name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		$record = array(
			'user_id'      => array_key_exists( 'user_id', $input ) ? $this->read_user( $input['user_id'], $before['id'] ?? 0 ) : $old['user_id'],
			'display_name' => $name,
			'slug'         => $this->read_slug( $input['slug'] ?? $old['slug'], $name, $before['id'] ?? 0, isset( $input['slug'] ) && $before ),
			'job_title'    => sanitize_text_field( $input['job_title'] ?? $old['job_title'] ),
			'biography'    => sanitize_textarea_field( $input['biography'] ?? $old['biography'] ),
			'expertise'    => sanitize_text_field( $input['expertise'] ?? $old['expertise'] ),
			'photo_id'     => isset( $input['photo_id'] ) ? self::read_photo( $input['photo_id'] ) : $old['photo_id'],
			'desk_id'      => isset( $input['desk_id'] ) ? $this->read_desk( $input['desk_id'], $old['desk_id'] ) : $old['desk_id'],
			'links'        => isset( $input['links'] ) ? self::read_links( $input['links'] ) : $old['links'],
			'is_public'    => $input['is_public'] ?? $old['is_public'],
		);
		if ( $before ) {
			$id = $before['id'];
			$this->profiles->update( $id, $record, $input['version'] );
		} else {
			$id = $this->profiles->insert( $record, $user_id );
		}
		return array( $this->find( $id ), RecordChange::create( 'author_profile', $id, $name, $before ? array_intersect_key( $before, $record ) : array(), $record ) );
	}

	/**
	 * Gives the articles of a profile to another one and removes it.
	 *
	 * @param array<string, mixed> $from From find().
	 * @param array<string, mixed> $to   From find().
	 */
	public function merge( array $from, array $to ): RecordChange {
		$this->bylines->move( $from['id'], $to['id'] );
		$this->profiles->delete( $from['id'] );
		return RecordChange::create( 'author_profile', $from['id'], $from['display_name'], array( 'display_name' => $from['display_name'] ), array( 'replaced_by' => $to['display_name'] ) );
	}

	/**
	 * What the app gets.
	 *
	 * @param list<array<string, mixed>> $rows Rows.
	 * @return list<array<string, mixed>>
	 */
	public function describe_all( array $rows ): array {
		$counts = $this->bylines->count_articles( array_column( $rows, 'id' ) );
		return array_map(
			static fn( array $row ): array => array(
				'id'            => $row['id'],
				'user_id'       => $row['user_id'] ?? 0,
				'display_name'  => $row['display_name'],
				'slug'          => $row['slug'],
				'job_title'     => $row['job_title'],
				'biography'     => $row['biography'],
				'expertise'     => $row['expertise'],
				'photo_id'      => $row['photo_id'],
				'photo_url'     => $row['photo_id'] ? (string) wp_get_attachment_image_url( $row['photo_id'], 'medium' ) : '',
				'desk_id'       => $row['desk_id'],
				'links'         => (object) $row['links'],
				'is_public'     => $row['is_public'],
				'article_count' => $counts[ $row['id'] ] ?? 0,
				'version'       => $row['lock_version'],
			),
			$rows
		);
	}

	/**
	 * An account that has no other profile yet.
	 *
	 * @param int $user_id    WordPress user. 0 for none.
	 * @param int $profile_id This profile.
	 * @throws ActionException When it cannot be chosen.
	 */
	private function read_user( int $user_id, int $profile_id ): ?int {
		if ( 0 === $user_id ) {
			return null;
		}
		$other = $this->profiles->find_by_user( $user_id );
		if ( ! get_userdata( $user_id ) || ( $other && $other['id'] !== $profile_id ) ) {
			throw ActionException::invalid_input( array( 'user_id' => esc_html__( 'This account does not exist or already has a profile.', 'pressylo' ) ) );
		}
		return $user_id;
	}

	/**
	 * An address that nobody else has.
	 *
	 * @param string $wanted     From the input, or the old one. Empty for one from the name.
	 * @param string $name       Name of the person.
	 * @param int    $profile_id This profile.
	 * @param bool   $is_chosen  Whether somebody typed exactly this one.
	 * @throws ActionException When the typed one is taken.
	 */
	private function read_slug( string $wanted, string $name, int $profile_id, bool $is_chosen ): string {
		$base   = mb_substr( urldecode( sanitize_title( '' === $wanted ? $name : $wanted ) ), 0, 140 );
		$base   = '' === $base ? 'author' : $base;
		$slug   = $base;
		$number = 1;
		while ( $this->profiles->has_slug( $slug, $profile_id ) ) {
			if ( $is_chosen && '' !== $wanted ) {
				throw ActionException::invalid_input( array( 'slug' => esc_html__( 'Another author has this address.', 'pressylo' ) ) );
			}
			++$number;
			$slug = "{$base}-{$number}";
		}
		return $slug;
	}

	/**
	 * A picture of the media library.
	 *
	 * @param int $id Its id. 0 for none.
	 * @throws ActionException When it is no picture.
	 */
	private static function read_photo( int $id ): int {
		if ( $id && ! wp_attachment_is_image( $id ) ) {
			throw ActionException::invalid_input( array( 'photo_id' => esc_html__( 'This picture does not exist any more.', 'pressylo' ) ) );
		}
		return $id;
	}

	/**
	 * A desk of the newsroom.
	 *
	 * @param int $id  Its id. 0 for none.
	 * @param int $old The former one. It may be deleted by now.
	 * @throws ActionException When there is no such desk.
	 */
	private function read_desk( int $id, int $old ): int {
		if ( $id && $id !== $old && ! $this->desks->find( $id, AccessScope::everything() ) ) {
			throw ActionException::invalid_input( array( 'desk_id' => esc_html__( 'This desk does not exist any more.', 'pressylo' ) ) );
		}
		return $id;
	}

	/**
	 * Links that lead where they say.
	 *
	 * @param array<string, string> $links From the input.
	 * @return array<string, string>
	 * @throws ActionException When one is wrong.
	 */
	private static function read_links( array $links ): array {
		$checked = array();
		foreach ( array_filter( array_map( trim( ... ), $links ) ) as $place => $link ) {
			$clean = 'email' === $place ? sanitize_email( $link ) : sanitize_url( $link, array( 'https', 'http' ) );
			if ( '' === $clean || ( 'email' !== $place && ! wp_http_validate_url( $clean ) ) ) {
				throw ActionException::invalid_input( array( esc_html( "links.{$place}" ) => esc_html__( 'Please check this address.', 'pressylo' ) ) );
			}
			$checked[ $place ] = $clean;
		}
		return $checked;
	}
}
