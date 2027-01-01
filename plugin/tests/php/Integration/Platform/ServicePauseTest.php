<?php
/**
 * Tests of services that do not answer.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Http\ServicePause;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * A pause is told, and it ends when the service answers.
 */
final class ServicePauseTest extends IntegrationTestCase {

	protected function tearDown(): void {
		foreach ( array( 'test_mail', 'ai_test' ) as $service ) {
			self::get( ServicePause::class )->report_success( $service );
		}
		parent::tearDown();
	}

	public function test_the_owner_hears_about_a_pause(): void {
		$pause = self::get( ServicePause::class );
		for ( $count = 0; $count < 4; $count++ ) {
			$pause->report_failure( 'test_mail', 'mail.example.com' );
		}
		self::assertSame( array( 0, array() ), array( $pause->get_pause( 'test_mail' ), $pause->find_problems() ) );
		$pause->report_failure( 'test_mail', 'mail.example.com' );
		self::assertGreaterThan( 0, $pause->get_pause( 'test_mail' ) );
		self::assertCount( 1, $pause->find_problems() );
		self::assertStringContainsString( 'mail.example.com', $pause->find_problems()[0] );
		$pause->report_success( 'test_mail' );
		self::assertSame( array(), $pause->find_problems() );
	}

	public function test_what_is_told_elsewhere_is_not_told_twice(): void {
		for ( $count = 0; $count < 5; $count++ ) {
			self::get( ServicePause::class )->report_failure( 'ai_test', 'ai.example.com' );
		}
		self::assertSame( array(), self::get( ServicePause::class )->find_problems() );
	}
}
