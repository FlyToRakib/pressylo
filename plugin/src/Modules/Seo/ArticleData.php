<?php
/**
 * Data about an article for machines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\ArticleDisplay;
use Pressylo\Modules\Articles\Corrections;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Brand\Publication;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The type follows from the story format.
 */
final class ArticleData {

	/**
	 * Result of a fact check from 1, false, to 5, true.
	 */
	private const TRUTH = array(
		'true'         => 5,
		'mostly_true'  => 4,
		'half_true'    => 3,
		'mostly_false' => 2,
		'false'        => 1,
	);

	/**
	 * What is needed.
	 *
	 * @param PublicArticles $articles    Names of an article.
	 * @param Corrections    $corrections What was wrong.
	 * @param ArticleDisplay $display     Main video or recording.
	 * @param Publication    $publication The newspaper.
	 */
	public function __construct(
		private readonly PublicArticles $articles,
		private readonly Corrections $corrections,
		private readonly ArticleDisplay $display,
		private readonly Publication $publication,
	) {
	}

	/**
	 * An article.
	 *
	 * @param PageDescription $page The article.
	 * @return array<string, mixed>
	 */
	public function describe( PageDescription $page ): array {
		$article = $page->article;
		$id      = (int) $article['id'];
		$format  = StoryFormat::tryFrom( $article['format'] ) ?? StoryFormat::Standard;
		$credit  = $this->articles->get_image_credit( $page->image_id )['credit'];
		$topics  = get_the_terms( $id, Terms::TOPIC );
		$data    = array_filter(
			array(
				'@type'            => $article['is_sponsored'] ? 'AdvertiserContentArticle' : self::get_type( $format ),
				'@id'              => $article['url'] . '#article',
				'mainEntityOfPage' => $article['url'],
				'headline'         => PageDescriber::read_text( $article['headline'] ),
				'description'      => $page->description,
				'image'            => ShareImages::describe( $page->image_id, $credit ),
				'datePublished'    => $article['published_at'],
				'dateModified'     => $article['updated_at'],
				'author'           => $this->describe_authors( $id ),
				'publisher'        => array( '@id' => PageData::get_publication_id() ),
				'articleSection'   => $article['section']['name'],
				'keywords'         => is_array( $topics ) ? array_map( Terms::get_name( ... ), array_values( $topics ) ) : array(),
				'inLanguage'       => '' === $article['language'] ? get_bloginfo( 'language' ) : $article['language'],
				'dateline'         => $article['dateline'],
				'wordCount'        => $article['is_retracted'] ? 0 : $article['word_count'],
				'isBasedOn'        => $page->url === $article['url'] ? '' : $page->url,
				'correction'       => array_map(
					static fn( array $correction ): array => array(
						'@type'         => 'CorrectionComment',
						'text'          => PageDescriber::read_text( $correction['body_html'] ),
						'datePublished' => $correction['published_at'],
					),
					$this->corrections->get_public( $id )
				),
			)
		);
		if ( $article['is_sponsored'] && ! empty( $article['sponsor']['name'] ) ) {
			$data['sponsor'] = array(
				'@type' => 'Organization',
				'name'  => $article['sponsor']['name'],
			);
		}
		if ( ! $article['is_retracted'] ) {
			$data += $this->describe_media( $page ) + $this->describe_format( $format, $article );
		}
		/**
		 * Data about an article for machines.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, mixed> $data    A part with a type of schema.org.
		 * @param array<string, mixed> $article What themes know about the article.
		 */
		$changed = apply_filters( 'pressylo_article_data', $data, $article );
		return is_array( $changed ) ? $changed : $data;
	}

	/**
	 * Type of schema.org.
	 *
	 * @param StoryFormat $format The format.
	 */
	private static function get_type( StoryFormat $format ): string {
		return match ( $format ) {
			StoryFormat::Opinion, StoryFormat::Editorial => 'OpinionNewsArticle',
			StoryFormat::Analysis                        => 'AnalysisNewsArticle',
			StoryFormat::Review                          => 'ReviewNewsArticle',
			StoryFormat::Sponsored                       => 'AdvertiserContentArticle',
			default                                      => 'NewsArticle',
		};
	}

	/**
	 * Who wrote it. Without a name it is the newspaper.
	 *
	 * @param int $id The article.
	 * @return list<array<string, mixed>>
	 */
	private function describe_authors( int $id ): array {
		$authors = array();
		foreach ( $this->articles->get_byline( $id ) as $author ) {
			$authors[] = array_filter(
				array(
					'@type'    => 'Person',
					'@id'      => '' === $author['url'] ? '' : $author['url'] . '#person',
					'name'     => $author['name'],
					'url'      => $author['url'],
					'jobTitle' => $author['job_title'],
				)
			);
		}
		return $authors ? $authors : array(
			array(
				'@type' => 'NewsMediaOrganization',
				'@id'   => PageData::get_publication_id(),
				'name'  => $this->publication->get()['name'],
				'url'   => home_url( '/' ),
			),
		);
	}

