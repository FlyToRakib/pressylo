/**
 * Opens every kind of page as a reader and looks at what search engines and
 * people get. Used with other themes and plugins.
 *
 * node visit-pages.mjs <addresses.json> <name of the try> [a word that must be on the article]
 */
import { readFileSync } from 'node:fs';

const [ addresses, label, word ] = process.argv.slice( 2 );
const problems = [];
// Things of which a page may have only one, whoever writes it.
const ONLY_ONE = {
	title: /<title[\s>]/gi,
	canonical: /<link[^>]+rel=["']canonical["']/gi,
	description: /<meta[^>]+name=["']description["']/gi,
	'og:title': /<meta[^>]+property=["']og:title["']/gi,
	robots: /<meta[^>]+name=["']robots["']/gi,
};

for ( const [ name, address ] of Object.entries(
	JSON.parse( readFileSync( addresses ) )
) ) {
	if ( ! address ) {
		continue;
	}
	const answer = await fetch( address );
	const text = await answer.text();
	const isMissing = name === 'missing' || name === 'not_found';
	if ( ! isMissing && answer.status !== 200 ) {
		problems.push( `${ name }: status ${ answer.status } at ${ address }` );
		continue;
	}
	if ( ! text.includes( '</html>' ) ) {
		problems.push( `${ name }: the page ends too early` );
	}
	// Pictures in the page may have titles, too.
	const head = text.slice( 0, text.search( /<\/head>/i ) );
	for ( const [ what, pattern ] of Object.entries( ONLY_ONE ) ) {
		const { length } = head.match( pattern ) ?? [];
		if ( length > 1 ) {
			problems.push( `${ name }: ${ length } times ${ what }` );
		}
	}
	if ( name === 'article' && word && ! text.includes( word ) ) {
		problems.push( `${ name }: "${ word }" is missing` );
	}
}

process.stdout.write(
	problems.length
		? `FAILED ${ label }\n  ${ problems.join( '\n  ' ) }\n`
		: `OK ${ label }\n`
);
process.exit( problems.length ? 1 : 0 );
