<?php
/**
 * An event that automations and webhooks may use.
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
 * Its payload holds ids, never personal data.
 */
final readonly class PublicEvent extends Definition {

	/**
	 * What an add-on tells about it.
	 *
	 * @param string $key         Name of the event, without "pressylo_".
	 * @param string $label       Name that people see, e.g. "An article was published".
	 * @param string $module      Module it belongs to.
	 * @param bool   $has_article Whether the payload has "article_id".
	 * @param bool   $is_once     Whether it counts only once for an article.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public bool $has_article = false,
		public bool $is_once = false,
	) {
		parent::__construct( $key, $label, $module );
	}
}
