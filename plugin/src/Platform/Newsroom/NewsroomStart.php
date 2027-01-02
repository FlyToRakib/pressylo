<?php
/**
 * What the app knows from the first moment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Locale;
use Pressylo\Core\Installation;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Role;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Auth\SecuritySettings;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Rest\ActionRoutes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Written into the page, so the app starts without asking the server again.
 */
final class NewsroomStart {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries   All modules.
	 * @param RoleRepository      $roles        All roles.
	 * @param NewsroomAddress     $address      Where the Newsroom is.
	 * @param Brand               $brand        Name, logo and color.
	 * @param ActionRunner        $runner       Runs actions.
	 * @param Policy              $policy       Who may do what.
	 * @param SecuritySettings    $security     Rules for passwords.
	 * @param Installation        $installation Knows whether this is a copy.
	 * @param ModuleRegistry      $modules      Which modules are on.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly RoleRepository $roles,
		private readonly NewsroomAddress $address,
		private readonly Brand $brand,
		private readonly ActionRunner $runner,
		private readonly Policy $policy,
		private readonly SecuritySettings $security,
		private readonly Installation $installation,
		private readonly ModuleRegistry $modules,
	) {
	}

	/**
	 * For the pages before signing in. Everybody on the internet can read this.
	 *
	 * @param string $return_path Page to open afterwards.
	 * @param string $return_url  The same, for a page of the website.
	 * @return array<string, mixed>
	 */
	public function describe_sign_in( string $return_path, string $return_url ): array {
		return $this->describe_place() + array(
			'return_path'     => $return_path,
			'return_url'      => $return_url,
			'password_length' => $this->security->get_password_length(),
			'website_url'     => home_url( '/' ),
		);
	}

	/**
	 * For the app.
	 *
	 * @return array<string, mixed>
	 */
	public function describe_app(): array {
		$this->registries->load();
		$actor = Actor::from_request( Surface::Newsroom );
		return $this->describe_place() + array(
			'request_key'       => wp_create_nonce( 'wp_rest' ),
			'account'           => $this->runner->run( 'accounts.get_own_account', array(), $actor ),
			'is_copy'           => ! $this->installation->is_original_site(),
			'preferences'       => UserPreferences::get( $actor->user_id ),
			'role_labels'       => array_map( static fn( Role $role ): string => $role->get_label(), $this->roles->get_all() ),
			'settings_sections' => $this->describe_settings( $actor ),
			'modules'           => array_keys( $this->modules->get_enabled() ),
			'admin_url'         => current_user_can( 'edit_posts' ) ? admin_url() : '',
			'website_url'       => home_url( '/' ),
			'sign_out_url'      => $this->address->get_url( 'login' ),
			/**
			 * More that the Newsroom needs from its first moment on.
			 *
			 * @since 1.0.0
			 *
			 * @param array<string, mixed> $values By name. Small, because it stands in every page.
			 */
			...apply_filters( 'pressylo_newsroom_start', array() ),
		);
	}

	/**
	 * Where we are.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_place(): array {
		return array(
			'version'            => PRESSYLO_VERSION,
			'newsroom_url'       => $this->address->get_url(),
			'has_nice_addresses' => NewsroomAddress::has_nice_addresses(),
			'rest_url'           => rest_url( ActionRoutes::REST_NAMESPACE ),
			'media_url'          => rest_url( 'wp/v2/media' ),
			'is_secure'          => is_ssl(),
			'locale'             => determine_locale(),
			'is_rtl'             => is_rtl(),
			'timezone'           => self::name_time_zone( wp_timezone_string() ),
			'first_day_of_week'  => (int) get_option( 'start_of_week', 1 ),
			'languages'          => self::list_languages(),
			'publication_name'   => $this->brand->get_name(),
			'publication_letter' => $this->brand->get_initial(),
			'logo_url'           => $this->brand->get_picture_url( 'logo' ),
			'logo_dark_url'      => $this->brand->get_picture_url( 'logo_dark' ),
			'mark_url'           => $this->brand->get_picture_url( 'mark', 150 ),
		);
	}

	/**
	 * WordPress can have a plain distance such as "+06:00". Older browsers only
	 * know names. The signs of these are the other way round.
	 *
	 * @param string $zone From WordPress.
	 */
	private static function name_time_zone( string $zone ): string {
		if ( 1 !== preg_match( '/^([+-])(\d{2}):00$/', $zone, $found ) ) {
			return $zone;
		}
		$hours = (int) $found[2];
		return 0 === $hours ? 'UTC' : 'Etc/GMT' . ( '+' === $found[1] ? '-' : '+' ) . $hours;
	}

	/**
	 * Languages of the website, each with its own name.
	 *
	 * @return list<array{string, string}>
	 */
	private static function list_languages(): array {
		$languages = array( array( 'en_US', 'English' ) );
		foreach ( get_available_languages() as $locale ) {
			if ( 'en_US' === $locale ) {
				continue;
			}
			$name        = class_exists( Locale::class ) ? Locale::getDisplayLanguage( $locale, $locale ) : false;
			$languages[] = array( $locale, is_string( $name ) && '' !== $name ? mb_convert_case( $name, MB_CASE_TITLE ) : $locale );
		}
		return $languages;
	}

	/**
	 * Settings that the person may open.
	 *
	 * @param Actor $actor Who is signed in.
	 * @return list<array{key: string, label: string}>
	 */
	private function describe_settings( Actor $actor ): array {
		$allowed = array_filter( $this->registries->settings_sections->get_all(), fn( SettingsSection $section ): bool => $this->policy->can( $actor, $section->permission ) );
		return array_map(
			static fn( SettingsSection $section ): array => array(
				'key'   => $section->key,
				'label' => $section->label,
			),
			array_values( $allowed )
		);
	}
}
