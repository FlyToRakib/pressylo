<?php
/**
 * Tests of sections, topics and desks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Modules\Taxonomy\TopicNumbers;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * No article is ever left without a section.
 */
final class TaxonomyTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
	}

	private static function create_article( int $section_id, int ...$topic_ids ): int {
		$id = wp_insert_post(
			array(
				'post_title'    => 'Test article',
				'post_status'   => 'publish',
				'post_category' => array( $section_id ),
			)
		);
		self::assertIsInt( $id );
		wp_set_object_terms( $id, $topic_ids, Terms::TOPIC );
		return $id;
	}

	private static function create_name(): string {
		return 'Name ' . bin2hex( random_bytes( 4 ) );
	}

	public function test_a_section_has_a_place_in_the_tree(): void {
		$parent = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() . ' & more' ) );
		$child  = $this->run_action(
			'taxonomy.create_section',
			array(
				'name'      => self::create_name(),
				'parent_id' => $parent['id'],
			)
		);
		self::assertStringEndsWith( '& more', $parent['name'] );
		self::assertSame( $parent['id'], $child['parent_id'] );
		$error = $this->run_refused(
			'taxonomy.update_section',
			array(
				'section_id' => $parent['id'],
				'parent_id'  => $child['id'],
			)
		);
		self::assertArrayHasKey( 'parent_id', $error->details['field_errors'] );
		$items = array_column( $this->run_action( 'taxonomy.list_sections' )['items'], null, 'id' );
		self::assertSame( $child, $items[ $child['id'] ] );
	}

	public function test_a_large_section_is_counted_in_the_background(): void {
		global $wpdb;
		$id = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() ) )['id'];
		self::create_article( $id );
		self::assertSame( 1, get_term( $id )->count );
		$wpdb->update( $wpdb->term_taxonomy, array( 'count' => 20000 ), array( 'term_id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- As if there were so many articles.
		self::create_article( $id );
		clean_term_cache( $id );
		self::assertSame( 20000, get_term( $id )->count );
		$this->run_jobs();
		self::assertSame( 2, get_term( $id )->count );
	}

	public function test_articles_of_a_deleted_section_move(): void {
		$old      = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() ) )['id'];
		$new      = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() ) )['id'];
		$articles = array( self::create_article( $old ), self::create_article( $old ) );
		$this->run_action(
			'taxonomy.delete_section',
			array(
				'section_id'     => $old,
				'replacement_id' => $new,
			)
		);
		self::assertSame( 'is_being_removed', $this->run_refused( 'taxonomy.update_section', array( 'section_id' => $old ) )->error_code );
		$this->run_jobs();
		self::assertNull( term_exists( $old, Terms::SECTION ) );
		foreach ( $articles as $id ) {
			self::assertSame( array( $new ), wp_get_post_categories( $id ) );
		}
		self::assertSame( 2, get_term( $new )->count );
	}

	public function test_the_default_section_stays(): void {
		$other = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() ) )['id'];
		$error = $this->run_refused(
			'taxonomy.delete_section',
			array(
				'section_id'     => (int) get_option( 'default_category' ),
				'replacement_id' => $other,
			)
		);
		self::assertSame( 'default_section', $error->error_code );
	}

	public function test_topics_are_found_and_merged(): void {
		$name    = self::create_name();
		$first   = $this->run_action( 'taxonomy.create_topic', array( 'name' => "$name one" ) )['id'];
		$second  = $this->run_action( 'taxonomy.create_topic', array( 'name' => "$name two" ) )['id'];
		$section = (int) get_option( 'default_category' );
		$both    = self::create_article( $section, $first, $second );
		$one     = self::create_article( $section, $first );
		self::assertCount( 2, $this->run_action( 'taxonomy.list_topics', array( 'filter' => array( 'search' => $name ) ) )['items'] );
		$this->run_action(
			'taxonomy.merge_topics',
			array(
				'topic_ids'      => array( $first ),
				'replacement_id' => $second,
			)
		);
		$this->run_jobs();
		foreach ( array( $both, $one ) as $id ) {
			self::assertSame( array( $second ), wp_get_object_terms( $id, Terms::TOPIC, array( 'fields' => 'ids' ) ) );
		}
		$this->run_action( 'taxonomy.delete_topic', array( 'topic_id' => $second ) );
		$this->run_jobs();
		self::assertSame( array(), wp_get_object_terms( $one, Terms::TOPIC, array( 'fields' => 'ids' ) ) );
	}

	public function test_a_desk_has_people_and_sections(): void {
		$lead    = get_current_user_id();
		$section = $this->run_action( 'taxonomy.create_section', array( 'name' => self::create_name() ) )['id'];
		$desk    = $this->run_action(
			'taxonomy.create_desk',
			array(
				'name'         => 'Night desk',
				'lead_user_id' => $lead,
				'section_ids'  => array( $section ),
			)
		);
		self::assertSame( array( $lead ), array_column( $desk['members'], 'id' ) );
		self::assertSame( array( $desk ), $this->run_action( 'taxonomy.list_desks' )['items'] );
		$error = $this->run_refused(
			'taxonomy.update_desk',
			array(
				'desk_id'    => $desk['id'],
				'version'    => $desk['version'],
				'name'       => 'Night desk',
				'member_ids' => array( 999999 ),
			)
		);
		self::assertArrayHasKey( 'member_ids', $error->details['field_errors'] );
		$this->run_action( 'taxonomy.delete_desk', array( 'desk_id' => $desk['id'] ) );
		self::assertSame( array(), self::read_rows( 'desk_members' ) );
	}

	public function test_a_reporter_makes_topics_but_no_sections(): void {
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertGreaterThan( 0, $this->run_action( 'taxonomy.create_topic', array( 'name' => self::create_name() ) )['id'] );
		self::assertSame( 'permission_denied', $this->run_refused( 'taxonomy.create_section', array( 'name' => self::create_name() ) )->error_code );
	}

	public function test_topics_without_articles_are_counted(): void {
		$before = self::get( TopicNumbers::class )->count();
		$name   = self::create_name();
		$this->run_action( 'taxonomy.create_topic', array( 'name' => "$name empty" ) );
		$used = $this->run_action( 'taxonomy.create_topic', array( 'name' => "$name used" ) )['id'];
		self::create_article( (int) get_option( 'default_category' ), $used );
		self::assertSame(
			array(
				'all_count'   => $before['all_count'] + 2,
				'empty_count' => $before['empty_count'] + 1,
				'small_count' => $before['small_count'] + 1,
			),
			self::get( TopicNumbers::class )->count()
		);
	}
}
