<?php
/**
 * What stands on one photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything is optional but the headline.
 */
final readonly class CardContent {

	/**
	 * Content.
	 *
	 * @param string         $headline     The headline, or what was said.
	 * @param string[]       $marked_words Words of it in color.
	 * @param string         $label        Section or the like.
	 * @param CardPhoto|null $photo        Main photo.
	 * @param CardPhoto|null $second_photo For the design with two.
	 * @param CardPhoto|null $portrait     Who said or wrote it.
	 * @param string         $person_name  Name of this person.
	 * @param string         $person_role  Job of this person.
	 * @param string         $number       Number of the day.
	 * @param string         $text         What it means.
	 * @param string         $date         Date in words.
	 * @param string         $sponsor      Who pays for it.
	 * @param string[]       $headlines    For the list of top stories.
	 * @param bool           $is_public    False prints "Not published" on it.
	 * @param bool           $is_rtl       Whether the page runs from right to left.
	 */
	public function __construct(
		public string $headline,
		public array $marked_words = array(),
		public string $label = '',
		public ?CardPhoto $photo = null,
		public ?CardPhoto $second_photo = null,
		public ?CardPhoto $portrait = null,
		public string $person_name = '',
		public string $person_role = '',
		public string $number = '',
		public string $text = '',
		public string $date = '',
		public string $sponsor = '',
		public array $headlines = array(),
		public bool $is_public = true,
		public bool $is_rtl = false,
	) {
	}

	/**
	 * All its words, to look for letters that no font has.
	 */
	public function get_words(): string {
		return implode( ' ', array( $this->headline, $this->label, $this->person_name, $this->person_role, $this->number, $this->text, $this->date, $this->sponsor, ...$this->headlines ) );
	}
}
