<?php
/**
 * An ad network.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connected by its numbers, never by code. A small script of ours, or of the
 * plugin that adds it, asks the network for each ad.
 */
final readonly class AdNetwork extends Definition {

	/**
	 * A network.
	 *
	 * @param string       $key             Unique name.
	 * @param string       $label           Name that people see.
	 * @param string       $module          Module it belongs to.
	 * @param string       $account_label   What the number of the account is called.
	 * @param string       $account_pattern How it looks, as a pattern without borders.
	 * @param string       $account_help    Where people find it.
	 * @param string       $unit_label      What the number of an ad is called.
	 * @param string       $unit_pattern    How it looks.
	 * @param string       $unit_help       Where people find it.
	 * @param string       $connector_url   Our script that asks the network. It adds itself to window.pressyloAdNetworks.
	 * @param string       $ads_txt_line    Line for ads.txt. "%s" is the number of the account.
	 * @param list<string> $forbidden_slots Places that its rules do not allow.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public string $account_label,
		public string $account_pattern,
		public string $account_help,
		public string $unit_label,
		public string $unit_pattern,
		public string $unit_help,
		public string $connector_url,
		public string $ads_txt_line,
		public array $forbidden_slots = array(),
	) {
		parent::__construct( $key, $label, $module );
	}
}
