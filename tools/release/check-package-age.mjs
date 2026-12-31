/**
 * Packages that enter the plugin or build it must be public for seven days. A
 * package with a hidden attack is usually found in that time.
 *
 * node check-package-age.mjs
 */
import { readFileSync } from 'node:fs';

const DAYS = 7;
const read = ( file ) => JSON.parse( readFileSync( file, 'utf8' ) );

const fromNpm = Object.entries( read( 'package-lock.json' ).packages )
	.filter( ( [ path, { resolved } ] ) => path && resolved )
	.map( ( [ path, { name, version } ] ) => ( {
		name: name ?? path.split( 'node_modules/' ).at( -1 ),
		version,
	} ) );
const fromPackagist = [ 'composer.lock', 'plugin/composer.lock' ].flatMap(
	( file ) => {
		const { packages, 'packages-dev': tools } = read( file );
		return [ ...packages, ...tools ];
	}
);

const youngest = Date.now() - DAYS * 24 * 3600 * 1000;
const tooYoung = fromPackagist
	.filter( ( { time } ) => time && new Date( time ).getTime() > youngest )
	.map( ( { name, version, time } ) => `${ name } ${ version } (${ time })` );

const names = [ ...new Set( fromNpm.map( ( { name } ) => name ) ) ];
const look = async ( name ) => {
	const answer = await fetch(
		`https://registry.npmjs.org/${ name.replace( '/', '%2F' ) }`
	);
	if ( ! answer.ok ) {
		throw new Error( `${ name }: status ${ answer.status }` );
	}
	const { time } = await answer.json();
	for ( const { version } of fromNpm.filter(
		( one ) => one.name === name
	) ) {
		if ( ! time[ version ] ) {
			tooYoung.push( `${ name } ${ version } (gone)` );
		} else if ( new Date( time[ version ] ).getTime() > youngest ) {
			tooYoung.push( `${ name } ${ version } (${ time[ version ] })` );
		}
	}
};
// Some at the same time.
const workers = Array.from( { length: 20 }, async () => {
	while ( names.length ) {
		await look( names.pop() );
	}
} );
await Promise.all( workers );

process.stdout.write(
	tooYoung.length
		? `Younger than ${ DAYS } days:\n${ tooYoung.join( '\n' ) }\n`
		: `OK ${ fromNpm.length + fromPackagist.length } packages are older than ${ DAYS } days\n`
);
process.exit( tooYoung.length ? 1 : 0 );
