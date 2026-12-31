<?php
/**
 * Tests of news tips and the contact form.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\NewsTips\NewsTips;
use Pressylo\Platform\Forms\PublicForms;

/**
 * What must never leak.
 */
final class NewsTipsTest extends NewsroomTestCase {

	private const SECRET = 'The third arch has cracks';

	/**
	 * Sends a tip with one file.
	 *
	 * @param array<string, mixed> $input Other values.
	 * @return array{int, mixed}
	 */
	private function submit( array $input = array() ): array {
		$input += array(
			'subject'    => self::SECRET,
			'text'       => 'I saw them myself.',
			'contact'    => 'rana@example.com',
			'files'      => array(
				array(
					'name'    => 'cracks.txt',
					'content' => base64_encode( self::SECRET ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- As a browser sends it.
				),
			),
			'form_token' => PublicForms::create_token( 'news_tip' ),
		);
		sleep( 2 );
		return $this->post( 'news-tips/submit-news-tip', $input );
	}

	private static function get_folder(): string {
		return wp_upload_dir()['basedir'] . '/pressylo/private';
	}

	public function test_its_writer_can_be_forgotten(): void {
		$files = count( (array) glob( self::get_folder() . '/*.bin' ) );
		$this->submit( array( 'contact' => 'Rana, Rana@Example.com, 01700' ) );
		$export = apply_filters( 'wp_privacy_personal_data_exporters', array() )['pressylo-news-tips']['callback'];
		$erase  = apply_filters( 'wp_privacy_personal_data_erasers', array() )['pressylo-news-tips']['callback'];
		self::assertSame( array(), $export( 'ana@example.com', 1 )['data'] );
		self::assertStringContainsString( self::SECRET, (string) wp_json_encode( $export( 'rana@example.com', 1 ) ) );
		self::assertTrue( $erase( 'rana@example.com', 1 )['items_removed'] );
		self::assertSame( array(), self::read_rows( 'news_tips' ) );
		self::assertCount( $files, (array) glob( self::get_folder() . '/*.bin' ) );
	}

	public function test_a_tip_is_stored_encrypted_and_says_nothing_outside(): void {
		$this->sign_in();
		$person         = wp_get_current_user();
		$files          = count( (array) glob( self::get_folder() . '/*.bin' ) );
		list( $status ) = $this->submit();
		self::assertSame( 200, $status );
		$row = self::read_rows( 'news_tips' )[0];
		self::assertStringNotContainsString( 'arch', (string) wp_json_encode( $row ) );
		self::assertStringNotContainsString( 'rana', (string) wp_json_encode( $row ) );
		$paths = (array) glob( self::get_folder() . '/*.bin' );
		self::assertCount( $files + 1, $paths );
		foreach ( $paths as $path ) {
			self::assertStringNotContainsString( 'arch', (string) file_get_contents( (string) $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
		}
		$this->run_jobs();
		self::assertStringNotContainsString( 'arch', (string) wp_json_encode( self::read_rows( 'notifications' ) ) . wp_json_encode( $this->emails ) );

		$this->open_session( $person );
		$tip = $this->run_action( 'news_tips.get_news_tip', array( 'tip_id' => (int) $row['id'] ) );
		self::assertSame( array( self::SECRET, 'rana@example.com', 'cracks.txt' ), array( $tip['subject'], $tip['contact'], $tip['files'][0]['name'] ) );
		$file = $this->run_action( 'news_tips.get_news_tip_file', array( 'tip_id' => $tip['id'] ) );
		self::assertSame( base64_encode( self::SECRET ), $file['content'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- As the browser gets it.
		$log = self::read_rows( 'audit_log_entries' );
		self::assertContains( 'news_tips.get_news_tip', array_column( $log, 'action' ) );
		self::assertStringNotContainsString( 'arch', (string) wp_json_encode( $log ) );

		self::get( NewsTips::class )->delete_older( gmdate( 'Y-m-d H:i:s', time() + 60 ), 100 );
		self::assertCount( 0, self::read_rows( 'news_tips' ) );
		self::assertCount( $files, (array) glob( self::get_folder() . '/*.bin' ) );
	}

	public function test_only_harmless_kinds_of_files(): void {
		$this->sign_in();
		list( $status, $answer ) = $this->submit(
			array(
				'files' => array(
					array(
						'name'    => 'tool.php',
						'content' => 'YWJj',
					),
				),
			)
		);
		self::assertSame( 400, $status );
		self::assertArrayHasKey( 'files', $answer['field_errors'] );
		self::assertCount( 0, self::read_rows( 'news_tips' ) );
	}

	public function test_a_file_must_be_what_its_name_says(): void {
		$this->sign_in();
		list( $status ) = $this->submit(
			array(
				'files' => array(
					array(
						'name'    => 'photo.jpg',
						'content' => base64_encode( '<html><script>alert(1)</script></html>' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A file inside of JSON.
					),
				),
			)
		);
		self::assertSame( 400, $status );
	}

	public function test_a_large_photo_can_be_sent(): void {
		$this->sign_in();
		list( $status ) = $this->submit(
			array(
				'files' => array(
					array(
						'name'    => 'photo.jpg',
						'content' => base64_encode( "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00" . random_bytes( 2 * MB_IN_BYTES ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A file inside of JSON.
					),
				),
			)
		);
		self::assertSame( 200, $status );
	}

	public function test_only_few_people_see_tips(): void {
		$this->sign_in();
		$this->submit();
		$id = (int) self::read_rows( 'news_tips' )[0]['id'];
		$this->open_session( $this->reporter );
		self::assertSame( 403, $this->run_refused( 'news_tips.get_news_tip', array( 'tip_id' => $id ) )->http_status );
		$this->open_session( $this->editor );
		$input = array(
			'tip_id'  => $id,
			'version' => 1,
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'news_tips.assign_news_tip', $input + array( 'user_id' => $this->reporter->ID ) )->error_code );
		$tip = $this->run_action(
			'news_tips.turn_tip_into_assignment',
			$input + array(
				'title'       => 'Look at the bridge',
				'assignee_id' => $this->reporter->ID,
			)
		);
		self::assertSame( 'used', $tip['status'] );
		self::assertStringNotContainsString( 'arch', (string) wp_json_encode( self::read_rows( 'assignments' ) ) );
	}

	public function test_the_contact_form_sends_an_email_to_the_right_people(): void {
		$this->sign_in();
		update_option( 'pressylo_publication_settings', array( 'mistake_email' => 'mistakes@example.com' ) );
		$token = PublicForms::create_token( 'contact' );
		sleep( 2 );
		list( $status ) = $this->post(
			'platform/send-contact-message',
			array(
				'subject'    => 'mistake',
				'name'       => 'Nila',
				'email'      => 'nila@example.com',
				'text'       => "The date is wrong.\nIt was a Monday.",
				'form_token' => $token,
			)
		);
		delete_option( 'pressylo_publication_settings' );
		self::assertSame( 200, $status );
		self::assertSame( array( 'mistakes@example.com' ), array_merge( ...array_map( static fn( array $email ): array => (array) $email['to'], $this->emails ) ) );
		self::assertStringContainsString( 'It was a Monday.', $this->emails[0]['message'] );
	}
}