	/**
	 * Main video, recording or pictures.
	 *
	 * @param PageDescription $page The article.
	 * @return array<string, mixed>
	 */
	private function describe_media( PageDescription $page ): array {
		$media = $page->article['lead_media'];
		$kind  = (string) ( $media['kind'] ?? '' );
		if ( 'gallery' === $kind ) {
			$pictures = array();
			foreach ( $this->display->get_lead_media( $page->article['id'] )['image_ids'] as $image_id ) {
				$credit = $this->articles->get_image_credit( $image_id );
				$url    = wp_get_attachment_image_url( $image_id, 'large' );
				if ( $url ) {
					$pictures[] = array_filter(
						array(
							'@type'      => 'ImageObject',
							'contentUrl' => $url,
							'caption'    => $credit['caption'],
							'creditText' => $credit['credit'],
						)
					);
				}
			}
			return $pictures ? array( 'associatedMedia' => $pictures ) : array();
		}
		$file   = ! empty( $media['attachment_id'] ) ? (string) wp_get_attachment_url( (int) $media['attachment_id'] ) : '';
		$url    = (string) ( $media['url'] ?? '' );
		$images = ShareImages::describe( $page->image_id );
		if ( ! in_array( $kind, array( 'video', 'audio' ), true ) || ( '' === $file && '' === $url ) || ( 'video' === $kind && ! $images ) ) {
			return array();
		}
		return array(
			$kind => array_filter(
				array(
					'@type'        => 'video' === $kind ? 'VideoObject' : 'AudioObject',
					'name'         => PageDescriber::read_text( $page->article['headline'] ),
					'description'  => $page->description,
					'uploadDate'   => $page->article['published_at'],
					'thumbnailUrl' => array_column( $images, 'url' ),
					'contentUrl'   => $file,
					'embedUrl'     => '' === $file ? $url : '',
				)
			),
		);
	}

	/**
	 * What only some formats have.
	 *
	 * @param StoryFormat          $format  The format.
	 * @param array<string, mixed> $article The article.
	 * @return array<string, mixed>
	 */
	private function describe_format( StoryFormat $format, array $article ): array {
		$fields = $article['format_fields'];
		if ( StoryFormat::Review === $format && ! empty( $fields['reviewed_item'] ) ) {
			return array_filter(
				array(
					'itemReviewed' => array(
						'@type' => 'Thing',
						'name'  => $fields['reviewed_item'],
					),
					'reviewRating' => empty( $fields['rating'] ) ? array() : array(
						'@type'       => 'Rating',
						'ratingValue' => $fields['rating'],
						'bestRating'  => 5,
						'worstRating' => 0,
					),
				)
			);
		}
		if ( StoryFormat::FactCheck === $format && ! empty( $fields['claim'] ) && ! empty( $fields['verdict'] ) ) {
			$verdict = (string) $fields['verdict'];
			$rating  = array(
				'@type'         => 'Rating',
				'alternateName' => self::get_verdict_label( $verdict ),
			);
			if ( isset( self::TRUTH[ $verdict ] ) ) {
				$rating += array(
					'ratingValue' => self::TRUTH[ $verdict ],
					'bestRating'  => 5,
					'worstRating' => 1,
				);
			}
			return array(
				'review' => array(
					'@type'         => 'ClaimReview',
					'url'           => $article['url'],
					'claimReviewed' => $fields['claim'],
					'datePublished' => $article['published_at'],
					'author'        => array( '@id' => PageData::get_publication_id() ),
					'reviewRating'  => $rating,
					'itemReviewed'  => array_filter(
						array(
							'@type'  => 'Claim',
							'author' => empty( $fields['claimed_by'] ) ? array() : array(
								'@type' => 'Thing',
								'name'  => $fields['claimed_by'],
							),
						)
					),
				),
			);
		}
		return array();
	}

	/**
	 * Result of a fact check in words.
	 *
	 * @param string $verdict The result.
	 */
	private static function get_verdict_label( string $verdict ): string {
		return match ( $verdict ) {
			'true'         => __( 'True', 'pressylo' ),
			'mostly_true'  => __( 'Mostly true', 'pressylo' ),
			'half_true'    => __( 'Half true', 'pressylo' ),
			'mostly_false' => __( 'Mostly false', 'pressylo' ),
			'false'        => __( 'False', 'pressylo' ),
			default        => __( 'Not proven', 'pressylo' ),
		};
	}
}
