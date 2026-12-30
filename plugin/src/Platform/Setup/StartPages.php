<?php
/**
 * Pages that each newspaper needs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Platform\Settings\SettingsRepository;
use WP_Privacy_Policy_Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes them once. What a person must write or check stays a draft.
 */
final class StartPages {

	/**
	 * What is needed.
	 *
	 * @param SetupProgress      $progress Pages that exist already.
	 * @param SettingsRepository $settings Where the website looks for the pages.
	 * @param Brand              $brand    Name of the newspaper.
	 */
	public function __construct(
		private readonly SetupProgress $progress,
		private readonly SettingsRepository $settings,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Makes the pages that are missing.
	 *
	 * @param int $user_id Who asked for it.
	 * @return array<string, int> New pages by their use.
	 */
	public function create_missing( int $user_id ): array {
		$chosen = $this->settings->get( Publication::SECTION );
		$old    = $this->progress->read()['page_ids'];
		$new    = array();
		$places = array();
		foreach ( $this->get_pages() as $key => $page ) {
			$field = "{$key}_page_id";
			$known = 'privacy' === $key ? (int) get_option( 'wp_page_for_privacy_policy' ) : (int) ( $chosen[ $field ] ?? $old[ $key ] ?? 0 );
			if ( $known && get_post( $known ) ) {
				continue;
			}
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'      => 'page',
						'post_status'    => $page['is_ready'] ? 'publish' : 'draft',
						'post_title'     => $page['title'],
						'post_content'   => $page['content'],
						'post_author'    => $user_id,
						'comment_status' => 'closed',
					)
				)
			);
			if ( ! $id ) {
				continue;
			}
			$new[ $key ] = $id;
			if ( 'privacy' === $key ) {
				update_option( 'wp_page_for_privacy_policy', $id );
			} elseif ( array_key_exists( $field, $chosen ) ) {
				$places[ $field ] = $id;
			}
		}
		if ( $places ) {
			$this->settings->update( Publication::SECTION, $places );
		}
		return $new;
	}

	/**
	 * The pages with their first words.
	 *
	 * @return array<string, array{title: string, content: string, is_ready: bool}>
	 */
	private function get_pages(): array {
		$name  = $this->brand->get_name();
		$write = static fn( string ...$texts ): string => implode( "\n\n", array_map( static fn( string $text ): string => '<!-- wp:paragraph --><p>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->', $texts ) );
		return array(
			'about'       => array(
				'title'    => __( 'About us', 'pressylo' ),
				'content'  => $write(
					/* translators: %s: name of the newspaper. */
					sprintf( __( '%s reports what matters to its readers.', 'pressylo' ), $name ),
					__( 'Write here who you are, where you report from, who owns the newspaper and who pays for it. Readers and search engines trust a newspaper that says this openly.', 'pressylo' )
				),
				'is_ready' => false,
			),
			'contact'     => array(
				'title'    => __( 'Contact', 'pressylo' ),
				'content'  => $write( __( 'Do you have a question or did you find a mistake? Write to us.', 'pressylo' ) ) . "\n\n<!-- wp:pressylo/contact-form /-->",
				'is_ready' => true,
			),
			'team'        => array(
				'title'    => __( 'Our team', 'pressylo' ),
				'content'  => $write( __( 'These people write for you.', 'pressylo' ) ) . "\n\n<!-- wp:pressylo/author-list /-->",
				'is_ready' => true,
			),
			'rules'       => array(
				'title'    => __( 'Editorial rules', 'pressylo' ),
				'content'  => $write(
					__( 'We check facts before we publish them and name our sources, unless a source needs protection.', 'pressylo' ),
					__( 'We ask people for their view before we report something about them.', 'pressylo' ),
					__( 'We keep news, opinion and advertising apart and label each of them.', 'pressylo' ),
					__( 'Write here how you use AI, how you handle gifts and conflicts of interest, and who decides in the end.', 'pressylo' )
				),
				'is_ready' => false,
			),
			'corrections' => array(
				'title'    => __( 'How we correct mistakes', 'pressylo' ),
				'content'  => $write(
					__( 'When we get something wrong, we correct it as soon as we know. The article then says what was wrong and when we changed it.', 'pressylo' ),
					__( 'Did you find a mistake? Please tell us through the contact page.', 'pressylo' )
				),
				'is_ready' => true,
			),
			'privacy'     => array(
				'title'    => __( 'Privacy', 'pressylo' ),
				'content'  => self::get_privacy_text(),
				'is_ready' => false,
			),
		);
	}

	/**
	 * The draft that WordPress and all plugins write together.
	 */
	private static function get_privacy_text(): string {
		if ( ! class_exists( WP_Privacy_Policy_Content::class ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		}
		return WP_Privacy_Policy_Content::get_default_content( true, false );
	}
}
