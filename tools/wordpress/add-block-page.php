<?php
/**
 * Adds a page with all news blocks to a test site with the sample newspaper.
 * Used by "wp eval-file".
 *
 * @package Pressylo
 */

$articles = get_posts( array( 'numberposts' => 60 ) );
$live     = array_values( array_filter( $articles, static fn( WP_Post $post ): bool => 'live_blog' === pressylo_get_article( $post )['format'] ) )[0];
$pictures = array_values( array_unique( array_filter( array_map( 'get_post_thumbnail_id', $articles ) ) ) );
$image    = static fn( int $id, string $caption ): string => sprintf(
	'<!-- wp:image {"id":%1$d,"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/><figcaption class="wp-element-caption">%3$s</figcaption></figure><!-- /wp:image -->',
	$id,
	esc_url( (string) wp_get_attachment_image_url( $id, 'large' ) ),
	esc_html( $caption )
);
$heading  = static fn( string $words ): string => "<!-- wp:heading {\"level\":3} --><h3 class=\"wp-block-heading\">{$words}</h3><!-- /wp:heading -->";
$words    = static fn( string $words ): string => "<!-- wp:paragraph --><p>{$words}</p><!-- /wp:paragraph -->";
$box      = static fn( string $name, string $inside ): string => "<!-- wp:pressylo/{$name} --><div class=\"wp-block-pressylo-{$name}\">{$inside}</div><!-- /wp:pressylo/{$name} -->";
$printed  = static fn( string $name, array $values = array() ): string => "<!-- wp:pressylo/{$name} " . ( $values ? wp_json_encode( $values ) . ' ' : '' ) . '/-->';
wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => 'news-blocks',
			'post_title'   => 'News blocks',
			'post_content' => implode(
				"\n\n",
				array(
					'<!-- wp:heading --><h2 class="wp-block-heading">In a text</h2><!-- /wp:heading -->',
					$box( 'key-points', $heading( 'Key points' ) . '<!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>The bridge opens in spring.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Ferries run until then.</li><!-- /wp:list-item --></ul><!-- /wp:list -->' ),
					$words( 'The new bridge connects both sides of the river. Until it opens, ferries carry people and goods.' ),
					$box( 'fact-box', $heading( 'The bridge in numbers' ) . $words( 'It is 6 kilometres long and has two floors.' ) ),
					$box( 'speaker-quote', $image( $pictures[0], '' ) . '<!-- wp:quote --><blockquote class="wp-block-quote">' . $words( 'Nobody has to wait for the ferry any longer.' ) . '<cite>Head of the building office</cite></blockquote><!-- /wp:quote -->' ),
					$box( 'timeline', $heading( 'March' ) . $words( 'The first stone is laid.' ) . $heading( 'November' ) . $words( 'Both ends meet in the middle.' ) ),
					$box( 'before-after', $image( $pictures[1], 'Before the works' ) . $image( $pictures[2], 'After the works' ) ),
					'<!-- wp:heading --><h2 class="wp-block-heading">Printed for each reader</h2><!-- /wp:heading -->',
					$printed( 'related-story', array( 'articleId' => $articles[0]->ID ) ),
					$printed( 'live-updates', array( 'articleId' => $live->ID ) ),
					$printed( 'article-list', array( 'title' => 'The newest' ) ),
					$printed( 'breaking-bar' ),
					$printed( 'poll' ),
					$printed( 'contact-form' ),
					$printed( 'author-list', array( 'title' => 'Our team' ) ),
				)
			),
		)
	),
	true
);
