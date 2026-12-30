<?php
/**
 * The REST API.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * Addresses, methods, errors and lists.
 */
final class ActionRoutesTest extends IntegrationTestCase {

	public function test_each_action_has_one_address_and_one_method(): void {
		self::assertSame( 401, $this->request( 'POST', 'sample/create-note' )->get_status() );
		$this->sign_in( 'author' );
		self::assertSame( 403, $this->request( 'POST', 'sample/create-note' )->get_status() );
		$this->sign_in();
		$input = array(
			'section_id' => 4,
			'title'      => 'By REST',
		);
		self::assertSame( 404, $this->request( 'GET', 'sample/create-note', $input )->get_status() );
		self::assertSame( 404, $this->request( 'POST', 'sample/unknown-thing' )->get_status() );
		$answer = $this->request( 'POST', 'sample/create-note', $input );
		self::assertSame( 200, $answer->get_status() );
		self::assertIsInt( $answer->get_data()['id'] );
		self::assertSame( 'no-store, private', $answer->get_headers()['Cache-Control'] );
		self::assertSame( 'noindex', $answer->get_headers()['X-Robots-Tag'] );
		self::assertSame( 'Hello', $this->request( 'GET', 'sample/say-hello' )->get_data()['text'] );
	}

	public function test_errors_have_one_form(): void {
		$this->sign_in();
		$answer = $this->request( 'POST', 'sample/create-note', array( 'title' => str_repeat( 'x', 60 ) ) );
		self::assertSame( 400, $answer->get_status() );
		self::assertSame( array( 'code', 'message', 'field_errors' ), array_keys( $answer->get_data() ) );
		self::assertSame( 'This is too long. At most 50 characters are allowed.', $answer->get_data()['field_errors']['title'] );
	}

	public function test_lists_are_filtered_sorted_and_come_in_pages(): void {
		$this->sign_in();
		foreach ( array( array( 1, 'B' ), array( 1, 'A' ), array( 2, 'D' ), array( 1, 'C' ), array( 1, 'A' ) ) as list( $section, $title ) ) {
			$this->run_action(
				'sample.create_note',
				array(
					'section_id' => $section,
					'title'      => $title,
				)
			);
		}
		$input  = array(
			'filter' => array( 'section_id' => '1' ),
			'sort'   => 'title',
			'limit'  => 2,
			'fields' => array( 'title' ),
		);
		$titles = array();
		do {
			$page   = $this->request( 'GET', 'sample/list-notes', $input )->get_data();
			$titles = array( ...$titles, ...array_column( $page['items'], 'title' ) );

			$input['cursor'] = $page['next_cursor'];
		} while ( $input['cursor'] );
		self::assertSame( array( 'A', 'A', 'B', 'C' ), $titles );
		self::assertSame( array( 'id' ), array_keys( $this->request( 'GET', 'sample/list-notes', array( 'fields' => array( 'id' ) ) )->get_data()['items'][0] ) );
		foreach ( array( array( 'cursor' => 'x' ), array( 'limit' => 101 ), array( 'sort' => 'created_at' ), array( 'filter' => array( 'title' => 'A' ) ) ) as $wrong ) {
			self::assertSame( 400, $this->request( 'GET', 'sample/list-notes', $wrong )->get_status() );
		}
	}
}
