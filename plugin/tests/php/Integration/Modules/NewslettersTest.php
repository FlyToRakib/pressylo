<?php
/**
 * Tests of newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Advertising\AdSlots;
use Pressylo\Modules\Newsletters\NewsletterClock;
use Pressylo\Modules\Newsletters\NewsletterRoutes;
use Pressylo\Modules\Newsletters\SubscriberRepository;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Forms\PublicForms;
use WP_REST_Request;

/**
 * Who gets an issue, who does not, and that nothing goes out twice.
 */
final class NewslettersTest extends NewsroomTestCase {

	protected function tearDown(): void {
		self::get( AdSlots::class )->forget();
		parent::tearDown();
	}

	/**
	 * A newsletter without a plan.
	 *
	 * @param array<string, mixed> $input Other values.
	 */
	private function create( array $input = array() ): array {
		// A test must not wait for the next minute.
		update_option( 'pressylo_email_settings', array( 'emails_per_minute' => 0 ) );
		return $this->run_action( 'newsletters.create_newsletter', $input + array( 'name' => 'Morning news' ) );
	}

	/**
	 * Adds people who have agreed.
	 *
	 * @param int          $newsletter_id Its id.
	 * @param list<string> $emails        Their addresses.
	 */
	private function add_people( int $newsletter_id, array $emails ): array {
		return $this->run_action(
			'newsletters.import_subscribers',
			array(
				'people'         => array_map(
					static fn( string $email ): array => array(
						'email' => $email,
						'name'  => '',
					),
					$emails
				),
				'newsletter_ids' => array( $newsletter_id ),
				'consent_text'   => 'Form on the old website',
			)
		);
	}

	private function send( array $issue, array $more = array() ): array {
		return $this->run_action(
			'newsletters.send_newsletter_issue',
			$more + array(
				'issue_id' => $issue['id'],
				'version'  => $issue['version'],
			)
		);
	}

	private function read_issue( int $id ): array {
		return $this->run_action( 'newsletters.get_newsletter_issue', array( 'issue_id' => $id ) );
	}

	private static function find_link( string $text ): string {
		self::assertSame( 1, preg_match( '/#token=([0-9a-f-]+)/', $text, $found ), $text );
		return $found[1];
	}

	public function test_a_reader_signs_up_and_confirms(): void {
		$this->sign_in();
		$newsletter = $this->create();
		$input      = array(
			'newsletter_ids' => array( $newsletter['id'] ),
			'email'          => 'nila@example.com',
			'has_agreed'     => true,
			'form_token'     => PublicForms::create_token( 'newsletter' ),
		);
		sleep( 2 );
		list( $status ) = $this->post( 'newsletters/subscribe-to-newsletter', array( 'has_agreed' => false ) + $input );
		self::assertSame( 400, $status );
		list( $status ) = $this->post( 'newsletters/subscribe-to-newsletter', $input );
		self::assertSame( 200, $status );
		$this->run_jobs();
		self::assertCount( 1, $this->emails );
		$person = self::read_rows( 'subscribers' )[0];
		self::assertSame( 'unconfirmed', $person['status'] );

		list( $status ) = $this->post( 'newsletters/confirm-subscription', array( 'token' => '1-2-' . str_repeat( 'a', 40 ) ) );
		self::assertSame( 410, $status );
		$token          = self::find_link( $this->emails[0]['message'] );
		list( $status ) = $this->post( 'newsletters/confirm-subscription', array( 'token' => $token ) );
		self::assertSame( 200, $status );
		$person = self::read_rows( 'subscribers' )[0];
		self::assertSame( 'active', $person['status'] );
		self::assertNotSame( '', $person['consent_text'] );

		// A second sign-up gets the same answer, so nobody learns who is there.
		list( $status, $answer ) = $this->post( 'newsletters/subscribe-to-newsletter', $input );
		self::assertSame( array( 200, array( 'is_done' => true ) ), array( $status, array_intersect_key( $answer, array( 'is_done' => true ) ) ) );
		self::assertSame( 1, self::get( SubscriberRepository::class )->count_by_newsletter()[ $newsletter['id'] ] );
	}

