<?php
/**
 * Order of the headings in a text.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The headline is heading 1. Below it no step may be left out, or people who
 * listen to a page get lost.
 */
final class HeadingOrder {

	/**
	 * Puts the headings in order.
	 *
	 * @param string $content Text of an article.
	 * @param int    $changed How many were wrong.
	 */
	public static function repair( string $content, int &$changed = 0 ): string {
		$changed = 0;
		$level   = 1;
		$blocks  = self::repair_blocks( parse_blocks( $content ), $level, $changed );
		// @phpstan-ignore argument.type (The blocks come from parse_blocks() and keep their form.)
		return $changed ? serialize_blocks( $blocks ) : $content;
	}

	/**
	 * Goes through the blocks from top to bottom.
	 *
	 * @param array<array-key, array<string, mixed>> $blocks  Blocks.
	 * @param int                                    $level   Level of the last heading.
	 * @param int                                    $changed How many were wrong.
	 * @return array<array-key, array<string, mixed>>
	 */
	private static function repair_blocks( array $blocks, int &$level, int &$changed ): array {
		foreach ( $blocks as $key => $block ) {
			if ( 'core/heading' === $block['blockName'] ) {
				$old   = (int) ( $block['attrs']['level'] ?? 2 );
				$level = max( 2, min( $old, $level + 1 ) );
				if ( $old !== $level ) {
					++$changed;
					$change                  = static fn( mixed $html ): mixed => is_string( $html ) ? preg_replace( '~(</?h)' . $old . '\\b~i', '${1}' . $level, $html ) : $html;
					$block['attrs']['level'] = $level;
					$block['innerHTML']      = $change( $block['innerHTML'] );
					$block['innerContent']   = array_map( $change, $block['innerContent'] );
					$blocks[ $key ]          = $block;
				}
			} elseif ( $block['innerBlocks'] ) {
				$blocks[ $key ]['innerBlocks'] = self::repair_blocks( $block['innerBlocks'], $level, $changed );
			}
		}
		return $blocks;
	}
}
