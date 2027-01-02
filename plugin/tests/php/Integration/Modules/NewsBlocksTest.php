<?php
/**
 * Tests of the news blocks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use WP_Block_Type_Registry;

/**
 * What readers get, and what they must not get.
 */
final class NewsBlocksTest extends NewsroomTestCase {

	/**
	 * Prints a block.
	 *
	 * @param string               $name   Its name.
	 * @param array<string, mixed> $values What the editor chose.
	 */
	private static function show( string $name, array $values = array() ): string {
		return do_blocks( sprintf( '<!-- wp:pressylo/%s %s /-->', $name, wp_json_encode( (object) $values ) ) );
	}

	public function test_a_related_story_disappears_with_its_article(): void {
		$id = $this->publish( array( 'headline' => 'The bridge is open' ) );
		self::assertStringContainsString( 'The bridge is open', self::show( 'related-story', array( 'articleId' => $id ) ) );
		$this->act( 'articles.unpublish_article', $id );
		self::assertSame( '', trim( self::show( 'related-story', array( 'articleId' => $id ) ) ) );
		self::assertSame( '', trim( self::show( 'related-story' ) ) );
	}

	public function test_a_list_shows_one_section(): void {
		$this->publish(
			array(
				'headline'        => 'Inside the section',
				'main_section_id' => $this->section_id,
			)
		);
		$html = self::show(
			'article-list',
			array(
				'sectionId' => $this->section_id,
				'title'     => 'More <b>here</b>',
			)
		);
		self::assertStringContainsString( 'Inside the section', $html );
		self::assertStringContainsString( 'More &lt;b&gt;here', $html );
		self::assertStringContainsString( 'wp-block-pressylo-article-list', $html );
	}

	public function test_an_author_without_a_photo_gets_a_letter(): void {
		$this->publish();
		$html = self::show( 'author-list' );
		self::assertStringContainsString( 'pressylo-author-letter', $html );
		self::assertStringNotContainsString( '<img', $html );
	}

	public function test_live_entries_lead_to_the_live_blog(): void {
		$id    = $this->publish( array( 'story_format' => 'live_blog' ) );
		$entry = $this->run_action(
			'live_blogs.publish_live_update',
			array(
				'article_id' => $id,
				'body'       => 'Counting begins.',
			)
		);
		$html  = self::show( 'live-updates', array( 'articleId' => $id ) );
		self::assertStringContainsString( 'Counting begins.', $html );
		self::assertStringContainsString( "#update-{$entry['id']}", $html );
	}

	public function test_every_block_is_known_and_prints_without_a_choice(): void {
		$names = array_filter( array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() ), static fn( string $name ): bool => str_starts_with( $name, 'pressylo/' ) );
		self::assertCount( 16, $names );
		foreach ( $names as $name ) {
			self::assertIsString( self::show( substr( $name, 9 ) ) );
		}
	}
}
