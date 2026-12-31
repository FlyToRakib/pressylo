<?php
/**
 * Rules of newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use DateTimeImmutable;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Jobs\WeekPlan;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a newsletter is about, and when it comes.
 */
final class Newsletters {

	public const DESIGNS = array( 'pictures', 'headlines' );
	public const SOURCES = array( 'newest', 'most_read' );

	/**
	 * More confuses readers.
	 */
	private const MOST = 30;

	/**
	 * What is needed.
	 *
	 * @param NewsletterRepository $newsletters All newsletters.
	 * @param SubscriberRepository $people      Who gets them.
	 */
	public function __construct(
		private readonly NewsletterRepository $newsletters,
		private readonly SubscriberRepository $people,
	) {
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'         => InputFields::text( 120, 1 ),
			'description'  => InputFields::text( 300 ),
			'design'       => array( 'default' => 'pictures' ) + InputFields::choice( self::DESIGNS ),
			// Off: issues are made only by people.
			'is_scheduled' => array( 'default' => false ) + InputFields::flag(),
			'schedule'     => array( 'default' => array() ) + WeekPlan::get_schema(),
			'fill_rule'    => array( 'default' => array() ) + InputFields::describe(
				array(
					'source'      => array( 'default' => 'newest' ) + InputFields::choice( self::SOURCES ),
					'section_ids' => InputFields::ids( 50 ),
					'count'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => NewsletterIssues::MOST_ARTICLES,
						'default' => 8,
					),
				),
				array()
			),
			// On: an issue goes out without a person looking at it.
			'is_automatic' => array( 'default' => false ) + InputFields::flag(),
			'counts_opens' => array( 'default' => false ) + InputFields::flag(),
			'is_active'    => array( 'default' => true ) + InputFields::flag(),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'id'      => array( 'type' => 'integer' ),
			'version' => array( 'type' => 'integer' ),
		) + self::get_input_fields() + array(
			'next_issue_at'    => array( 'type' => 'string' ),
			'subscriber_count' => array( 'type' => 'integer' ),
		);
	}

	/**
	 * All of them.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function get_all(): array {
		$counts = $this->people->count_by_newsletter( true );
		return array_map( static fn( array $row ): array => self::describe( $row, $counts[ $row['id'] ] ?? 0 ), $this->newsletters->find_all() );
	}

	/**
	 * One of them.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function get( int $id ): array {
		return self::describe( $this->find( $id ), $this->people->count_by_newsletter()[ $id ] ?? 0 );
	}

	/**
	 * Its row.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->newsletters->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * A newsletter for people and programs.
	 *
	 * @param array<string, mixed> $row   The newsletter.
	 * @param int                  $count How many people get it.
	 * @return array<string, mixed>
	 */
	private static function describe( array $row, int $count ): array {
		return array(
			'id'               => $row['id'],
			'version'          => $row['lock_version'],
			'name'             => $row['name'],
			'description'      => $row['description'],
			'design'           => $row['design'],
			'is_scheduled'     => $row['is_scheduled'],
			'schedule'         => WeekPlan::complete( $row['schedule'] ),
			'fill_rule'        => $row['fill_rule'] + array(
				'source'      => 'newest',
				'section_ids' => array(),
				'count'       => 8,
			),
			'is_automatic'     => $row['is_automatic'],
			'counts_opens'     => $row['counts_opens'],
			'is_active'        => $row['is_active'],
			'next_issue_at'    => Moment::format( $row['next_issue_at'] ),
			'subscriber_count' => $count,
		);
	}

	/**
	 * Saves one.
	 *
	 * @param array<string, mixed>|null $old     What it was.
	 * @param array<string, mixed>      $input   See get_input_fields().
	 * @param int                       $version Version that was read.
	 * @param int                       $user_id Who saves it.
	 * @return array<string, mixed>
	 * @throws ActionException When there are too many.
	 */
	public function save( ?array $old, array $input, int $version, int $user_id ): array {
		$input         = array_intersect_key( $input, self::get_input_fields() );
		$input['name'] = sanitize_text_field( $input['name'] );
		if ( '' === $input['name'] ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		$input['description']   = sanitize_text_field( $input['description'] );
		$input['next_issue_at'] = $input['is_active'] && $input['is_scheduled'] ? WeekPlan::find_next( $input['schedule'], new DateTimeImmutable( 'now', wp_timezone() ) ) : null;
		if ( $old ) {
			$this->newsletters->update( $old['id'], $input, $version );
			return $this->get( $old['id'] );
		}
		if ( count( $this->newsletters->find_all() ) >= self::MOST ) {
			/* translators: %d: a number. */
			throw new ActionException( 'too_many_newsletters', esc_html( sprintf( __( 'There can be at most %d newsletters.', 'pressylo' ), self::MOST ) ), 409 );
		}
		return $this->get( $this->newsletters->insert( $input + array( 'slug' => $this->create_slug( $input['name'] ) ), $user_id ) );
	}

	/**
	 * A free last part of the address.
	 *
	 * @param string $name Name of the newsletter.
	 */
	private function create_slug( string $name ): string {
		$base = mb_substr( sanitize_title( $name ), 0, 60 );
		// Other letters would be long codes in an address.
		$base   = '' === $base || str_contains( $base, '%' ) ? 'newsletter' : $base;
		$slug   = $base;
		$number = 2;
		while ( in_array( $slug, array( 'confirm', 'leave' ), true ) || $this->newsletters->find_by_slug( $slug ) ) {
			$slug = "{$base}-{$number}";
			++$number;
		}
		return $slug;
	}
}
