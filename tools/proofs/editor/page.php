<?php
/**
 * Test page: WordPress's block editor outside wp-admin, with a strict
 * security policy. Only for the proof, never part of a package.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

add_action(
	'template_redirect',
	static function (): void {
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
		if ( '/editor-proof-sign-in' === $path ) {
			// The test has no password: a sign-in that exists only on this test site.
			wp_set_auth_cookie( 1 );
			wp_safe_redirect( home_url( '/editor-proof' ) );
			exit;
		}
		if ( '/editor-proof' !== $path ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Sign in first.', 403 );
		}
		$post = get_post( (int) ( $_GET['article'] ?? 0 ) );
		if ( ! $post ) {
			$post = get_post(
				wp_insert_post(
					array(
						'post_status' => 'draft',
						'post_title'  => 'New',
					)
				)
			);
			wp_safe_redirect( home_url( '/editor-proof?article=' . $post->ID ) );
			exit;
		}

		$nonce = base64_encode( random_bytes( 18 ) );
		$style = isset( $_GET['strict'] ) ? "'self' 'nonce-$nonce'" : "'self' 'unsafe-inline'";
		// Two fixed lines that WordPress itself writes into the frame of the editor.
		$known = '';
		foreach ( array( 'window.frameElement._load()', 'document.currentScript.parentElement.remove()' ) as $line ) {
			$known .= " 'sha256-" . base64_encode( hash( 'sha256', $line, true ) ) . "'";
		}
		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: default-src 'none'; script-src 'self' 'nonce-$nonce'$known; style-src $style; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self' data:; connect-src 'self'; frame-src 'self' blob:; worker-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'" );
		header( 'X-Content-Type-Options: nosniff' );
		foreach ( array( 'wp_script_attributes', 'wp_inline_script_attributes' ) as $filter ) {
			add_filter(
				$filter,
				static function ( array $attributes ) use ( $nonce ): array {
					$attributes['nonce'] = $nonce;
					return $attributes;
				}
			);
		}

		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		$settings = get_block_editor_settings( array(), new WP_Block_Editor_Context( array( 'post' => $post ) ) );
		foreach ( array( 'wp-block-library', 'wp-format-library', 'wp-media-utils', 'wp-api-fetch', 'wp-components', 'wp-compose', 'wp-keyboard-shortcuts', 'wp-block-editor' ) as $handle ) {
			wp_enqueue_script( $handle );
		}
		wp_enqueue_script( 'editor-proof', content_url( 'editor-proof/editor.js' ), array( 'wp-block-library', 'wp-format-library', 'wp-media-utils', 'wp-api-fetch', 'wp-compose', 'wp-block-editor' ), '1', array( 'in_footer' => false ) );
		wp_add_inline_script(
			'editor-proof',
			'window.editorProof = ' . wp_json_encode(
				array(
					'id'       => $post->ID,
					'title'    => $post->post_title,
					'content'  => $post->post_content,
					'settings' => $settings,
				)
			) . ';',
			'before'
		);
		foreach ( array( 'wp-components', 'wp-block-editor', 'wp-block-editor-content', 'wp-edit-blocks', 'wp-format-library' ) as $handle ) {
			wp_enqueue_style( $handle );
		}
		wp_enqueue_style( 'editor-proof', content_url( 'editor-proof/editor.css' ), array(), '1' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Editor</title>
		<?php
		wp_print_styles();
		?>
</head>
<body>
<div id="app"></div>
		<?php
		wp_script_modules()->print_import_map();
		wp_print_scripts();
		?>
</body>
</html>
		<?php
		exit;
	},
	0
);
