<?php
/**
 * Tests of the classifieds.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Classifieds\Classifieds;
use Pressylo\Modules\Classifieds\ClassifiedsPage;
use Pressylo\Platform\Forms\PublicForms;

/**
 * From a reader to the website and away again.
 */
final class ClassifiedsTest extends NewsroomTestCase {

	private const NOTICE = array(
		'category'   => 'jobs',
		'title'      => 'Baker wanted',
		'body'       => 'We bake at night.',
		'contact'    => 'baker@example.com',
		'price_text' => '1,200 a month',
	);

	private function submit( array $changes = array() ): int {
		$token = PublicForms::create_token( ClassifiedsPage::FORM );
		sleep( 2 );
		return $this->post( 'classifieds/submit-classified', $changes + self::NOTICE + array( 'form_token' => $token ) )[0];
	}

	private function act_on( string $action, array $notice, array $more = array() ): array {
		return $this->run_action(
			"classifieds.{$action}",
			array(
				'classified_id' => $notice['id'],
				'version'       => $notice['version'],
			) + $more
		);
	}

	private function find_newest(): array {
		return $this->run_action( 'classifieds.list_classifieds', array( 'limit' => 1 ) )['items'][0];
	}

	public function test_its_writer_can_be_forgotten(): void {
		$this->submit();
		$this->submit( array( 'contact' => 'not-baker@example.com' ) );
		$export = apply_filters( 'wp_privacy_personal_data_exporters', array() )['pressylo-classifieds']['callback'];
		$erase  = apply_filters( 'wp_privacy_personal_data_erasers', array() )['pressylo-classifieds']['callback'];
		self::assertCount( 1, $export( 'baker@example.com', 1 )['data'] );
		self::assertTrue( $erase( 'baker@example.com', 1 )['items_removed'] );
		self::assertSame( array(), $export( 'baker@example.com', 1 )['data'] );
		self::assertCount( 1, self::read_rows( 'classifieds' ) );
	}

	public function test_a_notice_of_a_reader_waits_until_somebody_approves_it(): void {
		$seller = $this->create_person( 'owner' );
		self::assertSame( 200, $this->submit() );
		$this->open_session( $seller );
		$notice = $this->find_newest();
		self::assertSame( 'waiting', $notice['status'] );
		self::assertTrue( $notice['is_sent_in'] );
		$page = self::get( ClassifiedsPage::class );
		self::assertNull( $page->open( (string) $notice['id'], 1 ) );
		self::assertNotEmpty( self::list_messages( $seller ) );

		$notice = $this->act_on( 'approve_classified', $notice );
		self::assertSame( 'Baker wanted', $page->open( (string) $notice['id'], 1 )->title );
		self::assertContains( $notice['id'], array_column( $page->open( 'jobs', 1 )->data['notices'], 'id' ) );
		self::assertNotContains( $notice['id'], array_column( $page->open( 'property', 1 )->data['notices'], 'id' ) );
		self::assertNull( $page->open( 'unknown', 1 ) );

		$notice = $this->act_on( 'end_classified', $notice );
		self::assertSame( '', $notice['contact'] );
		self::assertNull( $page->open( (string) $notice['id'], 1 ) );
	}

	public function test_a_notice_ends_after_its_last_day(): void {
		$this->open_session( $this->create_person( 'owner' ) );
		$today  = (string) wp_date( 'Y-m-d' );
		$notice = $this->run_action( 'classifieds.create_classified', self::NOTICE + array( 'ends_on' => $today ) );
		$later  = $this->run_action( 'classifieds.create_classified', self::NOTICE + array( 'starts_on' => (string) wp_date( 'Y-m-d', time() + 2 * DAY_IN_SECONDS ) ) );
		$rules  = self::get( Classifieds::class );
		self::assertNotNull( $rules->find_one_public( $notice['id'] ) );
		self::assertNull( $rules->find_one_public( $later['id'] ) );
		$rules->run_day();
		self::assertNotNull( $rules->find_one_public( $notice['id'] ) );

		global $wpdb;
		$wpdb->update( "{$wpdb->prefix}pressylo_classifieds", array( 'ends_on' => '2020-01-02', 'starts_on' => '2020-01-01' ), array( 'id' => $notice['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Time passes.
		$rules->run_day();
		$row = $rules->find( $notice['id'] );
		self::assertSame( array( 'ended', '' ), array( $row['status'], $row['contact'] ) );
	}

	public function test_wrong_notices_are_refused(): void {
		self::assertSame( 400, $this->submit( array( 'category' => 'weapons' ) ) );
		$this->open_session( $this->create_person( 'owner' ) );
		$refused = $this->run_refused(
			'classifieds.create_classified',
			self::NOTICE + array(
				'starts_on' => '2027-02-02',
				'ends_on'   => '2027-02-01',
			)
		);
		self::assertArrayHasKey( 'ends_on', $refused->details['field_errors'] );
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'classifieds.create_classified', self::NOTICE )->error_code );
	}
}
