<?php
/**
 * Tests of the requirements.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pressylo\Core\Requirements;

/**
 * Pressylo starts only on servers it can work on.
 */
final class RequirementsTest extends TestCase {

	/**
	 * Servers: PHP, WordPress, database, missing extension, number of messages.
	 *
	 * @return array<string, array{string, string, string, string, int}>
	 */
	public static function servers(): array {
		return array(
			'smallest allowed'         => array( '8.3.0', '7.0', '5.7.0', '', 0 ),
			'new MariaDB'              => array( '8.6.1', '7.2', '11.8.10-MariaDB', '', 0 ),
			'MariaDB with old prefix'  => array( '8.4.0', '7.2', '5.5.5-10.6.18-MariaDB', '', 0 ),
			'PHP too old'              => array( '8.2.37', '7.2', '8.4.0', '', 1 ),
			'WordPress too old'        => array( '8.3.0', '6.9.12', '8.4.0', '', 1 ),
			'MySQL too old'            => array( '8.3.0', '7.0', '5.6.51', '', 1 ),
			'MariaDB too old'          => array( '8.3.0', '7.0', '10.2.44-MariaDB', '', 1 ),
			'extension missing'        => array( '8.3.0', '7.0', '8.4.0', 'mbstring', 1 ),
			'everything is wrong'      => array( '7.4.33', '6.0', '5.5.62', 'json', 4 ),
			'database without version' => array( '8.3.0', '7.0', '', '', 0 ),
		);
	}

	#[DataProvider( 'servers' )]
	public function test_finds_what_is_missing( string $php, string $wordpress, string $database, string $missing, int $expected ): void {
		$extensions = array_diff( Requirements::REQUIRED_EXTENSIONS, array( $missing ) );

		self::assertCount( $expected, Requirements::find_unmet( $php, $wordpress, $database, $extensions ) );
	}
}
