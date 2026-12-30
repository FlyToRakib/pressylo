<?php
/**
 * Tests of the Bangla date.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Platform;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pressylo\Platform\Brand\DateLine;

/**
 * The calendar of Bangladesh keeps the national days on the same date each year.
 */
final class DateLineTest extends TestCase {

	/**
	 * Days that everybody knows.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function days(): array {
		return array(
			'new year'                => array( '2026-04-14', '১ বৈশাখ ১৪৩৩' ),
			'last day of the year'    => array( '2026-04-13', '৩০ চৈত্র ১৪৩২' ),
			'language day'            => array( '2026-02-21', '৮ ফাল্গুন ১৪৩২' ),
			'independence day'        => array( '2026-03-26', '১২ চৈত্র ১৪৩২' ),
			'victory day'             => array( '2026-12-16', '১ পৌষ ১৪৩৩' ),
			'first of January'        => array( '2027-01-01', '১৭ পৌষ ১৪৩৩' ),
			'day after a leap day'    => array( '2028-03-15', '১ চৈত্র ১৪৩৪' ),
			'leap day'                => array( '2028-02-29', '১৬ ফাল্গুন ১৪৩৪' ),
		);
	}

	#[DataProvider( 'days' )]
	public function test_writes_the_bangla_date( string $day, string $expected ): void {
		self::assertSame( $expected, DateLine::write_bangla_date( new DateTimeImmutable( $day ) ) );
	}
}
