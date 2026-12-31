<?php
/**
 * The design of all emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One column with the brand of the publication, as a page and as plain text.
 */
final class EmailLayout {

	private const RIGHT_TO_LEFT = '/^(ar|he|fa|ur|ps|sd|ckb|ug|azb|haz)(_|$)/';

	/**
	 * What is needed.
	 *
	 * @param Brand $brand Name, logo and color.
	 */
	public function __construct( private readonly Brand $brand ) {
	}

	/**
	 * The email as a page.
	 *
	 * @param EmailMessage $message The email.
	 */
	public function create_page( EmailMessage $message ): string {
		$logo  = $this->brand->get_picture_url( 'logo' );
		$email = array(
			'message'   => $message,
			'name'      => $this->brand->get_name(),
			// Many mail programs cannot show WebP.
			'logo_url'  => 1 === preg_match( '/\.(png|jpe?g)$/i', $logo ) ? $logo : '',
			'color'     => $this->brand->get_accent_color(),
			'dark'      => $this->brand->get_accent_color_dark(),
			'direction' => 1 === preg_match( self::RIGHT_TO_LEFT, $message->locale ) ? 'rtl' : 'ltr',
			'language'  => str_replace( '_', '-', $message->locale ),
		);
		ob_start();
		require dirname( PRESSYLO_FILE ) . '/templates/email.php';
		return (string) ob_get_clean();
	}

	/**
	 * The same as plain text.
	 *
	 * @param EmailMessage $message The email.
	 */
	public function create_text( EmailMessage $message ): string {
		$parts = $message->lines;
		$facts = array();
		foreach ( $message->facts as $label => $value ) {
			$facts[] = "{$label}: {$value}";
		}
		if ( $facts ) {
			$parts[] = implode( "\n", $facts );
		}
		if ( '' !== $message->button_url ) {
			$parts[] = "{$message->button_label}:\n{$message->button_url}";
		}
		$parts[] = "-- \n" . $this->brand->get_name() . "\n" . home_url( '/' );
		return implode( "\n\n", $parts ) . "\n";
	}
}
