<?php
/**
 * Where readers come from.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Groups instead of addresses, so nobody learns which page a reader was on.
 */
enum VisitSource: string {

	case Search     = 'search';
	case Discover   = 'discover';
	case News       = 'news';
	case Social     = 'social';
	case Ai         = 'ai';
	case Newsletter = 'newsletter';
	case Push       = 'push';
	case Direct     = 'direct';
	case Other      = 'other';

	/**
	 * Services by group. A name stands for the domain and everything below it.
	 */
	private const HOSTS = array(
		// The Google app shows Discover. It does not tell searches in the app apart.
		'discover' => array( 'com.google.android.googlequicksearchbox', 'discover.google.com' ),
		'news'     => array( 'news.google.com', 'news.yahoo.com', 'flipboard.com', 'smartnews.com', 'newsbreak.com', 'feedly.com', 'inoreader.com', 'dailyhunt.in', 'apple.news', 'ground.news' ),
		'ai'       => array( 'chatgpt.com', 'chat.openai.com', 'perplexity.ai', 'gemini.google.com', 'copilot.microsoft.com', 'claude.ai', 'you.com', 'deepseek.com', 'grok.com', 'meta.ai' ),
		'social'   => array( 'facebook.com', 'fb.com', 'instagram.com', 'threads.net', 'threads.com', 'twitter.com', 'x.com', 't.co', 'linkedin.com', 'lnkd.in', 'youtube.com', 'youtu.be', 'reddit.com', 'pinterest.com', 'tiktok.com', 'whatsapp.com', 'wa.me', 'telegram.org', 't.me', 'messenger.com', 'bsky.app', 'vk.com', 'snapchat.com' ),
		'search'   => array( 'bing.com', 'duckduckgo.com', 'ecosia.org', 'qwant.com', 'startpage.com', 'baidu.com', 'yandex.com', 'yandex.ru', 'search.brave.com', 'search.yahoo.com', 'naver.com', 'kagi.com' ),
	);

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Search     => __( 'Search engines', 'pressylo' ),
			self::Discover   => __( 'Google app and Discover', 'pressylo' ),
			self::News       => __( 'News services', 'pressylo' ),
			self::Social     => __( 'Social networks', 'pressylo' ),
			self::Ai         => __( 'AI services', 'pressylo' ),
			self::Newsletter => __( 'Newsletter', 'pressylo' ),
			self::Push       => __( 'Push messages', 'pressylo' ),
			self::Direct     => __( 'Direct', 'pressylo' ),
			self::Other      => __( 'Other websites', 'pressylo' ),
		};
	}

	/**
	 * Finds the group.
	 *
	 * @param string $host   Website before this one. Empty when the browser tells none.
	 * @param string $medium Word "utm_medium" of the address.
	 */
	public static function find( string $host, string $medium ): self {
		if ( in_array( $medium, array( 'email', 'newsletter' ), true ) ) {
			return self::Newsletter;
		}
		if ( 'push' === $medium ) {
			return self::Push;
		}
		if ( 'social' === $medium ) {
			return self::Social;
		}
		if ( '' === $host ) {
			return self::Direct;
		}
		foreach ( self::HOSTS as $group => $names ) {
			foreach ( $names as $name ) {
				if ( $host === $name || str_ends_with( $host, ".{$name}" ) ) {
					return self::from( $group );
				}
			}
		}
		// Google has a domain in each country.
		return 1 === preg_match( '/^(?:www\\.)?google\\.[a-z.]{2,6}$/D', $host ) ? self::Search : self::Other;
	}
}
