<?php
/**
 * What happened to an email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * States of an email in the log.
 */
enum EmailStatus: string {
	case Queued     = 'queued';
	case Sending    = 'sending';
	case Sent       = 'sent';
	case Failed     = 'failed';
	case Held       = 'held';
	case Suppressed = 'suppressed';
	case Bounced    = 'bounced';
}
