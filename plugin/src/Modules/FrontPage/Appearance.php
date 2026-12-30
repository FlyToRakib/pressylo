<?php
/**
 * How the website looks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Core\Container;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Brand\AccentPalette;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Newsroom\NewsroomPage;
use Pressylo\Theme\ThemeSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings of the theme, for the Newsroom. They are the theme settings of
 * WordPress, so the Customizer shows and changes the same ones. The brand
 * color is the one of the brand.
 */
final class Appearance {

	public const ACCENT = 'accent_color';

	/**
	 * Parameters of a page that shows settings before they are saved.
	 */
	private const PREVIEW = 'pressylo_look';

	private const PREVIEW_KEY = 'pressylo_look_key';

	private const NONCE = 'pressylo_look_preview';

	/**
	 * Settings that only this page shows.
	 *
	 * @var array<string, string|bool>
	 */
	private array $preview = array();

	/**
	 * What is needed.
	 *
	 * @param Brand         $brand  Has the color.
	 * @param Policy        $policy Who may try settings.
	 * @param PreparedLists $lists  The front page can have another layout.
	 */
	public function __construct(
		private readonly Brand $brand,
		private readonly Policy $policy,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'theme_mod_' . self::ACCENT, static fn(): string => $container->get( self::class )->get_accent_color() );
		add_filter(
			'pre_set_theme_mod_' . self::ACCENT,
			static function ( mixed $value ) use ( $container ): mixed {
				$color = is_string( $value ) ? strtolower( $value ) : '';
				if ( '' === self::find_color_problem( $color ) ) {
					$container->get( Brand::class )->save(
						array(
							'accent_color'      => $color,
							'accent_color_dark' => '',
						)
					);
				}
				return $value;
			}
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked when it is read.
		if ( isset( $_GET[ self::PREVIEW ] ) ) {
			add_action( 'init', static fn() => $container->get( self::class )->start_preview(), 20 );
		}
	}

	/**
	 * The brand color, or the one that somebody tries.
	 */
	public function get_accent_color(): string {
		$tried = $this->preview[ self::ACCENT ] ?? '';
		return is_string( $tried ) && '' !== $tried ? $tried : $this->brand->get_accent_color();
	}

	/**
	 * The brand color for dark pages.
	 */
	public function get_accent_color_dark(): string {
		$tried = $this->preview[ self::ACCENT ] ?? '';
		return is_string( $tried ) && '' !== $tried ? AccentPalette::create( $tried )['dark']['accent-text'] : $this->brand->get_accent_color_dark();
	}

	/**
	 * All settings with their values.
	 *
	 * @return array<string, string|bool>
	 */
	public function get_values(): array {
		$values = array();
		foreach ( ThemeSupport::get_appearance_fields() as $key => $field ) {
			$value          = self::ACCENT === $key ? $this->brand->get_accent_color() : get_theme_mod( $key, $field['default'] ?? '' );
			$values[ $key ] = 'switch' === ( $field['kind'] ?? '' ) ? (bool) $value : (string) ( is_scalar( $value ) ? $value : '' );
		}
		return $values;
	}

	/**
	 * Saves checked settings.
	 *
	 * @param array<string, string|bool> $changes New values.
	 */
	public function save( array $changes ): void {
		foreach ( $changes as $key => $value ) {
			set_theme_mod( $key, $value );
		}
		$this->lists->mark_as_old();
	}

	/**
	 * Keeps only settings that the theme knows, with values that it knows.
	 *
	 * @param array<string, mixed> $sent What was sent.
	 * @return array{0: array<string, string|bool>, 1: array<string, string>} Good values, and a sentence for each wrong one.
	 */
	public static function check( array $sent ): array {
		$fields   = ThemeSupport::get_appearance_fields();
		$values   = array();
		$problems = array();
		foreach ( $sent as $key => $value ) {
			$field   = $fields[ $key ] ?? null;
			$kind    = $field['kind'] ?? '';
			$problem = '';
			if ( 'switch' === $kind && is_bool( $value ) ) {
				$values[ $key ] = $value;
			} elseif ( 'choice' === $kind && is_string( $value ) && isset( $field['choices'][ $value ] ) ) {
				$values[ $key ] = $value;
			} elseif ( 'color' === $kind && is_string( $value ) ) {
				$color   = strtolower( $value );
				$problem = self::find_color_problem( $color );
				if ( '' === $problem ) {
					$values[ $key ] = $color;
				}
			} else {
				$problem = __( 'The theme does not know this choice.', 'pressylo' );
			}
			if ( '' !== $problem ) {
				$problems[ $key ] = $problem;
			}
		}
		return array( $values, $problems );
	}

	/**
	 * Address of the front page with a key for trying settings. The Newsroom
	 * adds the settings.
	 */
	public static function get_preview_url(): string {
		return add_query_arg( self::PREVIEW_KEY, wp_create_nonce( self::NONCE ), home_url( '/' ) );
	}

	/**
	 * Shows settings that are not saved, only to the person who tries them.
	 */
	private function start_preview(): void {
		$key  = isset( $_GET[ self::PREVIEW_KEY ] ) && is_string( $_GET[ self::PREVIEW_KEY ] ) ? sanitize_key( $_GET[ self::PREVIEW_KEY ] ) : '';
		$sent = isset( $_GET[ self::PREVIEW ] ) && is_string( $_GET[ self::PREVIEW ] ) ? json_decode( sanitize_text_field( wp_unslash( $_GET[ self::PREVIEW ] ) ), true ) : null;
		if ( ! wp_verify_nonce( $key, self::NONCE ) || ! is_array( $sent ) || ! $this->policy->can( Actor::from_request( Surface::WordPressAdmin ), 'manage_appearance' ) ) {
			return;
		}
		$this->preview = self::check( $sent )[0];
		foreach ( $this->preview as $name => $value ) {
			if ( self::ACCENT !== $name ) {
				add_filter( "theme_mod_{$name}", static fn(): string|bool => $value );
			}
		}
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		NewsroomPage::forbid_caching();
	}

	/**
	 * Why a color cannot be used.
	 *
	 * @param string $color E.g. "#b80000".
	 * @return string Empty when it is fine.
	 */
	private static function find_color_problem( string $color ): string {
		if ( 1 !== preg_match( '/^#[0-9a-f]{6}$/D', $color ) ) {
			return __( 'This is not a color.', 'pressylo' );
		}
		$readable = AccentPalette::create( $color )['light']['accent'];
		/* translators: %s: a color such as #b80000. */
		return $color === $readable ? '' : sprintf( __( 'Text in this color could not be read. The nearest good color is %s.', 'pressylo' ), $readable );
	}
}
