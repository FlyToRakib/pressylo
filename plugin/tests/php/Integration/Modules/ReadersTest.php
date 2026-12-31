<?php
/**
 * Tests of reader accounts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Readers\ReaderRepository;
use Pressylo\Modules\Readers\Readers;
use Pressylo\Modules\Readers\ReadersPage;
use Pressylo\Platform\Forms\PublicForms;
use WP_User;

/**
 * Who gets an account, what a stranger can learn, and what stays when somebody
 * leaves.
 */
final class ReadersTest extends NewsroomTestCase {

	private const PASSWORD = 'Quiet rivers under 7 bridges';

	protected function setUp(): void {
		parent::setUp();
		update_option( 'users_can_register', '1' );
	}

	protected function tearDown(): void {
		update_option( 'users_can_register', '0' );
		parent::tearDown();
	}

	/**
	 * Input of a visitor who has filled in the form.
	 *
	 * @param string $email Address.
	 * @return array<string, string>
	 */
	private function fill_in( string $email ): array {
		$token = PublicForms::create_token( 'register' );
		sleep( 2 );
		return array(
			'name'       => 'Nila Roy',
			'email'      => $email,
			'form_token' => $token,
		);
	}

	private function create_address(): string {
		return 'reader_' . bin2hex( random_bytes( 4 ) ) . '@example.com';
	}

	private function create_reader(): WP_User {
		$reader = $this->create_person( 'reader', self::PASSWORD );
		$this->open_session( $reader );
		return $reader;
	}

	private function get_status( WP_User $user ): string {
		return self::get( ReaderRepository::class )->get_status( $user->ID );
	}

	public function test_a_visitor_makes_an_account_and_confirms_it(): void {
		$email = $this->create_address();
		$this->sign_out();
		$this->run_action( 'readers.register_reader', $this->fill_in( $email ) );
		$user = get_user_by( 'email', $email );
		self::assertInstanceOf( WP_User::class, $user );
		self::assertSame( array( 'pressylo_reader' ), array_values( $user->roles ) );
		self::assertStringNotContainsString( 'reader_', $user->user_login . $user->user_nicename );
		self::assertSame( array( 'Nila Roy', ReaderRepository::UNCONFIRMED ), array( $user->display_name, $this->get_status( $user ) ) );

		$this->run_jobs();
		self::assertSame( array( $email ), array_column( $this->emails, 'to' ) );
		reset_password( $user, self::PASSWORD );
		self::assertSame( ReaderRepository::ACTIVE, $this->get_status( $user ) );
		$answer = $this->post(
			'sign-in',
			array(
				'identifier' => $email,
				'password'   => self::PASSWORD,
			)
		);
		self::assertSame( 200, $answer[0], (string) wp_json_encode( $answer[1] ) );
	}

	public function test_a_stranger_does_not_learn_who_has_an_account(): void {
		$known = $this->create_reader();
		$this->sign_out();
		self::assertSame( array( 'is_done' => true ), $this->run_action( 'readers.register_reader', $this->fill_in( $known->user_email ) ) );
		self::assertSame( 'Mira Sen', get_userdata( $known->ID )->display_name ?? '' );
		$this->run_jobs();
		self::assertSame( array( $known->user_email ), array_column( $this->emails, 'to' ) );
	}

	public function test_programs_and_closed_doors(): void {
		$this->sign_out();
		$input = $this->fill_in( $this->create_address() );
		self::assertSame( 'form_refused', $this->run_refused( 'readers.register_reader', array( PublicForms::TRAP => '1' ) + $input )->error_code );
		self::assertSame( 'form_refused', $this->run_refused( 'readers.register_reader', array( 'form_token' => PublicForms::create_token( 'register' ) ) + $input )->error_code );
		self::assertSame( 'form_refused', $this->run_refused( 'readers.register_reader', array( 'form_token' => 'x' ) + $input )->error_code );
		self::assertSame( 'invalid_input', $this->run_refused( 'readers.register_reader', array( 'role' => 'administrator' ) + $input )->error_code );
		update_option( 'users_can_register', '0' );
		self::assertSame( 'not_found', $this->run_refused( 'readers.register_reader', $input )->error_code );
	}

	public function test_saves_and_follows(): void {
		$article = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$other   = $this->publish( array( 'headline' => 'Rain tomorrow' ) );
		$this->act( 'articles.unpublish_article', $other );
		$this->create_reader();
		$this->run_action( 'readers.save_article', array( 'article_id' => $article ) );
		self::assertSame( 'not_found', $this->run_refused( 'readers.save_article', array( 'article_id' => $other ) )->error_code );
		self::assertSame( array( $article ), array_column( $this->run_action( 'readers.list_saved_articles' )['articles'], 'id' ) );
		self::assertSame( array(), $this->run_action( 'readers.list_followed_articles' )['articles'] );
		$section = array(
			'type' => 'section',
			'id'   => $this->section_id,
		);
		$this->run_action( 'readers.follow_item', $section );
		self::assertSame( array( $article ), array_column( $this->run_action( 'readers.list_followed_articles' )['articles'], 'id' ) );
		self::assertSame( 'A bridge opens', get_the_title( self::get( ReadersPage::class )->open( '', 1 )->article_ids[0] ?? 0 ) );

		$this->run_action( 'readers.unfollow_item', $section );
		$this->run_action( 'readers.unsave_article', array( 'article_id' => $article ) );
		self::assertSame( array(), $this->run_action( 'readers.list_followed_articles' )['articles'] );
		self::assertSame( array(), $this->run_action( 'readers.list_saved_articles' )['articles'] );
	}

