<?php
/**
 * A table with encrypted columns.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When the encryption key is replaced, its values are encrypted again.
 */
final readonly class EncryptedTable extends Definition {

	/**
	 * What a module tells about it.
	 *
	 * @param string                                     $key      Name of the table, without prefix. It needs a column "id".
	 * @param string                                     $label    Name that people see.
	 * @param string                                     $module   Module it belongs to.
	 * @param array<string, string>                      $purposes Purpose of each encrypted column. See Encryptor::encrypt().
	 * @param (Closure(array<string, mixed>): void)|null $renew    Encrypts more of a row again, e.g. its files. Gets the row as it was.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public array $purposes,
		public ?Closure $renew = null,
	) {
		parent::__construct( $key, $label, $module );
	}
}
