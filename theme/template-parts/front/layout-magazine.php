<?php
/**
 * Layout "magazine": a picture over the full width, then calm rows.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type array<string, array> $zones Each with "label", "url", "look" and "articles".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_template_part( 'template-parts/front/zones', null, array( 'top' => 'magazine' ) + $args );
