<?php
/**
 * What the newspaper can tell about data.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A draft for the privacy page. WordPress shows it in its guide.
 */
final class PrivacyText {

	/**
	 * Hands it to WordPress.
	 */
	public static function add(): void {
		$lines = array(
			__( 'Visits: we count which articles are read, without cookies and without names. The internet address is turned into a code that changes every day, and is not stored.', 'pressylo' ),
			__( 'Reader accounts: we store name, email address, saved articles and what somebody follows, until the account is deleted.', 'pressylo' ),
			__( 'Newsletters: we store the email address and when it was confirmed, until somebody leaves the newsletter.', 'pressylo' ),
			__( 'News tips: we store them encrypted. Only a few editors can read them.', 'pressylo' ),
			__( 'Push messages: we store the address that the browser gives us, until somebody ends them.', 'pressylo' ),
			__( 'Services: name here the services that you have connected, for example for email, ads, statistics or AI, and what they receive.', 'pressylo' ),
		);
		/**
		 * Lines of the draft for the privacy page.
		 *
		 * @since 1.0.0
		 *
		 * @param list<string> $lines Sentences.
		 */
		$lines = (array) apply_filters( 'pressylo_privacy_lines', $lines );
		wp_add_privacy_policy_content( 'Pressylo', '<p>' . implode( '</p><p>', array_map( 'esc_html', $lines ) ) . '</p>' );
	}
}