	public function test_a_new_email_address_needs_password_and_link(): void {
		$reader = $this->create_reader();
		$new    = $this->create_address();
		$wrong  = $this->run_refused(
			'readers.change_own_email',
			array(
				'email'    => $new,
				'password' => 'wrong',
			)
		);
		self::assertArrayHasKey( 'password', $wrong->details['field_errors'] );
		$this->run_action(
			'readers.change_own_email',
			array(
				'email'    => $new,
				'password' => self::PASSWORD,
			)
		);
		$this->run_jobs();
		self::assertSame( $new, $this->emails[0]['to'] );
		self::assertSame( 1, preg_match( '~#token=([A-Za-z0-9_-]+)~', $this->emails[0]['message'], $found ) );
		$this->sign_out();
		self::assertSame( 'link_expired', $this->run_refused( 'readers.confirm_email', array( 'token' => 'wrong' ) )->error_code );
		$this->run_action( 'readers.confirm_email', array( 'token' => $found[1] ?? '' ) );
		self::assertSame( $new, get_userdata( $reader->ID )->user_email ?? '' );
		self::assertSame( 'link_expired', $this->run_refused( 'readers.confirm_email', array( 'token' => $found[1] ?? '' ) )->error_code );
	}

	public function test_a_new_password_ends_the_link_for_another_address(): void {
		$reader = $this->create_reader();
		$this->run_action(
			'readers.change_own_email',
			array(
				'email'    => $this->create_address(),
				'password' => self::PASSWORD,
			)
		);
		$this->run_jobs();
		self::assertSame( 1, preg_match( '~#token=([A-Za-z0-9_-]+)~', $this->emails[0]['message'], $found ) );
		reset_password( $reader, 'another-long-password-7' );
		$this->sign_out();
		self::assertSame( 'link_expired', $this->run_refused( 'readers.confirm_email', array( 'token' => $found[1] ?? '' ) )->error_code );
	}

	public function test_who_leaves_leaves_nothing_personal(): void {
		$article = $this->publish();
		$reader  = $this->create_reader();
		$comment = wp_insert_comment(
			array(
				'comment_post_ID'      => $article,
				'comment_content'      => 'Well said.',
				'user_id'              => $reader->ID,
				'comment_author'       => 'Mira Sen',
				'comment_author_email' => $reader->user_email,
				'comment_author_IP'    => '203.0.113.9',
			)
		);
		$this->run_action( 'readers.save_article', array( 'article_id' => $article ) );
		self::assertArrayHasKey( 'password', $this->run_refused( 'readers.delete_own_reader_account', array( 'password' => 'wrong' ) )->details['field_errors'] );
		$this->run_action( 'readers.delete_own_reader_account', array( 'password' => self::PASSWORD ) );
		$this->run_jobs();
		clean_user_cache( $reader->ID );
		self::assertFalse( get_userdata( $reader->ID ) );
		self::assertSame( array(), self::read_rows( 'saved_articles' ) );
		$left = get_comment( (int) $comment );
		self::assertInstanceOf( \WP_Comment::class, $left );
		self::assertSame( array( 'Well said.', '', '', '0' ), array( $left->comment_content, $left->comment_author_email, $left->comment_author_IP, $left->user_id ) );
	}

	public function test_only_readers_are_touched_here(): void {
		$reader = $this->create_reader();
		$this->run_refused( 'readers.list_readers' );
		$this->open_session( $this->create_person( 'owner' ) );
		self::assertSame( array( $reader->ID ), array_column( $this->run_action( 'readers.list_readers' )['items'], 'id' ) );
		$find = fn( string $words ): array => array_column( $this->run_action( 'readers.list_readers', array( 'filter' => array( 'search' => $words ) ) )['items'], 'id' );
		self::assertSame( array( $reader->ID ), $find( substr( $reader->user_email, 0, 6 ) ), 'The beginning of the email address finds a reader.' );
		self::assertSame( array( $reader->ID ), $find( substr( $reader->display_name, 1 ) ), 'So does a part of the name.' );
		self::assertSame( array(), $find( 'nobody-is-called-so' ) );
		$this->run_action( 'readers.suspend_reader', array( 'user_id' => $reader->ID ) );
		self::assertSame(
			401,
			$this->post(
				'sign-in',
				array(
					'identifier' => $reader->user_email,
					'password'   => self::PASSWORD,
				)
			)[0]
		);
		$this->open_session( $this->create_person( 'owner' ) );
		$this->run_action( 'readers.reactivate_reader', array( 'user_id' => $reader->ID ) );
		self::assertSame( ReaderRepository::ACTIVE, $this->get_status( $reader ) );
		self::assertSame( 'not_found', $this->run_refused( 'readers.suspend_reader', array( 'user_id' => $this->editor->ID ) )->error_code );
		$reader->add_role( 'pressylo_reporter' );
		self::assertSame( 'not_only_a_reader', $this->run_refused( 'readers.suspend_reader', array( 'user_id' => $reader->ID ) )->error_code );
	}

	public function test_accounts_that_nobody_confirms_go(): void {
		$reader = $this->create_reader();
		$table  = self::get( ReaderRepository::class );
		$table->set_status( $reader->ID, ReaderRepository::UNCONFIRMED );
		self::get( Readers::class )->delete_waiting( static fn(): bool => false );
		clean_user_cache( $reader->ID );
		self::assertInstanceOf( WP_User::class, get_userdata( $reader->ID ) );
		$database = self::get( \Pressylo\Platform\Data\Database::class );
		$database->execute( 'UPDATE %i SET created_at = %s', array( $database->get_table( 'readers' ), gmdate( 'Y-m-d H:i:s', time() - 8 * DAY_IN_SECONDS ) ) );
		self::get( Readers::class )->delete_waiting( static fn(): bool => false );
		clean_user_cache( $reader->ID );
		self::assertFalse( get_userdata( $reader->ID ) );
	}
}
