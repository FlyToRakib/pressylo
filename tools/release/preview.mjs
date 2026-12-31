/**
 * A preview on this computer from the two zips, without a server and without a
 * database: WordPress Playground. It also proves that the preview on
 * WordPress.org works.
 *
 * node preview.mjs <folder with the zips> [--check]
 */
import { execFileSync, spawn } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [ zips, isCheck ] = process.argv.slice( 2 );
const blueprint = JSON.parse(
	readFileSync(
		new URL( 'wordpress-org/blueprints/blueprint.json', import.meta.url )
	)
);
// The same steps, with the files from here instead of WordPress.org.
for ( const step of blueprint.steps ) {
	for ( const key of [ 'pluginData', 'themeData' ] ) {
		if ( step[ key ] ) {
			step[ key ] = {
				resource: 'bundled',
				path: `/${ step[ key ].slug }.zip`,
			};
		}
	}
}
const folder = mkdtempSync( join( tmpdir(), 'pressylo-preview-' ) );
mkdirSync( folder, { recursive: true } );
for ( const name of [ 'pressylo.zip', 'pressylo-daily.zip' ] ) {
	writeFileSync(
		join( folder, name ),
		readFileSync( resolve( zips, name ) )
	);
}
writeFileSync( join( folder, 'blueprint.json' ), JSON.stringify( blueprint ) );
const playground = [
	'--yes',
	'@wp-playground/cli@3',
	'server',
	'--port=9400',
	'--blueprint-may-read-adjacent-files',
	`--blueprint=${ join( folder, 'blueprint.json' ) }`,
];
if ( ! isCheck ) {
	execFileSync( 'npx', playground, { stdio: 'inherit', shell: true } );
} else {
	const server = spawn( 'npx', playground, { stdio: 'inherit' } );
	let result = 1;
	for ( let attempt = 0; attempt < 60; attempt++ ) {
		await new Promise( ( done ) => setTimeout( done, 3000 ) );
		const read = async ( path ) => {
			const answer = await fetch( `http://127.0.0.1:9400${ path }` );
			return answer.ok ? answer.text() : `Error ${ answer.status }`;
		};
		const [ front, newsroom ] = await Promise.all( [
			read( '/' ),
			read( '/newsroom' ),
		] ).catch( () => [ '', '' ] );
		if ( front ) {
			const isGood =
				front.includes( 'pressylo-daily' ) &&
				newsroom.includes( 'pressylo/build/app' );
			process.stdout.write(
				isGood
					? 'OK the preview works\n'
					: `FAILED\n${ front.slice( 0, 1500 ) }\n${ newsroom.slice( 0, 1500 ) }\n`
			);
			result = isGood ? 0 : 1;
			break;
		}
	}
	server.kill();
	process.exit( result );
}
