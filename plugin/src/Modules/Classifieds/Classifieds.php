<?php
/**
 * Rules for notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Privacy\PersonalData;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks, saves, describes and ends them.
 */
final class Classifieds {

	private const DAYS     = 30;
	private const MOST_DAY = 500;

	/**
	 * What is needed.
	 *
	 * @param ClassifiedRepository $rows  The notices.
	 * @param PublicPages          $pages Addresses.
	 */
	public function __construct(
		private readonly ClassifiedRepository $rows,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * A notice.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->rows->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * What anybody can write.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_text_fields(): array {
		return array(
			'category'   => ClassifiedCategory::get_schema(),
			'title'      => InputFields::text( 160, 1 ),
			'body'       => InputFields::text( 5000, 1 ),
			'contact'    => InputFields::text( 500, 1 ),
			'price_text' => array_diff_key( InputFields::text( 80 ), array( 'default' => true ) ),
		);
	}

	/**
	 * What people of the newspaper fill in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return self::get_text_fields() + array(
			'starts_on' => InputFields::day(),
			'ends_on'   => InputFields::day(),
		);
	}

	/**
	 * Checks and saves a new notice.
	 *
	 * @param array<string, mixed> $input   Fields of get_input_fields().
	 * @param string               $status  Its first state.
	 * @param int                  $user_id Who writes it. 0 for a reader.
	 * @return array<string, mixed> The notice.
	 */
	public function add( array $input, string $status, int $user_id ): array {
		$today  = (string) wp_date( 'Y-m-d' );
		$values = self::read(
			$input + array(
				'price_text' => '',
				'starts_on'  => $today,
			) + array( 'ends_on' => (string) wp_date( 'Y-m-d', time() + self::DAYS * DAY_IN_SECONDS ) )
		);
		return $this->find( $this->rows->insert( array( 'status' => $status ) + $values, $user_id ) );
	}

	/**
	 * Saves changes of a notice. What was not sent stays as it is.
	 *
	 * @param array<string, mixed> $row     The notice.
	 * @param array<string, mixed> $input   Fields of get_input_fields().
	 * @param int                  $version What the person has seen.
	 * @return array<string, mixed> The notice.
	 */
	public function change( array $row, array $input, int $version ): array {
		$this->rows->update( $row['id'], self::read( array_intersect_key( $input, self::get_input_fields() ) + array_intersect_key( $row, self::get_input_fields() ) ), $version );
		return $this->find( $row['id'] );
	}

	/**
	 * Puts a notice on the website.
	 *
	 * @param array<string, mixed> $row     The notice.
	 * @param int                  $version What the person has seen.
	 * @return array<string, mixed> The notice.
	 * @throws ActionException When its last day is over.
	 */
	public function publish( array $row, int $version ): array {
		if ( $row['ends_on'] < (string) wp_date( 'Y-m-d' ) ) {
			throw ActionException::invalid_input( array( 'ends_on' => esc_html__( 'The last day is over. Please choose a later one.', 'pressylo' ) ) );
		}
		$this->rows->update( $row['id'], array( 'status' => ClassifiedRepository::PUBLISHED ), $version );
		return $this->find( $row['id'] );
	}

	/**
	 * Takes a notice off the website, or declines it. Its contact data goes away.
	 *
	 * @param array<string, mixed> $row     The notice.
	 * @param int                  $version What the person has seen.
	 * @return array<string, mixed> The notice.
	 */
	public function end( array $row, int $version ): array {
		$this->rows->update(
			$row['id'],
			array(
				'status'  => ClassifiedRepository::ENDED,
				'contact' => '',
			),
			$version
		);
		return $this->find( $row['id'] );
	}

	/**
	 * Notes a change. Contact data stays out of the log.
	 *
	 * @param array<string, mixed> $before  The notice before. Empty for a new one.
	 * @param array<string, mixed> $after   The notice now.
	 * @param ActionContext        $context Who did it.
	 */
	public function report( array $before, array $after, ActionContext $context ): void {
		$fields = array_flip( array( 'category', 'title', 'price_text', 'status', 'starts_on', 'ends_on' ) );
		$context->record_change( RecordChange::create( 'classified', $after['id'], $after['title'], array_intersect_key( $before, $fields ), array_intersect_key( $after, $fields ) ) );
		if ( ClassifiedRepository::PUBLISHED === $after['status'] || ClassifiedRepository::PUBLISHED === ( $before['status'] ?? '' ) ) {
			$context->raise_event( ...self::describe_event( $after, $this->get_url( $after ) ) );
		}
	}

	/**
	 * Ends what is over and tells caches about what begins today.
	 */
	public function run_day(): void {
		foreach ( $this->rows->find_changing( (string) wp_date( 'Y-m-d' ), self::MOST_DAY ) as $row ) {
			$row     = $row['ends_on'] < (string) wp_date( 'Y-m-d' ) ? $this->end( $row, $row['lock_version'] ) : $row;
			$event   = self::describe_event( $row, $this->get_url( $row ) );
			$event[] = Actor::for_system();
			Events::send( ...$event );
		}
	}

	/**
	 * Notices with an email address in their contact data.
	 *
	 * @param string $email The address.
	 * @return list<array{id: int, data: array<string, string>}>
	 */
	public function find_personal_data( string $email ): array {
		$found = array();
		foreach ( $this->rows->find_by_contact( trim( $email ) ) as $row ) {
			if ( PersonalData::has_address( $row['contact'], $email ) ) {
				$found[] = array(
					'id'   => $row['id'],
					'data' => array(
						__( 'Date', 'pressylo' )    => $row['created_at'],
						__( 'Title', 'pressylo' )   => $row['title'],
						__( 'Text', 'pressylo' )    => $row['body'],
						__( 'Price', 'pressylo' )   => $row['price_text'],
						__( 'Contact', 'pressylo' ) => $row['contact'],
					),
				);
			}
		}
		return $found;
	}

	/**
	 * Deletes a notice, because its writer wants to be forgotten.
	 *
	 * @param int $id Its id.
	 */
	public function forget( int $id ): void {
		$row   = $this->find( $id );
		$event = self::describe_event( array( 'status' => ClassifiedRepository::ENDED ) + $row, $this->get_url( $row ) );
		$this->rows->delete( $id );
		$event[] = Actor::for_system();
		Events::send( ...$event );
	}

	/**
	 * Notices for a list.
	 *
	 * @param int    $limit    Most of them.
	 * @param int    $offset   How many are left out.
	 * @param string $category Only of this kind. Empty for all.
	 * @return list<array<string, mixed>>
	 */
	public function find_public( int $limit, int $offset = 0, string $category = '' ): array {
		return array_map( $this->describe_for_readers( ... ), $this->rows->find_public( (string) wp_date( 'Y-m-d' ), $limit, $offset, $category ) );
	}

	/**
	 * One notice, if readers may see it today.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>|null
	 */
	public function find_one_public( int $id ): ?array {
		$row   = $this->rows->find( $id, AccessScope::everything() );
		$today = (string) wp_date( 'Y-m-d' );
		return $row && ClassifiedRepository::PUBLISHED === $row['status'] && $row['starts_on'] <= $today && $row['ends_on'] >= $today ? $this->describe_for_readers( $row ) : null;
	}

	/**
	 * Address of a notice.
	 *
	 * @param array<string, mixed> $row The notice.
	 */
	public function get_url( array $row ): string {
		return $this->pages->get_url( 'classifieds', (string) $row['id'] );
	}

	/**
	 * Kinds with their addresses.
	 *
	 * @return list<array{key: string, label: string, url: string}>
	 */
	public function list_categories(): array {
		return array_map(
			fn( ClassifiedCategory $category ): array => array(
				'key'   => $category->value,
				'label' => $category->get_label(),
				'url'   => $this->pages->get_url( 'classifieds', $category->value ),
			),
			ClassifiedCategory::cases()
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'         => array( 'type' => 'integer' ),
			'version'    => array( 'type' => 'integer' ),
			'category'   => ClassifiedCategory::get_schema(),
			'title'      => $text,
			'body'       => $text,
			'contact'    => $text,
			'price_text' => $text,
			'status'     => InputFields::choice( ClassifiedRepository::STATES ),
			'starts_on'  => $text,
			'ends_on'    => $text,
			'is_sent_in' => InputFields::flag(),
			'url'        => $text,
			'created_at' => $text,
		);
	}

	/**
	 * A notice for people of the newspaper.
	 *
	 * @param array<string, mixed> $row The notice.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		return array(
			'id'         => $row['id'],
			'version'    => $row['lock_version'],
			'category'   => $row['category'],
			'title'      => $row['title'],
			'body'       => $row['body'],
			'contact'    => $row['contact'],
			'price_text' => $row['price_text'],
			'status'     => $row['status'],
			'starts_on'  => $row['starts_on'],
			'ends_on'    => $row['ends_on'],
			'is_sent_in' => 0 === $row['created_by'],
			'url'        => $this->get_url( $row ),
			'created_at' => $row['created_at'],
		);
	}

	/**
	 * A notice for readers.
	 *
	 * @param array<string, mixed> $row The notice.
	 * @return array<string, mixed>
	 */
	private function describe_for_readers( array $row ): array {
		return array(
			'id'             => $row['id'],
			'title'          => $row['title'],
			'text'           => $row['body'],
			'contact'        => $row['contact'],
			'price'          => $row['price_text'],
			'category'       => $row['category'],
			'category_label' => ClassifiedCategory::from( $row['category'] )->get_label(),
			'starts_on'      => $row['starts_on'],
			'ends_on'        => $row['ends_on'],
			'url'            => $this->get_url( $row ),
		);
	}

	/**
	 * What caches and others are told.
	 *
	 * @param array<string, mixed> $row The notice.
	 * @param string               $url Its address.
	 * @return array{string, array<string, mixed>}
	 */
	private static function describe_event( array $row, string $url ): array {
		return array(
			ClassifiedRepository::ENDED === $row['status'] ? 'classified_ended' : 'classified_published',
			array(
				'classified_id' => $row['id'],
				'url'           => $url,
			),
		);
	}

	/**
	 * Checks what somebody wrote.
	 *
	 * @param array<string, mixed> $values All fields of get_input_fields().
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	private static function read( array $values ): array {
		$errors = array();
		foreach ( array( 'title', 'body', 'contact', 'price_text' ) as $name ) {
			$values[ $name ] = trim( 'title' === $name || 'price_text' === $name ? sanitize_text_field( $values[ $name ] ) : sanitize_textarea_field( $values[ $name ] ) );
			if ( '' === $values[ $name ] && 'price_text' !== $name ) {
				$errors[ $name ] = esc_html__( 'Please write a few words.', 'pressylo' );
			}
		}
		if ( $values['ends_on'] < $values['starts_on'] ) {
			$errors['ends_on'] = esc_html__( 'The last day must come after the first.', 'pressylo' );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		return $values;
	}
}
