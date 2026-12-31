<?php
/**
 * The roles that every newspaper has at first.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Planned in docs/pressylo.md, Section 10.1. A role may name permissions of
 * modules that are switched off.
 */
final class DefaultRoles {

	public const OWNER  = 'owner';
	public const READER = 'reader';

	/**
	 * Every permission. The Owner has all of them.
	 */
	private const PERMISSIONS = array(
		'access_newsroom',
		...self::WRITING,
		...self::EDITING,
		...self::PUBLISHING,
		...self::SITE,
		...self::AUDIENCE,
		...self::ADVERTISING,
		...self::AUTOMATION,
		...self::ADMINISTRATION,
		'approve_copy_edit',
		'approve_fact_check',
		'manage_ad_money',
		'manage_media',
		'moderate_comments',
		'submit_items',
		'view_news_tips',
		'view_own_campaigns',
	);

	private const WRITING        = array( 'create_articles', 'edit_own_articles', 'submit_pitches', 'upload_media', 'use_ai' );
	private const EDITING        = array( 'edit_articles', 'edit_seo', 'share_previews', 'view_analytics' );
	private const PUBLISHING     = array( 'edit_published_articles', 'publish_articles', 'publish_breaking_news', 'unpublish_articles', 'delete_articles', 'manage_corrections', 'set_embargo', 'manage_assignments', 'approve_section_edit', 'approve_legal_review', 'spike_articles', 'manage_live_blogs', 'create_photocards' );
	private const SITE           = array( 'manage_workflows', 'manage_front_page', 'manage_breaking_bar', 'manage_coverage', 'manage_pages', 'manage_menus', 'manage_sections', 'manage_topics', 'manage_epaper', 'manage_polls', 'manage_authors', 'manage_desks', 'view_staff_analytics' );
	private const AUDIENCE       = array( 'manage_newsletters', 'send_newsletters', 'view_subscribers', 'manage_push', 'publish_social', 'manage_photocard_templates' );
	private const ADVERTISING    = array( 'manage_own_orders', 'manage_campaigns', 'approve_creatives', 'manage_ad_slots', 'manage_ad_networks', 'manage_advertisers', 'view_ad_reports', 'manage_classifieds' );
	private const AUTOMATION     = array( 'manage_automations', 'manage_ai', 'manage_imports', 'trust_import_sources', 'allow_automatic_publishing', 'manage_api', 'connect_ai_apps', 'publish_through_ai_apps' );
	private const ADMINISTRATION = array( 'manage_appearance', 'manage_readers', 'manage_redirects', 'manage_search_access', 'manage_people', 'manage_roles', 'manage_settings', 'manage_cache', 'view_audit_log', 'export_data', 'view_health' );

	/**
	 * All of them.
	 *
	 * @return array<string, Role> By key.
	 */
	public static function get_all(): array {
		$newsroom = array( 'access_newsroom' );
		$chief    = array( ...$newsroom, ...self::WRITING, ...self::EDITING, ...self::PUBLISHING, ...self::SITE, ...self::AUDIENCE, 'approve_copy_edit', 'approve_fact_check', 'manage_media', 'moderate_comments', 'view_audit_log', 'view_news_tips' );
		$roles    = array(
			new Role( self::OWNER, '', self::PERMISSIONS, ScopeType::All ),
			new Role( 'newsroom_admin', '', array_values( array_diff( self::PERMISSIONS, array( 'manage_ad_money' ) ) ), ScopeType::All ),
			new Role( 'editor_in_chief', '', $chief, ScopeType::All ),
			new Role( 'managing_editor', '', array( ...$newsroom, ...self::WRITING, ...self::EDITING, ...self::PUBLISHING, 'approve_copy_edit', 'approve_fact_check', 'manage_breaking_bar', 'manage_coverage', 'manage_front_page', 'manage_media', 'manage_topics', 'view_staff_analytics' ), ScopeType::All ),
			new Role( 'section_editor', '', array( ...$newsroom, ...self::WRITING, ...self::EDITING, ...self::PUBLISHING, 'approve_copy_edit' ), ScopeType::Section ),
			new Role( 'copy_editor', '', array( ...$newsroom, ...self::EDITING, 'approve_copy_edit', 'use_ai' ), ScopeType::All ),
			new Role( 'fact_checker', '', array( ...$newsroom, 'approve_fact_check' ), ScopeType::All ),
			new Role( 'reporter', '', array( ...$newsroom, ...self::WRITING, 'view_analytics' ), ScopeType::Own ),
			new Role( 'contributor', '', array( ...$newsroom, 'edit_own_articles', 'upload_media' ), ScopeType::Own ),
			new Role( 'photo_editor', '', array( ...$newsroom, 'upload_media', 'manage_media', 'create_photocards' ), ScopeType::All ),
			new Role( 'audience_editor', '', array( ...$newsroom, ...self::AUDIENCE, 'create_photocards', 'edit_seo', 'manage_redirects', 'use_ai', 'view_analytics' ), ScopeType::All ),
			new Role( 'community_moderator', '', array( ...$newsroom, 'moderate_comments', 'view_news_tips' ), ScopeType::All ),
			new Role( 'advertising_manager', '', array( ...$newsroom, ...self::ADVERTISING, 'manage_ad_money', 'upload_media', 'view_audit_log', 'view_own_campaigns' ), ScopeType::All ),
			new Role( 'advertising_sales', '', array( ...$newsroom, 'manage_own_orders', 'view_ad_reports', 'upload_media', 'view_own_campaigns' ), ScopeType::Own ),
			new Role( 'advertiser', '', array( ...$newsroom, 'view_own_campaigns' ), ScopeType::Advertiser ),
			new Role( self::READER, '', array(), ScopeType::Own ),
		);
		return array_column( $roles, null, 'key' );
	}

	/**
	 * Name that people see. Only after "init", when texts can be translated.
	 *
	 * @param string $key Its key.
	 */
	public static function get_label( string $key ): string {
		return match ( $key ) {
			self::OWNER           => __( 'Owner', 'pressylo' ),
			'newsroom_admin'      => __( 'Newsroom Administrator', 'pressylo' ),
			'editor_in_chief'     => __( 'Editor-in-Chief', 'pressylo' ),
			'managing_editor'     => __( 'Managing Editor', 'pressylo' ),
			'section_editor'      => __( 'Section Editor', 'pressylo' ),
			'copy_editor'         => __( 'Copy Editor', 'pressylo' ),
			'fact_checker'        => __( 'Fact-Checker', 'pressylo' ),
			'reporter'            => __( 'Reporter', 'pressylo' ),
			'contributor'         => __( 'Contributor', 'pressylo' ),
			'photo_editor'        => __( 'Photo Editor', 'pressylo' ),
			'audience_editor'     => __( 'Audience Editor', 'pressylo' ),
			'community_moderator' => __( 'Community Moderator', 'pressylo' ),
			'advertising_manager' => __( 'Advertising Manager', 'pressylo' ),
			'advertising_sales'   => __( 'Advertising Sales', 'pressylo' ),
			'advertiser'          => __( 'Advertiser', 'pressylo' ),
			self::READER          => __( 'Reader', 'pressylo' ),
			default               => $key,
		};
	}
}