	public function test_an_issue_reaches_everybody_once(): void {
		$this->sign_in();
		$article    = $this->publish( array( 'headline' => 'The bridge is open & free' ) );
		$newsletter = $this->create( array( 'counts_opens' => true ) );
		$emails     = array_map( static fn( int $number ): string => "reader{$number}@example.com", range( 1, 25 ) );
		$result     = $this->add_people( $newsletter['id'], array( ...$emails, 'reader1@example.com', 'wrong' ) );
		self::assertSame( array( 25, 1, array( 'wrong' ) ), array( $result['added_count'], $result['skipped_count'], $result['wrong'] ) );

		$issue = $this->run_action( 'newsletters.create_newsletter_issue', array( 'newsletter_id' => $newsletter['id'] ) );
		self::assertSame( $article, $issue['articles'][0]['id'] );
		self::assertSame( 'The bridge is open & free', $issue['articles'][0]['headline'] );
		$issue = $this->run_action(
			'newsletters.update_newsletter_issue',
			array(
				'issue_id' => $issue['id'],
				'version'  => $issue['version'],
				'subject'  => 'Good morning',
			)
		);
		self::assertStringContainsString( 'The bridge is open &amp; free', $this->read_issue( $issue['id'] )['html'] );

		self::assertSame( 'scheduled', $this->send( $issue )['status'] );
		$this->run_jobs();
		$this->run_jobs();
		$recipients = array_merge( ...array_map( static fn( array $email ): array => (array) $email['to'], $this->emails ) );
		sort( $recipients );
		sort( $emails );
		self::assertSame( $emails, $recipients );
		$issue = $this->read_issue( $issue['id'] );
		self::assertSame( array( 'sent', 25, 0 ), array( $issue['status'], $issue['sent_count'], $issue['failed_count'] ) );
		self::assertStringNotContainsString( 'PRESSYLO_LEAVE_URL', $this->emails[0]['message'] );
		self::assertSame( 409, $this->run_refused( 'newsletters.delete_newsletter_issue', array( 'issue_id' => $issue['id'] ) )->http_status );

		// Opening and leaving, as a mail program does it.
		self::assertSame( 1, preg_match( '#/pressylo/v1/public/newsletter-open/[0-9]+/[0-9a-f]+#', rawurldecode( NewsletterRoutes::get_open_url( $issue['id'] ) ), $path ) );
		$opened = rest_do_request( new WP_REST_Request( 'GET', $path[0] ) );
		self::assertSame( 204, $opened->get_status() );
		self::assertSame( 1, $this->read_issue( $issue['id'] )['open_count'] );
		$token = self::find_link( $this->emails[0]['message'] );
		self::assertSame( 200, rest_do_request( new WP_REST_Request( 'POST', "/pressylo/v1/public/newsletter-leave/{$token}" ) )->get_status() );
		self::assertSame( 24, self::get( SubscriberRepository::class )->count_by_newsletter()[ $newsletter['id'] ] );

		// Who has left is not brought back by a file.
		$gone = (string) current( (array) $this->emails[0]['to'] );
		self::assertSame( 1, $this->add_people( $newsletter['id'], array( $gone ) )['skipped_count'] );
	}

	public function test_a_planned_issue_can_be_stopped(): void {
		$this->sign_in();
		$this->publish();
		$newsletter = $this->create();
		$issue      = $this->run_action( 'newsletters.create_newsletter_issue', array( 'newsletter_id' => $newsletter['id'] ) );
		self::assertSame( 'no_subscribers', $this->run_refused( 'newsletters.send_newsletter_issue', array_intersect_key( $issue, array( 'version' => 0 ) ) + array( 'issue_id' => $issue['id'] ) )->error_code );
		$this->add_people( $newsletter['id'], array( 'nila@example.com' ) );
		$this->send( $issue, array( 'send_at' => gmdate( 'Y-m-d\TH:i:s\Z', time() + HOUR_IN_SECONDS ) ) );
		self::get( NewsletterClock::class )->run_minute();
		$this->run_jobs();
		self::assertCount( 0, $this->emails );
		self::assertSame( 'draft', $this->run_action( 'newsletters.stop_newsletter_issue', array( 'issue_id' => $issue['id'] ) )['status'] );
	}

