<?php
/**
 * A role of the newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One of the default roles, or one that the newspaper has made.
 */
final readonly class Role {

	/**
	 * WordPress knows the role under this name.
	 */
	public const PREFIX = 'pressylo_';

	/**
	 * A role.
	 *
	 * @param string       $key         For example "section_editor".
	 * @param string       $label       Name that the newspaper has chosen. Empty for the own name of a default role.
	 * @param list<string> $permissions What it allows.
	 * @param ScopeType    $scope_type  Where it is valid when nobody chooses.
	 * @param bool         $is_custom   Made by the newspaper.
	 * @param int          $version     Raised with each change.
	 */
	public function __construct(
		public string $key,
		public string $label,
		public array $permissions,
		public ScopeType $scope_type,
		public bool $is_custom = false,
		public int $version = 0,
	) {
	}

	/**
	 * Its name in WordPress.
	 */
	public function get_wordpress_name(): string {
		return self::PREFIX . $this->key;
	}

	/**
	 * Name that people see. Only after "init".
	 */
	public function get_label(): string {
		return '' === $this->label ? DefaultRoles::get_label( $this->key ) : $this->label;
	}

	/**
	 * Rights of WordPress that belong to it. WordPress administration is never
	 * one of them.
	 *
	 * @return array<string, true>
	 */
	public function get_core_rights(): array {
		$rights = array( 'read' => true );
		foreach ( $this->permissions as $permission ) {
			$rights += array_fill_keys( self::CORE_RIGHTS[ $permission ] ?? array(), true );
		}
		return $rights;
	}

	/**
	 * What a permission means for WordPress itself.
	 */
	private const CORE_RIGHTS = array(
		'create_articles'         => array( 'edit_posts' ),
		'edit_own_articles'       => array( 'edit_posts', 'delete_posts' ),
		'edit_articles'           => array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'read_private_posts' ),
		'edit_published_articles' => array( 'edit_published_posts' ),
		'publish_articles'        => array( 'publish_posts' ),
		'delete_articles'         => array( 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts' ),
		'manage_pages'            => array( 'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages', 'read_private_pages', 'publish_pages', 'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages' ),
		'manage_sections'         => array( 'manage_categories' ),
		'manage_topics'           => array( 'manage_categories' ),
		'moderate_comments'       => array( 'moderate_comments' ),
		'upload_media'            => array( 'upload_files' ),
		'manage_media'            => array( 'upload_files' ),
		// Advertisers hand in pictures. WordPressRights allows it only in the app.
		'view_own_campaigns'      => array( 'upload_files' ),
	);
}
