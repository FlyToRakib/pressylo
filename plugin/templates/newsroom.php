<?php
/**
 * The page on which the app runs.
 *
 * @var array{name: string, color_mode: string, manifest_url: string, icon_url: string, dark_icon_url: string, start: array<string, mixed>, assets: Pressylo\Platform\Newsroom\NewsroomAssets} $page
 *
 * @package Pressylo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-color-mode="<?php echo esc_attr( $page['color_mode'] ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
	<meta name="color-scheme" content="light dark">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" media="(prefers-color-scheme: light)" content="#ffffff">
	<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#1e2128">
	<title><?php echo esc_html( $page['name'] ); ?></title>
	<link rel="icon" href="<?php echo esc_url( $page['icon_url'] ); ?>">
	<?php if ( '' !== $page['dark_icon_url'] ) : ?>
		<link rel="icon" media="(prefers-color-scheme: dark)" href="<?php echo esc_url( $page['dark_icon_url'] ); ?>">
	<?php endif; ?>
	<link rel="apple-touch-icon" href="<?php echo esc_url( $page['icon_url'] ); ?>">
	<?php if ( '' !== $page['manifest_url'] ) : ?>
		<link rel="manifest" href="<?php echo esc_url( $page['manifest_url'] ); ?>" crossorigin="use-credentials">
	<?php endif; ?>
	<?php
	// Runs before anything is drawn, so a dark screen never flashes white.
	wp_print_inline_script_tag( "(function(root){var isDark=root.dataset.colorMode==='dark'||(root.dataset.colorMode!=='light'&&matchMedia('(prefers-color-scheme: dark)').matches);root.dataset.colorMode=isDark?'dark':'light';})(document.documentElement);" );
	$page['assets']->print_styles();
	?>
</head>
<body>
	<div id="pressylo"><div id="pressylo-loading" class="grid min-h-dvh place-items-center text-muted" role="status"><?php esc_html_e( 'Loading…', 'pressylo' ); ?></div></div>
	<div id="pressylo-problem" hidden class="p-6 text-center" role="alert"><p><?php esc_html_e( 'The Newsroom could not be loaded completely. Please check your internet connection.', 'pressylo' ); ?></p><p class="mt-3"><a class="font-semibold text-accent-text underline" href=""><?php esc_html_e( 'Try again', 'pressylo' ); ?></a></p></div>
	<noscript><p class="p-6 text-center"><?php esc_html_e( 'The Newsroom needs JavaScript. Please switch it on in your browser, or open this page in another browser.', 'pressylo' ); ?></p></noscript>
	<?php
	// A file that does not arrive would leave "Loading" on the screen for ever.
	wp_print_inline_script_tag( "addEventListener('error',function(event){if(event.target.tagName==='SCRIPT'&&document.getElementById('pressylo-loading')){document.getElementById('pressylo').hidden=true;document.getElementById('pressylo-problem').hidden=false;}},true);" );
	wp_print_inline_script_tag( 'window.pressyloStart = ' . wp_json_encode( $page['start'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';' );
	$page['assets']->print_scripts();
	?>
</body>
</html>
