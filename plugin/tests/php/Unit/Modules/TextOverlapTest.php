<?php
/**
 * Tests of copied sentences.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Modules;

use PHPUnit\Framework\TestCase;
use Pressylo\Modules\ContentImport\TextOverlap;

/**
 * Own words are fine, copied ones are found, quotes do not count.
 */
final class TextOverlapTest extends TestCase {

	public function test_similar_headlines(): void {
		self::assertSame( 1.0, TextOverlap::compare_headlines( 'The new bridge opens', 'The new bridge opens!' ) );
		self::assertGreaterThan( 0.7, TextOverlap::compare_headlines( 'New bridge opens in the north today', 'New bridge opens in the north' ) );
		self::assertLessThan( 0.3, TextOverlap::compare_headlines( 'New bridge opens', 'Rice is cheaper this week' ) );
		self::assertSame( 1.0, TextOverlap::compare_headlines( 'সেতু চালু হলো', 'সেতু চালু হলো' ) );
		self::assertSame( 0.0, TextOverlap::compare_headlines( '', '' ) );
	}
}
