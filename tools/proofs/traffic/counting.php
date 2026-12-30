<?php
/**
 * Two ways to count one visit, to compare them. Only for the proof.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

/**
 * Writes one message into the buffer.
 *
 * @param array<string, mixed>|null $visit Message.
 */
function pressylo_proof_count( ?array $visit ): bool {
	global $wpdb;
	if ( ! $visit || ! isset( $visit['article_id'] ) ) {
		return false;
	}
	return (bool) $wpdb->insert(
		'metric_events',
		array(
			'article_id' => (int) $visit['article_id'],
			'seconds'    => min( 3600, (int) ( $visit['seconds'] ?? 0 ) ),
			'depth'      => min( 100, (int) ( $visit['depth'] ?? 0 ) ),
			'source'     => 'direct',
			'visit_hash' => substr( hash( 'sha256', wp_json_encode( $visit ) . ( $_SERVER['REMOTE_ADDR'] ?? '' ), true ), 0, 16 ),
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
		)
	);
}

// 1. Early: answered as soon as plugins are loaded, before theme, widgets and routes.
if ( str_starts_with( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/visit-early' ) ) {
	add_action(
		'plugins_loaded',
		static function (): void {
			$ok = pressylo_proof_count( json_decode( (string) file_get_contents( 'php://input', false, null, 0, 4096 ), true ) );
			status_header( $ok ? 204 : 400 );
			exit;
		},
		0
	);
}

// 2. As a normal REST route.
add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'proof/v1',
			'/visit',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static fn( WP_REST_Request $request ) => new WP_REST_Response( null, pressylo_proof_count( $request->get_json_params() ) ? 204 : 400 ),
			)
		);
	}
);
