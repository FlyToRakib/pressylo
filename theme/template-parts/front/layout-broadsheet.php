<?php
/**
 * Layout "broadsheet": three columns like a printed newspaper.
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

get_template_part( 'template-parts/front/zones', null, array( 'top' => 'broadsheet' ) + $args );
