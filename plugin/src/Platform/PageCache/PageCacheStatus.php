<?php
/**
 * What the owner sees about speed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Extension\CdnProvider;
use Pressylo\Extension\PageCacheProvider;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The caches in use, their problems and what was cleared last.
 */
final class PageCacheStatus {

	/**
	 * What is needed.
	 *
	 * @param PageCaches       $caches     Caches in use.
	 * @param Cloudflare       $cloudflare The network that we connect.
	 * @param PageCacheCleaner $cleaner    What was cleared.
	 */
	public function __construct(
		private readonly PageCaches $caches,
		private readonly Cloudflare $cloudflare,
		private readonly PageCacheCleaner $cleaner,
	) {
	}

	/**
	 * Everything.
	 *
	 * @return array<string, mixed>
	 */
	public function describe(): array {
		return array(
			'plugins'              => array_map(
				static fn( PageCacheProvider $plugin ): array => array(
					'key'     => $plugin->get_key(),
					'label'   => $plugin->get_label(),
					'problem' => $plugin->find_problem(),
				),
				$this->caches->get_active_plugins()
			),
			'networks'             => array_map(
				static fn( CdnProvider $network ): array => array(
					'key'   => $network->get_key(),
					'label' => $network->get_label(),
				),
				$this->caches->get_connected_networks()
			),
			'cloudflare'           => $this->cloudflare->is_connected() ? $this->cloudflare->describe() : null,
			'is_behind_cloudflare' => self::is_behind_cloudflare(),
			'is_litespeed_server'  => self::is_litespeed_server(),
			'rules'                => array_map(
				static fn( array $rule ): array => array(
					'description' => $rule['description'],
					'expression'  => $rule['expression'],
				),
				$this->cloudflare->get_rules()
			),
			'pictures'             => PictureWork::find(),
			'problems'             => $this->find_problems(),
			'cleared'              => $this->cleaner->get_log(),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'plugins'              => InputFields::describe_list(
				array(
					'key'     => $text,
					'label'   => $text,
					'problem' => $text,
				)
			),
			'networks'             => InputFields::describe_list(
				array(
					'key'   => $text,
					'label' => $text,
				)
			),
			'cloudflare'           => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'domain'    => $text,
					'key_end'   => $text,
					'has_rules' => InputFields::flag(),
				),
				'required'   => array( 'domain', 'key_end', 'has_rules' ),
			),
			'is_behind_cloudflare' => InputFields::flag(),
			'is_litespeed_server'  => InputFields::flag(),
			'rules'                => InputFields::describe_list(
				array(
					'description' => $text,
					'expression'  => $text,
				)
			),
			'pictures'             => InputFields::describe_list(
				array(
					'work' => InputFields::choice( array( 'smaller', 'late' ) ),
					'by'   => array(
						'type'  => 'array',
						'items' => $text,
					),
				)
			),
			'problems'             => array(
				'type'  => 'array',
				'items' => $text,
			),
			'cleared'              => InputFields::describe_list(
				array(
					'cleared_at' => $text,
					'page_count' => array( 'type' => 'integer' ),
					'address'    => $text,
					'is_all'     => InputFields::flag(),
					'network'    => array(
						'type' => 'string',
						'enum' => array( '', 'waiting', 'done', 'failed' ),
					),
				)
			),
		);
	}

	/**
	 * What does not work.
	 *
	 * @return list<string> Sentences for the owner.
	 */
	public function find_problems(): array {
		$plugins  = $this->caches->get_active_plugins();
		$problems = array_values( array_filter( array_map( static fn( PageCacheProvider $plugin ): string => $plugin->find_problem(), $plugins ) ) );
		if ( count( $plugins ) > 1 ) {
			/* translators: %s: names of plugins. */
			$problems[] = sprintf( __( 'Two plugins keep pages at the same time: %s. Switch all but one off.', 'pressylo' ), implode( ', ', array_map( static fn( PageCacheProvider $plugin ): string => $plugin->get_label(), $plugins ) ) );
		}
		if ( 'failed' === ( $this->cleaner->get_log()[0]['network'] ?? '' ) ) {
			$problems[] = __( 'Changed pages could not be cleared from the network. Readers may still see old pages. Open "Speed" and clear everything.', 'pressylo' );
		}
		if ( $this->cloudflare->is_connected() && defined( 'LSCWP_V' ) && get_option( 'litespeed.conf.cdn-cloudflare' ) ) {
			$problems[] = __( 'Both Pressylo and LiteSpeed Cache are connected with Cloudflare. Switch it off in LiteSpeed Cache under CDN, so only one of them clears pages there.', 'pressylo' );
		}
		return array( ...$problems, ...PictureWork::find_problems() );
	}

	/**
	 * What would make the website faster.
	 *
	 * @return list<string> Sentences for the owner.
	 */
	public function find_advice(): array {
		if ( self::is_behind_cloudflare() && ! $this->cloudflare->is_connected() ) {
			return array( __( 'The website runs through Cloudflare, but it keeps no pages there. Connect it on the page "Speed".', 'pressylo' ) );
		}
		if ( $this->caches->get_active_plugins() || $this->caches->get_connected_networks() ) {
			return array();
		}
		return array(
			self::is_litespeed_server()
				? __( 'No cache keeps finished pages. This server is a LiteSpeed server, so the free plugin LiteSpeed Cache makes the website much faster.', 'pressylo' )
				: __( 'No cache keeps finished pages. Connect Cloudflare or install a cache plugin, and the website becomes much faster.', 'pressylo' ),
		);
	}

	/**
	 * Whether this request came through Cloudflare.
	 */
	private static function is_behind_cloudflare(): bool {
		return isset( $_SERVER['HTTP_CF_RAY'] );
	}

	/**
	 * Whether the server can keep pages for LiteSpeed Cache.
	 */
	private static function is_litespeed_server(): bool {
		return str_contains( isset( $_SERVER['SERVER_SOFTWARE'] ) && is_string( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '', 'litespeed' );
	}
}
