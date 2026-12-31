<?php
/**
 * The words of an email that is no notification.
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
 * E.g. an invitation or an invoice. The newspaper can change them under "Texts
 * of messages". See EmailTexts.
 */
final readonly class EmailText extends Definition implements MessageWords {

	/**
	 * The words of one email.
	 *
	 * @param string                                        $key          Type of the EmailMessage, e.g. "account_invitation".
	 * @param string                                        $label        Name that people see.
	 * @param string                                        $module       Module it belongs to.
	 * @param Closure(): array{title: string, text: string} $words        Subject and text, in the language that is on now. An empty line begins a new paragraph.
	 * @param array<string, string>                         $placeholders What the words may use, each with an explanation.
	 * @param string                                        $button_label Words on the button, for the preview.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		private Closure $words,
		private array $placeholders = array(),
		public string $button_label = '',
	) {
		parent::__construct( $key, $label, $module );
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return $this->label;
	}

	/**
	 * The standard words.
	 *
	 * @param array<string, mixed> $content Not used: the values are filled in later.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The interface has it.
		return ( $this->words )();
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return $this->placeholders;
	}
}
