<?php
/**
 * Tests of authors and bylines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Authors\AuthorProfiles;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * An article never loses its author.
 */
final class AuthorsTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
	}

	private function create_guest( string $name ): array {
		return $this->run_action( 'authors.create_author_profile', array( 'display_name' => $name ) );
	}

	private static function sign( int $article_id, int ...$profile_ids ): void {
		self::get( ArticleBylineRepository::class )->save(
			$article_id,
			array_map(
				static fn( int $id ): array => array(
					'author_profile_id' => $id,
					'credit_role'       => 'reporter',
				),
				array_values( $profile_ids )
			)
		);
	}

	public function test_two_guests_with_the_same_name_have_their_own_address(): void {
		$first  = $this->create_guest( 'Rina Das' );
		$second = $this->create_guest( 'Rina Das' );
		self::assertSame( array( 'rina-das', 'rina-das-2' ), array( $first['slug'], $second['slug'] ) );
		$error = $this->run_refused(
			'authors.update_author_profile',
			array(
				'author_profile_id' => $second['id'],
				'version'           => $second['version'],
				'slug'              => 'rina-das',
			)
		);
		self::assertArrayHasKey( 'slug', $error->details['field_errors'] );
	}

	public function test_an_author_belongs_to_a_desk(): void {
		$desk   = $this->run_action( 'taxonomy.create_desk', array( 'name' => 'Sport' ) );
		$author = $this->run_action(
			'authors.create_author_profile',
			array(
				'display_name' => 'Rina Das',
				'desk_id'      => $desk['id'],
			)
		);
		self::assertSame( $desk['id'], $author['desk_id'] );
		self::assertSame( 'Sport', self::get( PublicAuthors::class )->find( $author['id'] )['desk'] );
		self::assertArrayHasKey(
			'desk_id',
			$this->run_refused(
				'authors.create_author_profile',
				array(
					'display_name' => 'Karim',
					'desk_id'      => 999999,
				)
			)->details['field_errors']
		);
	}

	public function test_a_wrong_link_is_refused(): void {
		$error = $this->run_refused(
			'authors.create_author_profile',
			array(
				'display_name' => 'Rina Das',
				'links'        => array( 'website' => 'javascript:alert(1)' ),
			)
		);
		self::assertArrayHasKey( 'links.website', $error->details['field_errors'] );
	}

	public function test_merged_profiles_keep_all_articles(): void {
		$old = $this->create_guest( 'R. Das' );
		$new = $this->create_guest( 'Rina Das' );
		self::sign( 11, $old['id'] );
		self::sign( 12, $old['id'], $new['id'] );
		$merged = $this->run_action(
			'authors.merge_author_profiles',
			array(
				'author_profile_ids' => array( $old['id'] ),
				'replacement_id'     => $new['id'],
			)
		);
		self::assertSame( 2, $merged['article_count'] );
		self::assertCount( 1, self::read_rows( 'author_profiles' ) );
		self::assertCount( 2, self::read_rows( 'article_bylines' ) );
	}

	public function test_a_reporter_changes_only_the_own_profile(): void {
		$guest = $this->create_guest( 'Rina Das' );
		$user  = $this->create_person( 'reporter' );
		$this->open_session( $user );
		$id  = self::get( AuthorProfiles::class )->get_id_for_user( $user->ID );
		$own = $this->run_action(
			'authors.update_author_profile',
			array(
				'author_profile_id' => $id,
				'version'           => 1,
				'job_title'         => 'Reporter',
			)
		);
		self::assertSame( array( 'Mira Sen', 'Reporter' ), array( $own['display_name'], $own['job_title'] ) );
		$error = $this->run_refused(
			'authors.update_author_profile',
			array(
				'author_profile_id' => $guest['id'],
				'version'           => $guest['version'],
				'job_title'         => 'Reporter',
			)
		);
		self::assertSame( 'permission_denied', $error->error_code );
	}
}
