<?php
/**
 * Blocks for news, in the text and in any theme.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boxes hold normal blocks of WordPress, so the text stays readable without this
 * plugin. All others are printed when the page is made. A theme can bring its own
 * file "pressylo/blocks/{name}.php" for them.
 */
final class NewsBlocks {

	private const EDITOR = 'pressylo-blocks';
	private const STYLE  = 'pressylo-block-style';
	private const SCRIPT = 'pressylo-before-after';

	/**
	 * Lets WordPress know them.
	 */
	public static function register(): void {
		add_action( 'init', self::add_blocks( ... ) );
		add_filter( 'block_categories_all', self::add_category( ... ) );
	}

	/**
	 * Registers all blocks.
	 */
	private static function add_blocks(): void {
		$folder  = dirname( PRESSYLO_FILE );
		$file    = "{$folder}/build/blocks.asset.php";
		$built   = is_readable( $file ) ? require $file : array(
			'dependencies' => array(),
			'version'      => PRESSYLO_VERSION,
		);
		$address = static function ( string $name ): string|false {
			$url = plugins_url( $name, PRESSYLO_FILE );
			return '' === $url ? false : $url;
		};
		wp_register_script( self::EDITOR, $address( 'build/blocks.js' ), array_values( array_unique( array_merge( $built['dependencies'], array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components' ) ) ) ), $built['version'], true );
		wp_register_style( self::STYLE, plugins_url( 'assets/blocks.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION );
		wp_register_script(
			self::SCRIPT,
			$address( 'assets/before-after.js' ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		$blocks = array( ...self::describe_boxes(), ...self::describe_printed() );
		foreach ( $blocks as $name => $block ) {
			$settings = array(
				'api_version'           => 3,
				'title'                 => $block['title'],
				'description'           => $block['description'],
				'category'              => 'pressylo',
				'icon'                  => $block['icon'],
				'attributes'            => array_map( static fn( array $field ): array => array_intersect_key( $field, array_flip( array( 'type', 'default' ) ) ), $block['fields'] ?? array() ),
				'supports'              => array(
					'anchor' => true,
					'html'   => false,
				),
				'editor_script_handles' => array( self::EDITOR ),
				'style_handles'         => array( self::STYLE ),
			);
			if ( 'before-after' === $name ) {
				$settings['view_script_handles'] = array( self::SCRIPT );
			}
			if ( ! isset( $block['template'] ) ) {
				$settings['render_callback'] = static fn( array $values ): string => self::print( $name, $values );
			}
			register_block_type( "pressylo/{$name}", $settings );
		}
		wp_add_inline_script( self::EDITOR, 'window.pressyloBlocks=' . wp_json_encode( $blocks, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	}

	/**
	 * Our own group in the list of blocks.
	 *
	 * @param mixed $categories Groups of WordPress and others.
	 * @return list<array<string, mixed>>
	 */
	private static function add_category( mixed $categories ): array {
		return array(
			array(
				'slug'  => 'pressylo',
				'title' => __( 'News', 'pressylo' ),
			),
			...array_values( is_array( $categories ) ? $categories : array() ),
		);
	}

	/**
	 * Boxes with normal blocks inside.
	 *
	 * @return array<string, array<string, mixed>> "template" is what stands in a new one: name, values and what is inside.
	 */
	private static function describe_boxes(): array {
		$heading = static fn( string $words, string $hint = '' ): array => array(
			'core/heading',
			array_filter(
				array(
					'level'       => 3,
					'content'     => $words,
					'placeholder' => $hint,
				)
			),
		);
		return array(
			'key-points'    => array(
				'title'       => __( 'Key points', 'pressylo' ),
				'description' => __( 'The most important things in three to five short sentences.', 'pressylo' ),
				'icon'        => 'editor-ul',
				'template'    => array( $heading( __( 'Key points', 'pressylo' ) ), array( 'core/list' ) ),
			),
			'fact-box'      => array(
				'title'       => __( 'Fact box', 'pressylo' ),
				'description' => __( 'Background, numbers or a short portrait beside the story.', 'pressylo' ),
				'icon'        => 'info-outline',
				'template'    => array( $heading( '', __( 'What is it about?', 'pressylo' ) ), array( 'core/paragraph' ) ),
			),
			'speaker-quote' => array(
				'title'       => __( 'Quote with speaker', 'pressylo' ),
				'description' => __( 'A sentence with the picture and name of the person who said it.', 'pressylo' ),
				'icon'        => 'format-quote',
				'template'    => array( array( 'core/image' ), array( 'core/quote', array(), array( array( 'core/paragraph', array( 'placeholder' => __( 'What was said', 'pressylo' ) ) ) ) ) ),
			),
			'timeline'      => array(
				'title'       => __( 'Timeline', 'pressylo' ),
				'description' => __( 'What happened when. Each heading is one moment.', 'pressylo' ),
				'icon'        => 'backup',
				'template'    => array( $heading( '', __( 'Day or time', 'pressylo' ) ), array( 'core/paragraph' ), $heading( '', __( 'Day or time', 'pressylo' ) ), array( 'core/paragraph' ) ),
			),
			'before-after'  => array(
				'title'       => __( 'Before and after', 'pressylo' ),
				'description' => __( 'Two pictures of the same place. Readers move the border between them.', 'pressylo' ),
				'icon'        => 'image-flip-horizontal',
				'template'    => array( array( 'core/image' ), array( 'core/image' ) ),
				'is_fixed'    => true,
			),
		);
	}

	/**
	 * Blocks that are printed when the page is made.
	 *
	 * @return array<string, array<string, mixed>> "fields" are what the editor asks for.
	 */
	private static function describe_printed(): array {
		$article = array(
			'articleId' => array(
				'type'    => 'integer',
				'default' => 0,
				'control' => 'article',
				'label'   => __( 'Article', 'pressylo' ),
			),
		);
		$count   = static fn( int $usual, int $most ): array => array(
			'count' => array(
				'type'    => 'integer',
				'default' => $usual,
				'control' => 'number',
				'most'    => $most,
				'label'   => __( 'How many', 'pressylo' ),
			),
		);
		$title   = array(
			'title' => array(
				'type'    => 'string',
				'default' => '',
				'control' => 'text',
				'label'   => __( 'Heading', 'pressylo' ),
			),
		);
		return array(
			'related-story'   => array(
				'title'       => __( 'Related story', 'pressylo' ),
				'description' => __( 'Leads to one other article. It disappears when that article is taken away.', 'pressylo' ),
				'icon'        => 'admin-links',
				'fields'      => $article,
			),
			'article-list'    => array(
				'title'       => __( 'List of articles', 'pressylo' ),
				'description' => __( 'The newest articles, of all sections or of one.', 'pressylo' ),
				'icon'        => 'list-view',
				'fields'      => $title + array(
					'sectionId' => array(
						'type'    => 'integer',
						'default' => 0,
						'control' => 'section',
						'label'   => __( 'Section', 'pressylo' ),
					),
				) + $count( 5, 20 ),
			),
			'live-updates'    => array(
				'title'       => __( 'Live entries', 'pressylo' ),
				'description' => __( 'The newest entries of a live blog.', 'pressylo' ),
				'icon'        => 'rss',
				'fields'      => $article + $count( 3, 10 ),
			),
			'author-list'     => array(
				'title'       => __( 'Our team', 'pressylo' ),
				'description' => __( 'All authors with a public page.', 'pressylo' ),
				'icon'        => 'groups',
				'fields'      => $title,
			),
			'ad-slot'         => array(
				'title'       => __( 'Ad slot', 'pressylo' ),
				'description' => __( 'A place for ads that your ad team made. Without an ad nobody sees it.', 'pressylo' ),
				'icon'        => 'money-alt',
				'fields'      => array(
					'slotId' => array(
						'type'    => 'integer',
						'default' => 0,
						'control' => 'ad-slot',
						'label'   => __( 'Place', 'pressylo' ),
					),
				),
			),
			'poll'            => array(
				'title'       => __( 'Poll', 'pressylo' ),
				'description' => __( 'One question to readers. Make it under “Polls” first.', 'pressylo' ),
				'icon'        => 'chart-bar',
				'fields'      => array(
					'pollId' => array(
						'type'    => 'integer',
						'default' => 0,
						'control' => 'poll',
						'label'   => __( 'Poll', 'pressylo' ),
					),
				),
			),
			'contact-form'    => array(
				'title'       => __( 'Contact form', 'pressylo' ),
				'description' => __( 'Readers write to you. It comes as an email.', 'pressylo' ),
				'icon'        => 'format-chat',
			),
			'newsletter-form' => array(
				'title'       => __( 'Newsletter', 'pressylo' ),
				'description' => __( 'The form to sign up. Without a newsletter nobody sees it.', 'pressylo' ),
				'icon'        => 'email',
			),
			'breaking-bar'    => array(
				'title'       => __( 'Breaking news', 'pressylo' ),
				'description' => __( 'What is breaking now, for themes without a place for it.', 'pressylo' ),
				'icon'        => 'megaphone',
			),
			'byline'          => array(
				'title'       => __( 'Names of the authors', 'pressylo' ),
				'description' => __( 'Who wrote this article, for themes that show only the account.', 'pressylo' ),
				'icon'        => 'admin-users',
			),
			'correction'      => array(
				'title'       => __( 'Corrections of this article', 'pressylo' ),
				'description' => __( 'For themes without a place for corrections.', 'pressylo' ),
				'icon'        => 'edit-page',
			),
		);
	}

	/**
	 * Prints a block with the file of the theme, or our own.
	 *
	 * @param string               $name   Name of the block.
	 * @param array<string, mixed> $values What the editor chose.
	 */
	private static function print( string $name, array $values ): string {
		$found = locate_template( "pressylo/blocks/{$name}.php" );
		ob_start();
		load_template( '' === $found ? dirname( PRESSYLO_FILE ) . "/templates/blocks/{$name}.php" : $found, false, $values );
		$html = trim( (string) ob_get_clean() );
		return '' === $html ? '' : sprintf( "<div %s>\n%s\n</div>", get_block_wrapper_attributes(), $html );
	}
}
