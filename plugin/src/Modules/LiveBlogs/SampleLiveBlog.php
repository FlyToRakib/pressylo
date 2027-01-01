<?php
/**
 * Entries for the sample newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A new owner sees at once what a live blog looks like.
 */
final class SampleLiveBlog {

	/**
	 * Minutes ago, whether it is a key moment, and the words in English and Bangla.
	 */
	private const ENTRIES = array(
		array( 95, true, 'Rain begins', 'বৃষ্টি শুরু', 'The first heavy showers reach the north.', 'উত্তরে প্রথম ভারী বৃষ্টি নেমেছে।' ),
		array( 60, false, '', '', 'Two morning trains wait at their stations. Travellers get tea.', 'সকালের দুটি ট্রেন স্টেশনে অপেক্ষা করছে। যাত্রীরা চা পাচ্ছেন।' ),
		array( 25, true, 'Schools close', 'স্কুল বন্ধ', 'Schools in four districts stay closed today.', 'চার জেলার স্কুল আজ বন্ধ থাকবে।' ),
		array( 5, false, '', '', 'The weather office expects less rain from the evening.', 'আবহাওয়া অফিস বলছে, সন্ধ্যা থেকে বৃষ্টি কমবে।' ),
	);

	/**
	 * What is needed.
	 *
	 * @param LiveBlogs            $live    The work.
	 * @param LiveUpdateRepository $updates The entries.
	 */
	public function __construct(
		private readonly LiveBlogs $live,
		private readonly LiveUpdateRepository $updates,
	) {
	}

	/**
	 * Fills a sample live blog.
	 *
	 * @param int    $article_id The article.
	 * @param string $language   "bn" or "en".
	 */
	public function add( int $article_id, string $language ): void {
		$is_bangla = 'bn' === $language;
		foreach ( self::ENTRIES as list( $minutes, $is_key_moment, $title, $title_bangla, $text, $text_bangla ) ) {
			$this->updates->insert(
				array(
					'article_id'        => $article_id,
					'headline'          => $is_bangla ? $title_bangla : $title,
					'body'              => $is_bangla ? $text_bangla : $text,
					'image_id'          => 0,
					'video_url'         => '',
					'author_profile_id' => 0,
					'is_key_moment'     => $is_key_moment,
					'is_pinned'         => false,
					'published_at'      => gmdate( 'Y-m-d H:i:s', time() - $minutes * MINUTE_IN_SECONDS ),
				)
			);
		}
		$this->live->change(
			$article_id,
			array(
				'status'     => LiveBlogStatus::Live->value,
				'started_at' => gmdate( 'Y-m-d H:i:s', time() - 95 * MINUTE_IN_SECONDS ),
			)
		);
	}
}
