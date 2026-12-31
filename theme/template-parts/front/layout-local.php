<?php
/**
 * Layout "local": the newest beside the lead, then all parts of the area.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array<string, array> $zones Each with "label", "url", "look" and "articles".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_template_part( 'template-parts/front/zones', null, array( 'top' => 'local' ) + $args );
