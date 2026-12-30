<?php
/**
 * Robots that visit websites.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read in the official documents of their owners on 30 December 2026. The list
 * comes with the plugin, never from outside.
 */
final class RobotCatalog {

	/**
	 * Purpose, owner and official description by name.
	 */
	public const ROBOTS = array(
		'Googlebot'            => array( 'search', 'Google', 'https://developers.google.com/search/docs/crawling-indexing/google-common-crawlers' ),
		'Bingbot'              => array( 'search', 'Microsoft Bing', 'https://www.bing.com/webmasters/help/which-crawlers-does-bing-use-8c184ec0' ),
		'Applebot'             => array( 'search', 'Apple', 'https://support.apple.com/en-us/119829' ),
		'Amzn-SearchBot'       => array( 'search', 'Amazon', 'https://developer.amazon.com/amazonbot' ),
		'OAI-SearchBot'        => array( 'ai_search', 'OpenAI, ChatGPT', 'https://developers.openai.com/api/docs/bots' ),
		'Claude-SearchBot'     => array( 'ai_search', 'Anthropic, Claude', 'https://support.claude.com/en/articles/8896518' ),
		'PerplexityBot'        => array( 'ai_search', 'Perplexity', 'https://docs.perplexity.ai/guides/bots' ),
		'MistralAI-Index'      => array( 'ai_search', 'Mistral', 'https://docs.mistral.ai/robots' ),
		'meta-webindexer'      => array( 'ai_search', 'Meta', 'https://developers.facebook.com/docs/sharing/webmasters/web-crawlers' ),
		'ChatGPT-User'         => array( 'user_request', 'OpenAI, ChatGPT', 'https://developers.openai.com/api/docs/bots' ),
		'Claude-User'          => array( 'user_request', 'Anthropic, Claude', 'https://support.claude.com/en/articles/8896518' ),
		'Perplexity-User'      => array( 'user_request', 'Perplexity', 'https://docs.perplexity.ai/guides/bots' ),
		'MistralAI-User'       => array( 'user_request', 'Mistral', 'https://docs.mistral.ai/robots' ),
		'meta-externalfetcher' => array( 'user_request', 'Meta', 'https://developers.facebook.com/docs/sharing/webmasters/web-crawlers' ),
		'Amzn-User'            => array( 'user_request', 'Amazon', 'https://developer.amazon.com/amazonbot' ),
		'GPTBot'               => array( 'training', 'OpenAI', 'https://developers.openai.com/api/docs/bots' ),
		'ClaudeBot'            => array( 'training', 'Anthropic', 'https://support.claude.com/en/articles/8896518' ),
		'Google-Extended'      => array( 'training', 'Google', 'https://developers.google.com/search/docs/crawling-indexing/google-common-crawlers' ),
		'Applebot-Extended'    => array( 'training', 'Apple', 'https://support.apple.com/en-us/119829' ),
		'meta-externalagent'   => array( 'training', 'Meta', 'https://developers.facebook.com/docs/sharing/webmasters/web-crawlers' ),
		'MistralAI-Training'   => array( 'training', 'Mistral', 'https://docs.mistral.ai/robots' ),
		'Amazonbot'            => array( 'training', 'Amazon', 'https://developer.amazon.com/amazonbot' ),
		'CCBot'                => array( 'training', 'Common Crawl', 'https://commoncrawl.org/ccbot' ),
	);

	/**
	 * Their owners say that these may not follow robots.txt.
	 */
	private const MAY_IGNORE = array( 'ChatGPT-User', 'Perplexity-User', 'meta-externalfetcher', 'Amzn-User' );

	/**
	 * For the settings.
	 *
	 * @return list<array{name: string, purpose: string, owner: string, url: string, may_ignore: bool}>
	 */
	public static function describe(): array {
		$robots = array();
		foreach ( self::ROBOTS as $name => list( $purpose, $owner, $url ) ) {
			$robots[] = array(
				'name'       => $name,
				'purpose'    => $purpose,
				'owner'      => $owner,
				'url'        => $url,
				'may_ignore' => in_array( $name, self::MAY_IGNORE, true ),
			);
		}
		return $robots;
	}
}
