<?php
/**
 * Tests of pages and menus in the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

/**
 * They stay normal pages and menus of WordPress.
 */
final class PagesAndMenusTest extends NewsroomTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->open_session( $this->editor );
	}

	protected function tearDown(): void {
		remove_theme_mod( 'nav_menu_locations' );
		foreach ( wp_get_nav_menus() as $menu ) {
			wp_delete_nav_menu( $menu );
		}
		parent::tearDown();
	}

	private function read_menu( string $place = 'primary' ): array {
		return array_column( $this->run_action( 'front_page.list_menus' )['menus'], null, 'place' )[ $place ];
	}

	private function save_menu( array $items, string $name = '' ): array {
		return $this->run_action(
			'front_page.update_menu',
			array(
				'place'   => 'primary',
				'version' => $this->read_menu()['version'],
				'name'    => $name,
				'items'   => $items,
			)
		);
	}

	public function test_a_page_is_written_published_and_thrown_away(): void {
		$page = $this->run_action( 'front_page.create_page', array( 'title' => 'About us' ) );
		self::assertSame( 'draft', $page['status'] );
		$old  = $page['version'];
		$page = $this->run_action(
			'front_page.update_page',
			array(
				'page_id' => $page['id'],
				'version' => $old,
				'content' => '<!-- wp:paragraph --><p>Who we are.</p><!-- /wp:paragraph -->',
			)
		);
		self::assertStringContainsString( 'Who we are.', $page['content'] );
		self::assertSame(
			'edit_conflict',
			$this->run_refused(
				'front_page.update_page',
				array(
					'page_id' => $page['id'],
					'version' => $old,
					'title'   => 'Something else',
				)
			)->error_code
		);
		$reference = array(
			'page_id' => $page['id'],
			'version' => $page['version'],
		);
		$page      = $this->run_action( 'front_page.publish_page', $reference );
		self::assertSame( 'publish', get_post_status( $page['id'] ) );
		self::assertContains( $page['id'], array_column( $this->run_action( 'front_page.list_pages', array( 'filter' => array( 'search' => 'About' ) ) )['items'], 'id' ) );
		$this->run_action( 'front_page.trash_page', array( 'version' => $page['version'] ) + $reference );
		self::assertSame( 'trash', get_post_status( $page['id'] ) );
		self::assertSame( 'not_found', $this->run_refused( 'front_page.get_page', array( 'page_id' => $page['id'] ) )->error_code );
		self::assertContains( $page['id'], array_column( $this->run_action( 'front_page.list_pages', array( 'filter' => array( 'status' => 'trash' ) ) )['items'], 'id' ) );
		self::assertSame( 'draft', $this->run_action( 'front_page.restore_page', array( 'page_id' => $page['id'] ) )['status'] );
		self::assertSame( 'not_found', $this->run_refused( 'front_page.restore_page', array( 'page_id' => $page['id'] ) )->error_code );
	}

	public function test_an_article_is_no_page(): void {
		$id = $this->publish();
		self::assertSame( 'not_found', $this->run_refused( 'front_page.get_page', array( 'page_id' => $id ) )->error_code );
	}

	public function test_a_menu_keeps_order_and_steps(): void {
		$page = $this->run_action( 'front_page.create_page', array( 'title' => 'Contact' ) );
		$menu = $this->save_menu(
			array(
				array(
					'kind'      => 'section',
					'object_id' => $this->section_id,
					'title'     => 'City & region',
				),
				array(
					'kind'      => 'page',
					'object_id' => $page['id'],
					'title'     => 'Contact',
					'level'     => 1,
				),
				array(
					'kind'  => 'link',
					'url'   => 'https://example.com/shop',
					'title' => 'Shop',
				),
			),
			'Main'
		);
		self::assertSame( 'Main', $menu['name'] );
		self::assertSame( array( 'City & region', 'Contact', 'Shop' ), array_column( $menu['items'], 'title' ) );
		self::assertSame( array( 0, 1, 0 ), array_column( $menu['items'], 'level' ) );
		self::assertTrue( has_nav_menu( 'primary' ) );

		// Turned round, with one entry less.
		$items = $menu['items'];
		$menu  = $this->save_menu( array( $items[2], $items[0] ), 'Main' );
		self::assertSame( array( $items[2]['id'], $items[0]['id'] ), array_column( $menu['items'], 'id' ) );
		self::assertCount( 2, (array) wp_get_nav_menu_items( 'Main' ) );

		self::assertSame( array(), $this->save_menu( array() )['items'] );
		self::assertFalse( has_nav_menu( 'primary' ) );
	}

	public function test_an_entry_has_to_lead_somewhere(): void {
		$wrong = array(
			'script'  => array(
				'kind'  => 'link',
				'url'   => 'javascript:alert(1)',
				'title' => 'Click',
			),
			'nothing' => array(
				'kind'      => 'section',
				'object_id' => 99999999,
			),
		);
		foreach ( $wrong as $item ) {
			$refused = $this->run_refused(
				'front_page.update_menu',
				array(
					'place'   => 'primary',
					'version' => $this->read_menu()['version'],
					'items'   => array( $item ),
				)
			);
			self::assertSame( 'invalid_input', $refused->error_code );
		}
	}
}
