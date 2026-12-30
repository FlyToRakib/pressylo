<?php
/**
 * Tests of taking over authors of another plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

/**
 * Data exactly as Co-Authors Plus and PublishPress Authors keep it.
 */
final class OldAuthorsTest extends NewsroomTestCase {

	protected function setUp(): void {
		parent::setUp();
		delete_option( 'pressylo_old_authors' );
		register_taxonomy( 'author', 'post', array( 'sort' => true ) );
		$this->open_session( $this->editor );
	}

	protected function tearDown(): void {
		foreach ( get_terms( array( 'taxonomy' => 'author', 'hide_empty' => false, 'fields' => 'ids' ) ) as $id ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
			wp_delete_term( $id, 'author' );
		}
		unregister_taxonomy( 'author' );
		delete_option( 'pressylo_old_authors' );
		parent::tearDown();
	}

	private function add_term( string $name, string $slug, int $article_id ): int {
		$id = (int) wp_insert_term( $name, 'author', array( 'slug' => $slug ) )['term_id'];
		wp_set_object_terms( $article_id, array( $id ), 'author', true );
		return $id;
	}

	private function read_names( int $article_id ): array {
		return array_column( $this->read( $article_id )['bylines'], 'display_name' );
	}

	public function test_guests_and_accounts_are_taken_over_in_their_order(): void {
		$first  = $this->publish();
		$second = $this->publish( array( 'headline' => 'Another one' ) );
		$chosen = $this->publish( array( 'headline' => 'With a byline of our own' ) );
		$photo  = self::create_picture( 'Mina' );
		$guest  = wp_insert_post(
			array(
				'post_type'   => 'guest-author',
				'post_name'   => 'cap-mina-old',
				'post_title'  => 'Mina',
				'post_status' => 'publish',
			)
		);
		update_post_meta( $guest, 'cap-display_name', 'Mina Old' );
		update_post_meta( $guest, 'cap-website', 'https://example.com/mina' );
		set_post_thumbnail( $guest, $photo );
		$this->add_term( 'mina-old', 'cap-mina-old', $first );
		$this->add_term( $this->reporter->user_login, "cap-{$this->reporter->user_nicename}", $first );
		$term = $this->add_term( 'Paul Press', 'paul-press', $second );
		update_term_meta( $term, 'user_url', 'https://example.com/paul' );
		wp_set_object_terms( $chosen, array( $term ), 'author' );
		$own = $this->run_action( 'authors.create_author_profile', array( 'display_name' => 'Chosen Here' ) );
		$this->act(
			'articles.update_article',
			$chosen,
			array(
				'bylines' => array(
					array(
						'author_profile_id' => $own['id'],
						'credit_role'       => 'reporter',
					),
				),
			)
		);

		$found = $this->run_action( 'authors.get_old_authors' );
		self::assertSame( array( 'none', 3, 3 ), array_values( $found ) );
		self::assertSame( 'running', $this->run_action( 'authors.take_over_old_authors' )['state'] );
		$this->run_jobs();
		self::assertSame( 'done', $this->run_action( 'authors.get_old_authors' )['state'] );

		self::assertSame( array( 'Mina Old', $this->reporter->display_name ), $this->read_names( $first ) );
		self::assertSame( array( 'Paul Press' ), $this->read_names( $second ) );
		self::assertSame( array( 'Chosen Here' ), $this->read_names( $chosen ) );
		$rows = array_column( self::read_rows( 'author_profiles' ), null, 'slug' );
		self::assertSame( $photo, (int) $rows['mina-old']['photo_id'] );
		self::assertStringContainsString( 'paul', $rows['paul-press']['links'] );
		self::assertSame( 'cap-mina-old', get_post( $guest )->post_name, 'The old data stays.' );
	}

	public function test_a_reporter_cannot_start_it(): void {
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'authors.take_over_old_authors' )->error_code );
	}
}
