/**
 * Loads Google Analytics after the reader agreed in the consent plugin of the
 * website, and not before.
 */
{
	const id = window.pressyloGoogleTag;
	let isStarted = false;

	const start = () => {
		if (
			isStarted ||
			typeof window.wp_has_consent !== 'function' ||
			! window.wp_has_consent( 'statistics' )
		) {
			return;
		}
		isStarted = true;
		window.dataLayer = window.dataLayer ?? [];
		window.gtag = function () {
			// Google reads the arguments themselves, not a list of them.
			window.dataLayer.push( arguments );
		};
		window.gtag( 'js', new Date() );
		window.gtag( 'config', id );
		const script = document.createElement( 'script' );
		script.async = true;
		script.src = `https://www.googletagmanager.com/gtag/js?id=${ id }`;
		document.head.append( script );
	};
	document.addEventListener( 'wp_listen_for_consent_change', start );
	window.addEventListener( 'load', start );
}
