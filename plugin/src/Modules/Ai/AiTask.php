<?php
/**
 * What AI can be asked to do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Comments\Comments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The owner decides about each one.
 */
enum AiTask: string {
	case WritingHelp   = 'writing_help';
	case WholeArticle  = 'whole_article';
	case Translation   = 'translation';
	case ClaimCheck    = 'claim_check';
	case Preparation   = 'preparation';
	case SeoRepair     = 'seo_repair';
	case SensitiveNews = 'sensitive_news';
	case ChannelTexts  = 'channel_texts';
	case Media         = 'media';
	case Comments      = 'comments';
	case Assistant     = 'assistant';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::WritingHelp   => __( 'Headlines, short texts and better words', 'pressylo' ),
			self::WholeArticle  => __( 'Write a whole article', 'pressylo' ),
			self::Translation   => __( 'Translate an article', 'pressylo' ),
			self::ClaimCheck    => __( 'Check claims', 'pressylo' ),
			self::Preparation   => __( 'Prepare an article for publishing', 'pressylo' ),
			self::SeoRepair     => __( 'Repair what search engines miss', 'pressylo' ),
			self::SensitiveNews => __( 'Recognise sad and sensitive news', 'pressylo' ),
			self::ChannelTexts  => __( 'Texts for social networks, push and newsletters', 'pressylo' ),
			self::Media         => __( 'Describe photos and write down speech', 'pressylo' ),
			self::Comments      => __( 'Look at comments of readers', 'pressylo' ),
			self::Assistant     => __( 'Assistant', 'pressylo' ),
		};
	}

	/**
	 * What it means when it is automatic. Empty when it cannot be.
	 */
	public function get_automatic_text(): string {
		return match ( $this ) {
			self::WholeArticle  => __( 'Automations may ask for a draft. A person publishes it.', 'pressylo' ),
			self::ClaimCheck    => __( 'Texts of AI from import sources are checked before they go online without a person.', 'pressylo' ),
			self::Preparation   => __( 'Empty fields are filled in when an article is sent for approval.', 'pressylo' ),
			self::SeoRepair     => __( 'Published articles are repaired by themselves. Headline, address and facts stay as they are.', 'pressylo' ),
			self::SensitiveNews => __( 'Such articles show only our own ads.', 'pressylo' ),
			self::ChannelTexts  => __( 'The texts are there when an article is sent for approval. Newsletters get their subject and first words.', 'pressylo' ),
			default             => '',
		};
	}

	/**
	 * Whether it usually needs the strong model.
	 */
	public function is_difficult(): bool {
		return in_array( $this, array( self::WholeArticle, self::Translation, self::ClaimCheck, self::Assistant ), true );
	}
}
