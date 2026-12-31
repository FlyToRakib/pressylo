/**
 * A preview for people: plugin, theme and the sample newspaper in Docker on this
 * computer. It needs only Docker and the two zips.
 *
 * node tools/release/preview/start.mjs <folder with the zips>
 * node tools/release/preview/start.mjs stop
 */
import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const SITE = 'http://127.0.0.1:8090';
const zips = process.argv[ 2 ] ?? 'dist';
const compose = ( ...args ) =>
	execFileSync(
		'docker',
		[
			'compose',
			'--file',
			fileURLToPath( new URL( 'compose.yml', import.meta.url ) ),
			...args,
		],
		{ stdio: 'inherit', env: { ...process.env, ZIPS: resolve( zips ) } }
	);
const wp = ( ...args ) =>
	compose( 'run', '--rm', '--no-TTY', 'tool', 'wp', ...args );

if ( zips === 'stop' ) {
	compose( 'down', '--volumes' );
	process.exit();
}
compose( 'up', '--detach' );
let isReady = false;
for ( let attempt = 0; attempt < 60 && ! isReady; attempt++ ) {
	await new Promise( ( done ) => setTimeout( done, 1000 ) );
	isReady = await fetch( SITE )
		.then( ( { status } ) => status < 500 )
		.catch( () => false );
}
const password = randomUUID();
wp(
	'core',
	'install',
	`--url=${ SITE }`,
	'--title=Preview newspaper',
	'--admin_user=owner',
	`--admin_password=${ password }`,
	'--admin_email=owner@example.com',
	'--skip-email'
);
// The setup of a new newspaper stays for the person who looks at it.
wp( 'plugin', 'install', '/zips/pressylo.zip', '--activate', '--force' );
wp( 'theme', 'install', '/zips/pressylo-daily.zip', '--activate', '--force' );
wp( 'user', 'update', 'owner', `--user_pass=${ password }`, '--skip-email' );
wp( 'eval-file', '/tools/add-samples.php' );
wp( 'rewrite', 'flush', '--hard' );
for ( const [ path, sign ] of [
	[ '/', 'pressylo-daily' ],
	[ '/newsroom/login', 'pressylo/build/' ],
] ) {
	const answer = await fetch( SITE + path );
	if ( ! answer.ok || ! ( await answer.text() ).includes( sign ) ) {
		throw new Error( `${ path } does not work: ${ answer.status }` );
	}
}
process.stdout.write(
	`\nWebsite:  ${ SITE }\nNewsroom: ${ SITE }/newsroom\nUser:     owner\nPassword: ${ password }\n`
);
