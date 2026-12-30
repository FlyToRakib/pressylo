<?php
/**
 * Proof P7: every door of WordPress follows the rules of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_REST_Request;
use WP_User;

/**
 * Nobody publishes, changes or deletes on a side road what the Newsroom would
 * refuse.
 */
final class PublicationGuardTest extends IntegrationTestCase {

	/**
	 * Section of the section editor.
	 *
	 * @var int
	 */
	private int $own_section;

	/**
	 * A section that is not theirs.
	 *
	 * @var int
	 */
	private int $other_section;

	protected function setUp(): void {
		parent::setUp();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		$this->sign_in();
		$this->own_section   = (int) wp_insert_term( 'Sport ' . bin2hex( random_bytes( 3 ) ), 'category' )['term_id'];
		$this->other_section = (int) wp_insert_term( 'City ' . bin2hex( random_bytes( 3 ) ), 'category' )['term_id'];
	}

	private function write( int $section_id, string $status = 'draft', int $author_id = 0 ): int {
		$id = wp_insert_post(
			array(
				'post_title'    => 'Ferry returns',
				'post_content'  => 'The ferry sails again.',
				'post_status'   => $status,
				'post_category' => array( $section_id ),
				'post_author'   => $author_id ? $author_id : get_current_user_id(),
			)
		);
		self::assertIsInt( $id );
		return $id;
	}

	private function become_section_editor(): WP_User {
		$editor = $this->create_person( 'section_editor' );
		self::get( RoleAssignmentRepository::class )->save( $editor, array( new RoleAssignment( 'section_editor', ScopeType::Section, array( $this->own_section ) ) ) );
		$editor = get_userdata( $editor->ID );
		self::assertInstanceOf( WP_User::class, $editor );
		$this->open_session( $editor );
		return $editor;
	}

	/**
	 * All ways to publish a post without the Newsroom.
	 *
	 * @return array<string, callable(int): mixed>
	 */
	private static function list_doors(): array {
		return array(
			'other plugins and XML-RPC' => static fn( int $id ): mixed => wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			),
			'wp/v2'                     => static function ( int $id ): mixed {
				$request = new WP_REST_Request( 'POST', "/wp/v2/posts/{$id}" );
				$request->set_param( 'status', 'publish' );
				return rest_do_request( $request );
			},
			'edit screen, quick edit'   => static fn( int $id ): mixed => current_user_can( 'edit_post', $id ) ? edit_post(
				array(
					'post_ID'     => $id,
					'post_type'   => 'post',
					'post_status' => 'publish',
					'publish'     => 'Publish',
				)
			) : null,
			'bulk edit'                 => static fn( int $id ): mixed => bulk_edit_posts(
				array(
					'post'      => array( $id ),
					'post_type' => 'post',
					'_status'   => 'publish',
				)
			),
		);
	}

	public function test_a_reporter_publishes_through_no_door(): void {
		$reporter = $this->create_person( 'reporter' );
		$this->open_session( $reporter );
		foreach ( self::list_doors() as $door => $open ) {
			$id = $this->write( $this->own_section );
			self::assertSame( 'draft', get_post_status( $id ) );
			$open( $id );
			self::assertContains( get_post_status( $id ), array( 'draft', 'pending' ), $door );
		}
		self::assertSame( 'pending', get_post_status( $this->write( $this->own_section, 'publish' ) ), 'A new one.' );
		self::assertSame( 'pending', get_post_status( $this->write( $this->own_section, 'private' ) ), 'A private one.' );
	}

	public function test_a_section_editor_publishes_only_in_the_own_section(): void {
		$own   = array();
		$other = array();
		foreach ( self::list_doors() as $door => $open ) {
			$own[ $door ]   = $this->write( $this->own_section );
			$other[ $door ] = $this->write( $this->other_section );
		}
		$this->become_section_editor();
		foreach ( self::list_doors() as $door => $open ) {
			$open( $other[ $door ] );
			self::assertContains( get_post_status( $other[ $door ] ), array( 'draft', 'pending' ), $door );
			$open( $own[ $door ] );
			self::assertSame( 'publish', get_post_status( $own[ $door ] ), $door );
		}
	}

	public function test_rights_for_one_article(): void {
		$own    = $this->write( $this->own_section, 'publish' );
		$other  = $this->write( $this->other_section, 'publish' );
		$draft  = $this->write( $this->other_section );
		$editor = $this->become_section_editor();
		$rights = array( 'edit_post', 'delete_post', 'publish_post' );
		foreach ( $rights as $right ) {
			self::assertTrue( user_can( $editor, $right, $own ), $right );
			self::assertFalse( user_can( $editor, $right, $other ), $right );
		}
		self::assertTrue( user_can( $editor, 'read_post', $other ), 'Everybody reads what is public.' );
		self::assertFalse( user_can( $editor, 'read_post', $draft ) );
		self::assertFalse( wp_trash_post( $other ) );
		self::assertSame( 'publish', get_post_status( $other ) );
	}

	public function test_the_newsroom_agrees(): void {
		$id = $this->write( $this->other_section );
		$this->become_section_editor();
		self::assertSame( 'not_found', $this->run_refused( 'articles.get_article', array( 'article_id' => $id ) )->error_code );
		$own = $this->run_action(
			'articles.create_article',
			array(
				'headline'        => 'Cup final',
				'content'         => 'Tonight.',
				'main_section_id' => $this->own_section,
			)
		);
		self::assertSame(
			'publish',
			$this->run_action(
				'articles.publish_article',
				array(
					'article_id' => $own['id'],
					'version'    => $own['version'],
				)
			)['status']
		);
	}

	public function test_work_without_a_person_goes_on(): void {
		$id = $this->write( $this->own_section );
		$this->sign_out();
		wp_publish_post( $id );
		self::assertSame( 'publish', get_post_status( $id ) );
	}

	public function test_administrators_and_other_roles_are_as_before(): void {
		$id = $this->write( $this->other_section );
		$this->sign_in( 'editor' );
		self::assertTrue( current_user_can( 'edit_post', $id ) );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
		self::assertSame( 'publish', get_post_status( $id ) );
	}
}
