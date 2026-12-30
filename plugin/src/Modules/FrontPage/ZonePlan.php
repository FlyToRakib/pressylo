<?php
/**
 * One zone of a page as the editors want it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the theme declares, with what the editors changed. Whatever the theme
 * does not know falls back to its first choice.
 */
final readonly class ZonePlan {

	public const MANUAL    = 'manual';
	public const NEWEST    = 'newest';
	public const MIXED     = 'mixed';
	public const MOST_READ = 'most_read';
	public const COVERAGE  = 'coverage';
	public const LIVE      = 'live';
	public const BY_ITSELF = 'by_itself';

	public const FILL_MODES = array( self::MANUAL, self::NEWEST, self::MIXED, self::MOST_READ, self::COVERAGE, self::LIVE, self::BY_ITSELF );

	/**
	 * One zone.
	 *
	 * @param string       $key             Its name in the theme.
	 * @param string       $label           Heading that the theme gives.
	 * @param string       $name            Heading of the editors. Empty for the one of the theme.
	 * @param bool         $is_hidden       Whether it is left out.
	 * @param bool         $is_movable      Whether it can stand somewhere else.
	 * @param bool         $is_hideable     Whether it can be left out.
	 * @param string       $fill_mode       Where its articles come from.
	 * @param list<string> $fill_modes      What can be chosen.
	 * @param string       $look            How it is shown.
	 * @param list<string> $looks           What can be chosen.
	 * @param int          $count           How many articles.
	 * @param int          $min             Fewer are not enough to show it.
	 * @param int          $max             Most of them.
	 * @param int          $section_id      Only from this section. 0 for the largest that is free.
	 * @param int          $coverage_id     Special coverage. 0 for the newest.
	 * @param bool         $allows_repeats  Whether articles may stand in another zone too.
	 */
	public function __construct(
		public string $key,
		public string $label,
		public string $name,
		public bool $is_hidden,
		public bool $is_movable,
		public bool $is_hideable,
		public string $fill_mode,
		public array $fill_modes,
		public string $look,
		public array $looks,
		public int $count,
		public int $min,
		public int $max,
		public int $section_id,
		public int $coverage_id,
		public bool $allows_repeats,
	) {
	}

	/**
	 * Joins what the theme declares with what was saved.
	 *
	 * @param array<string, mixed> $declared Zone of the theme.
	 * @param array<string, mixed> $saved    Of the version. Empty for a new zone.
	 */
	public static function join( array $declared, array $saved ): self {
		$fill_modes  = array_values( array_intersect( array_map( strval( ... ), (array) ( $declared['fill_modes'] ?? array() ) ), self::FILL_MODES ) );
		$fill_modes  = $fill_modes ? $fill_modes : array( self::BY_ITSELF );
		$looks       = array_values( array_map( strval( ... ), (array) ( $declared['looks'] ?? array() ) ) );
		$first_look  = (string) ( $declared['look'] ?? $looks[0] ?? '' );
		$first_mode  = (string) ( $declared['fill_mode'] ?? ( in_array( self::NEWEST, $fill_modes, true ) ? self::NEWEST : $fill_modes[0] ) );
		$max         = max( 0, (int) ( $declared['max'] ?? $declared['count'] ?? 4 ) );
		$min         = min( $max, max( 0, (int) ( $declared['min'] ?? 0 ) ) );
		$count       = (int) ( $saved['count'] ?? $declared['count'] ?? $max );
		$is_hideable = (bool) ( $declared['is_hideable'] ?? true );
		return new self(
			key: (string) $declared['key'],
			label: (string) ( $declared['label'] ?? '' ),
			name: (string) ( $saved['name'] ?? '' ),
			is_hidden: $is_hideable && ! empty( $saved['is_hidden'] ),
			is_movable: (bool) ( $declared['is_movable'] ?? true ),
			is_hideable: $is_hideable,
			fill_mode: in_array( $saved['fill_mode'] ?? '', $fill_modes, true ) ? $saved['fill_mode'] : $first_mode,
			fill_modes: $fill_modes,
			look: in_array( $saved['look'] ?? '', $looks, true ) ? $saved['look'] : $first_look,
			looks: $looks,
			count: min( $max, max( $min, $count ) ),
			min: $min,
			max: $max,
			section_id: (int) ( $saved['section_id'] ?? 0 ),
			coverage_id: (int) ( $saved['coverage_id'] ?? 0 ),
			allows_repeats: ! empty( $saved['allows_repeats'] ),
		);
	}

	/**
	 * Whether it shows a section that can be chosen.
	 */
	public function takes_section(): bool {
		return str_starts_with( $this->key, 'section_row_' );
	}

	/**
	 * Whether editors can put articles into it.
	 */
	public function takes_articles(): bool {
		return (bool) array_intersect( array( self::MANUAL, self::MIXED ), $this->fill_modes );
	}

	/**
	 * What is saved of it.
	 *
	 * @return array<string, mixed>
	 */
	public function to_saved(): array {
		return array(
			'key'            => $this->key,
			'name'           => $this->name,
			'is_hidden'      => $this->is_hidden,
			'fill_mode'      => $this->fill_mode,
			'look'           => $this->look,
			'count'          => $this->count,
			'section_id'     => $this->section_id,
			'coverage_id'    => $this->coverage_id,
			'allows_repeats' => $this->allows_repeats,
		);
	}
}
