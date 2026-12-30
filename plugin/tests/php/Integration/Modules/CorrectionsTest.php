<?php
/**
 * Tests of corrections and retractions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

/**
 * Readers see that something was wrong.
 */
final class CorrectionsTest extends NewsroomTestCase {

	private function publish(): int {
		$this->open_session( $this->editor );
		$id = $this->write()['id'];
		$this->act( 'articles.publish_article', $id );
		return $id;
	}

	private static function show( int $id ): string {
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As a theme does.
		$content         = (string) apply_filters( 'the_content', $GLOBALS['post']->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress.
		unset( $GLOBALS['post'] );
		return $content;
	}

	public function test_a_correction_is_public_and_stays(): void {
		$id   = $this->publish();
		$text = array(
			'article_id'      => $id,
			'correction_type' => 'correction',
			'body'            => 'The bridge is <strong>60</strong> metres long.<script>alert( 1 )</script>',
		);
		$done = $this->run_action( 'articles.publish_correction', $text );
		self::assertStringNotContainsString( '<script', $done['body'] );
		self::assertStringContainsString( '<strong>60</strong>', $done['body'] );
		self::assertCount( 1, $this->run_action( 'articles.list_corrections', array( 'filter' => array( 'article_id' => $id ) ) )['items'] );

		$this->open_session( $this->reporter );
		self::assertCount( 0, $this->run_action( 'articles.list_corrections' )['items'], 'An article of somebody else.' );
		self::assertSame( 'permission_denied', $this->run_refused( 'articles.publish_correction', $text )->error_code );
	}

	public function test_a_retracted_article_explains_itself(): void {
		$id = $this->publish();
		self::assertStringContainsString( 'It is ready.', self::show( $id ) );
		self::assertCount( 1, self::read_rows( 'article_search' ) );
		$article = $this->act( 'articles.retract_article', $id, array( 'body' => 'The pictures were not real.' ) );
		self::assertSame( 'publish', $article['status'] );
		self::assertNotNull( $article['retracted_at'] );
		self::assertStringContainsString( 'The pictures were not real.', self::show( $id ) );
		self::assertStringNotContainsString( 'It is ready.', self::show( $id ) );
		self::assertSame( array(), self::read_rows( 'article_search' ), 'No list and no search shows it.' );

		$this->act( 'articles.unpublish_article', $id );
		self::assertNull( $this->act( 'articles.publish_article', $id )['retracted_at'] );
		self::assertStringContainsString( 'It is ready.', self::show( $id ) );
	}
}