	public function test_a_plan_makes_an_issue_and_tells_people(): void {
		$this->sign_in();
		$this->publish();
		foreach ( array( false, true ) as $is_automatic ) {
			$newsletter = $this->create(
				array(
					'name'         => $is_automatic ? 'Evening' : 'Morning',
					'is_scheduled' => true,
					'is_automatic' => $is_automatic,
				)
			);
			self::assertNotSame( '', $newsletter['next_issue_at'] );
			$this->add_people( $newsletter['id'], array( 'nila@example.com' ) );
		}
		$database = self::get( Database::class );
		$database->execute( 'UPDATE %i SET next_issue_at = %s', array( $database->get_table( 'newsletters' ), gmdate( 'Y-m-d H:i:s', time() - 5 ) ) );
		self::get( NewsletterClock::class )->run_minute();
		self::get( NewsletterClock::class )->run_minute();
		$this->run_jobs();
		$this->run_jobs();
		$states = array_column( self::read_rows( 'newsletter_issues' ), 'status' );
		sort( $states );
		self::assertSame( array( 'draft', 'sent' ), $states );
	}

	public function test_an_ad_stands_in_the_email_and_its_clicks_are_counted(): void {
		$this->sign_in();
		$this->publish();
		// Articles come from an editor, ads do not.
		$this->open_session( $this->create_person( 'owner' ) );
		self::get( AdSlots::class )->forget();
		$campaign = $this->run_action(
			'advertising.create_campaign',
			array(
				'name'          => 'Our own',
				'priority_tier' => 'house',
				'slot_keys'     => array( 'newsletter_inline' ),
			)
		);
		$ad       = $this->run_action(
			'advertising.submit_creative',
			array(
				'campaign_id'   => $campaign['id'],
				'creative_type' => 'text',
				'headline'      => 'Everything for half the price',
				'target_url'    => 'https://example.com/shop',
			)
		);
		$this->run_action(
			'advertising.approve_creative',
			array(
				'creative_id' => $ad['id'],
				'version'     => $ad['version'],
			)
		);
		$this->run_action(
			'advertising.start_campaign',
			array(
				'campaign_id' => $campaign['id'],
				'version'     => $this->run_action( 'advertising.get_campaign', array( 'campaign_id' => $campaign['id'] ) )['version'],
			)
		);
		self::get( PreparedLists::class )->mark_as_old();
		$newsletter = $this->create();
		$this->add_people( $newsletter['id'], array( 'nila@example.com' ) );
		$issue = $this->run_action( 'newsletters.create_newsletter_issue', array( 'newsletter_id' => $newsletter['id'] ) );
		$this->send( $issue );
		$this->run_jobs();
		self::assertCount( 1, $this->emails );
		self::assertStringContainsString( 'Everything for half the price', $this->emails[0]['message'] );
		self::assertSame( 1, preg_match( '#public/ad-click/([0-9]+)/([0-9a-f]{20})#', rawurldecode( $this->emails[0]['message'] ), $found ) );
		$answer = rest_do_request( new WP_REST_Request( 'GET', "/pressylo/v1/{$found[0]}" ) );
		self::assertSame( 'https://example.com/shop', $answer->get_headers()['Location'] ?? '' );
		rest_do_request( new WP_REST_Request( 'GET', "/pressylo/v1/{$found[0]}" ) );
		$numbers = self::read_rows( 'ad_daily_stats' );
		self::assertSame( array( 1, 1 ), array( (int) array_sum( array_column( $numbers, 'loaded_count' ) ), (int) array_sum( array_column( $numbers, 'click_count' ) ) ) );
		$wrong = rest_do_request( new WP_REST_Request( 'GET', "/pressylo/v1/public/ad-click/{$found[1]}/" . str_repeat( 'a', 20 ) ) );
		self::assertSame( home_url( '/' ), $wrong->get_headers()['Location'] ?? '' );
	}

	public function test_readers_choose_in_their_account_and_can_be_forgotten(): void {
		$this->sign_in();
		$newsletter = $this->create();
		$reader     = $this->create_person( 'reader' );
		$this->open_session( $reader );
		$this->run_action( 'newsletters.update_own_subscriptions', array( 'newsletter_ids' => array( $newsletter['id'] ) ) );
		self::assertSame( 1, self::get( SubscriberRepository::class )->count_by_newsletter()[ $newsletter['id'] ] );
		self::assertSame( 'permission_denied', $this->run_refused( 'newsletters.list_subscribers' )->error_code );
		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		self::assertTrue( $erasers['pressylo-newsletters']['callback']( $reader->user_email, 1 )['items_removed'] );
		self::assertCount( 0, self::read_rows( 'subscribers' ) );
	}
}
