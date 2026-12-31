<?php
/**
 * Tests of special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Coverage\PublicCoverage;

/**
 * A package from the first draft to the archive.
 */
final class CoverageTest extends NewsroomTestCase {

	private function change( string $action, array $package, array $more = array() ): array {
		return $this->run_action(
			"coverage.{$action}",
			array(
				'coverage_id' => $package['id'],
				'version'     => $package['version'],
			) + $more
		);
	}

	public function test_a_package_is_prepared_published_and_archived(): void {
		$first   = $this->publish( array( 'headline' => 'Who may vote' ) );
		$second  = $this->publish( array( 'headline' => 'Where to vote' ) );
		$package = $this->run_action( 'coverage.create_coverage_package', array( 'title' => 'Election' ) );
		$package = $this->change( 'update_coverage_package', $package, array( 'article_ids' => array( $second, $first ) ) );
		self::assertSame( array( $second, $first ), array_column( $package['articles'], 'id' ) );
		self::assertSame( array(), pressylo_get_coverage() );
		$input = array(
			'coverage_id' => $package['id'],
			'version'     => $package['version'],
		);
		self::assertSame( 'not_published', $this->run_refused( 'coverage.archive_coverage_package', $input )->error_code );
		$old     = $package['slug'];
		$package = $this->change( 'update_coverage_package', $package, array( 'slug' => 'secret-plan' ) );
		self::assertSame( array(), array_filter( self::read_rows( 'redirects' ), static fn( array $row ): bool => str_contains( implode( ' ', $row ), $old ) ), 'Nobody learns the address of a draft.' );

		$package = $this->change( 'publish_coverage_package', $package );
		self::assertSame( 'published', $package['status'] );
		self::assertSame( array( 'Election' ), array_column( pressylo_get_coverage(), 'title' ) );
		self::assertSame( array( $second, $first ), self::get( PublicCoverage::class )->find( $package['slug'] )['articles'] );
		self::assertSame( array( $second, $first ), pressylo_get_article_series( $first )['articles'] );

		$this->act( 'articles.unpublish_article', $second );
		self::assertSame( array( $first ), self::get( PublicCoverage::class )->find( $package['slug'] )['articles'] );

		$package = $this->change( 'archive_coverage_package', $package );
		self::assertSame( 'archived', $package['status'] );
	}

	public function test_a_package_has_a_timeline(): void {
		$this->open_session( $this->editor );
		$package = $this->run_action( 'coverage.create_coverage_package', array( 'title' => 'Election' ) );
		self::assertSame( array(), $package['timeline'] );
		$moment  = array(
			'moment' => '12 January',
			'text'   => 'The date is known.',
		);
		$package = $this->change( 'publish_coverage_package', $this->change( 'update_coverage_package', $package, array( 'timeline' => array( $moment ) ) ) );
		self::assertSame( array( $moment ), $package['timeline'] );
		self::assertSame( array( $moment ), self::get( PublicCoverage::class )->find( $package['slug'] )['timeline'] );
	}

	public function test_an_article_chooses_its_packages(): void {
		$first  = $this->publish( array( 'headline' => 'Who may vote' ) );
		$second = $this->publish( array( 'headline' => 'Where to vote' ) );
		$old    = $this->change( 'update_coverage_package', $this->run_action( 'coverage.create_coverage_package', array( 'title' => 'Election' ) ), array( 'article_ids' => array( $first ) ) );
		$new    = $this->run_action( 'coverage.create_coverage_package', array( 'title' => 'Budget' ) );
		$choose = fn( int ...$ids ): array => $this->run_action(
			'coverage.update_article_coverage',
			array(
				'article_id'   => $second,
				'coverage_ids' => array_values( $ids ),
			)
		)['packages'];
		self::assertCount( 2, $choose( $old['id'], $new['id'] ) );
		self::assertSame( array( $second, $first ), array_column( $this->run_action( 'coverage.get_coverage_package', array( 'coverage_id' => $old['id'] ) )['articles'], 'id' ) );
		self::assertSame( array( 'Budget' ), array_column( $choose( $new['id'] ), 'title' ) );
		self::assertSame( array( $first ), array_column( $this->run_action( 'coverage.get_coverage_package', array( 'coverage_id' => $old['id'] ) )['articles'], 'id' ) );
	}

	public function test_packages_are_found_by_their_name(): void {
		$this->open_session( $this->editor );
		foreach ( array( 'Election', 'World Cup' ) as $title ) {
			$this->run_action( 'coverage.create_coverage_package', array( 'title' => $title ) );
		}
		$found = $this->run_action( 'coverage.list_coverage_packages', array( 'filter' => array( 'search' => 'Elec' ) ) );
		self::assertSame( array( 'Election' ), array_column( $found['items'], 'title' ) );
	}

	public function test_search_engines_learn_only_about_full_packages(): void {
		$this->open_session( $this->editor );
		foreach ( array(
			'Election'  => 3,
			'World Cup' => 1,
		) as $title => $count ) {
			$ids     = array_map( fn( int $number ): int => $this->publish( array( 'headline' => "{$title} {$number}" ) ), range( 1, $count ) );
			$package = $this->run_action( 'coverage.create_coverage_package', array( 'title' => $title ) );
			$this->change( 'publish_coverage_package', $this->change( 'update_coverage_package', $package, array( 'article_ids' => $ids ) ) );
		}
		$addresses = self::get( PublicCoverage::class )->list_addresses();
		self::assertCount( 1, $addresses );
		self::assertStringContainsString( 'election', $addresses[0] );
	}

	public function test_a_reporter_makes_no_package(): void {
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'coverage.create_coverage_package', array( 'title' => 'Election' ) )->error_code );
	}

	public function test_a_package_shows_no_headline_of_another_section(): void {
		$this->open_session( $this->editor );
		$secret  = $this->write( array( 'headline' => 'A secret plan' ) )['id'];
		$public  = $this->publish( array( 'headline' => 'Who may vote' ) );
		$package = $this->run_action(
			'coverage.create_coverage_package',
			array(
				'title'       => 'Election',
				'article_ids' => array( $secret, $public ),
			)
		);
		$this->open_limited_session( $this->create_other_section() );
		$seen = $this->run_action( 'coverage.get_coverage_package', array( 'coverage_id' => $package['id'] ) );
		self::assertSame( array( '', 'Who may vote' ), array_column( $seen['articles'], 'headline' ) );
		$refused = $this->run_refused(
			'coverage.create_coverage_package',
			array(
				'title'       => 'Mine',
				'article_ids' => array( $secret ),
			)
		);
		self::assertSame( array( 'article_ids' ), array_keys( $refused->details['field_errors'] ) );
		// What was there already may stay.
		$seen = $this->change( 'update_coverage_package', $seen, array( 'article_ids' => array( $public, $secret ) ) );
		self::assertSame( array( $public, $secret ), array_column( $seen['articles'], 'id' ) );
	}
}
