<?php
/**
 * People who work together on articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Articles\AddArticleDetailsJob;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_User;

/**
 * For the tests of the workflow, assignments and corrections.
 */
abstract class NewsroomTestCase extends IntegrationTestCase {

	/**
	 * Writes.
	 *
	 * @var WP_User
	 */
	protected WP_User $reporter;

	/**
	 * May do everything with articles.
	 *
	 * @var WP_User
	 */
	protected WP_User $editor;

	/**
	 * A section made for the test.
	 *
	 * @var int
	 */
	protected int $section_id;

	protected function setUp(): void {
		parent::setUp();
		AddArticleDetailsJob::remember_finished();
		$this->reporter   = $this->create_person( 'reporter' );
		$this->editor     = $this->create_person( 'editor_in_chief' );
		$this->section_id = self::create_section( 'City' );
	}

	/**
	 * Signs in somebody who may do everything of a role, but only in one section.
	 */
	protected function open_limited_session( int $section_id, string $role = 'editor_in_chief' ): WP_User {
		$user = $this->create_person( $role );
		self::get( RoleAssignmentRepository::class )->save( $user, array( new RoleAssignment( $role, ScopeType::Section, array( $section_id ) ) ) );
		$user = get_userdata( $user->ID );
		self::assertInstanceOf( WP_User::class, $user );
		$this->open_session( $user );
		return $user;
	}

	protected function create_other_section(): int {
		return self::create_section( 'Sport' );
	}

	private static function create_section( string $name ): int {
		global $wpdb;
		$term = wp_insert_term( $name . ' ' . bin2hex( random_bytes( 3 ) ), 'category' );
		self::assertIsArray( $term, is_wp_error( $term ) ? $term->get_error_code() . ': ' . $wpdb->last_error : '' );
		return (int) $term['term_id'];
	}

	protected function write( array $input = array() ): array {
		return $this->run_action(
			'articles.create_article',
			$input + array(
				'headline'        => 'New bridge opens',
				'content'         => '<!-- wp:paragraph --><p>It is ready.</p><!-- /wp:paragraph -->',
				'main_section_id' => $this->section_id,
			)
		);
	}

	/**
	 * Writes an article as the editor and publishes it.
	 */
	protected function publish( array $input = array() ): int {
		$this->open_session( $this->editor );
		$id = $this->write( $input )['id'];
		$this->act( 'articles.publish_article', $id );
		return $id;
	}

	protected function read( int $article_id ): array {
		return $this->run_action( 'articles.get_article', array( 'article_id' => $article_id ) );
	}

	/**
	 * Runs an action for the present version of an article.
	 */
	protected function act( string $name, int $article_id, array $input = array() ): array {
		return $this->run_action( $name, $input + $this->refer( $article_id ) );
	}

	protected function refer( int $article_id ): array {
		return array(
			'article_id' => $article_id,
			'version'    => $this->read( $article_id )['version'],
		);
	}

	/**
	 * Types of the open messages of a person.
	 */
	protected static function list_messages( WP_User $user ): array {
		$rows = array_filter( self::read_rows( 'notifications' ), static fn( array $row ): bool => (int) $row['user_id'] === $user->ID && null === $row['closed_at'] );
		return array_values( array_column( $rows, 'type' ) );
	}

	/**
	 * What waits for the person who is signed in, by group.
	 */
	protected function read_inbox(): array {
		$groups = $this->run_action( 'workflow.list_inbox_items' )['groups'];
		return array_map( static fn( array $items ): array => array_column( $items, 'record_id' ), array_column( $groups, 'items', 'key' ) );
	}
}
