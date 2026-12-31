/**
 * Finds every text of a product that can be translated, with the hint for
 * translators and the kind of file it stands in.
 */
import { globSync, readFileSync } from 'node:fs';

const STRING = `'(?:[^'\\\\]|\\\\.)*'|"(?:[^"\\\\]|\\\\.)*"`;
const CALL = new RegExp(
	`(?<![\\w$>])(?:esc_html|esc_attr)?(__|_e|_x|_ex|_n|_nx|_n_noop|_nx_noop|x)\\(\\s*(${ STRING })\\s*(?:,\\s*(${ STRING }))?`,
	'g'
);

/**
 * What a text in quotes says in PHP or JavaScript.
 *
 * @param {string} quoted With its quotes.
 */
const read = ( quoted ) => {
	const inside = quoted.slice( 1, -1 );
	return quoted[ 0 ] === "'"
		? inside.replace( /\\(['\\])/g, '$1' )
		: inside
				.replace( /\\n/g, '\n' )
				.replace( /\\u\{?([0-9a-f]{4})\}?/gi, ( _, code ) =>
					String.fromCharCode( parseInt( code, 16 ) )
				)
				.replace( /\\(["\\$])/g, '$1' );
};

/**
 * Texts by key (context, end of transmission, text), as WordPress stores them.
 *
 * @param {string[]} patterns Files.
 * @return {Map<string, {text: string, many: string, context: string, hint: string, isScript: boolean, isPhp: boolean}>} The texts.
 */
export const findTexts = ( patterns ) => {
	const found = new Map();
	// The same order on every computer.
	const files = patterns
		.flatMap( ( pattern ) => globSync( pattern ) )
		.map( ( file ) => file.replaceAll( '\\', '/' ) )
		.sort();
	for ( const file of files ) {
		const source = readFileSync( file, 'utf8' );
		for ( const match of source.matchAll( CALL ) ) {
			const [ , kind, first, second ] = match;
			const text = read( first );
			const isMany = kind.startsWith( '_n' );
			const many = isMany && second ? read( second ) : '';
			const after = source.slice( match.index, match.index + 1500 );
			const hasContext = [ '_x', '_ex', 'x' ].includes( kind );
			const context = hasContext && second ? read( second ) : '';
			const before = source.slice(
				Math.max( 0, match.index - 260 ),
				match.index
			);
			const hint = /translators:\s*([^*]*?)\s*(?:\*\/|\n)[^;]*$/i.exec(
				before
			);
			if ( ! text || ( isMany && ! many ) || ! after ) {
				continue;
			}
			const key = context ? `${ context }\u0004${ text }` : text;
			const old = found.get( key ) ?? {
				text,
				many,
				context,
				hint: '',
				isScript: false,
				isPhp: false,
			};
			found.set( key, {
				...old,
				many: old.many || many,
				hint: old.hint || ( hint?.[ 1 ] ?? '' ),
				isPhp: old.isPhp || file.endsWith( '.php' ),
				isScript: old.isScript || ! file.endsWith( '.php' ),
			} );
		}
	}
	return found;
};

export const PRODUCTS = {
	pressylo: {
		folder: 'plugin/languages',
		files: [
			'plugin/pressylo.php',
			'plugin/uninstall.php',
			'plugin/{src,templates}/**/*.php',
			'plugin/app/**/*.{ts,tsx}',
			'plugin/assets/**/*.js',
		],
	},
	'pressylo-daily': {
		folder: 'theme/languages',
		files: [ 'theme/**/*.php', 'theme/assets/js/*.js' ],
	},
};
