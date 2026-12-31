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
// A new connection each time, because the server closes them while others work.
const ask = ( path ) =>
	fetch( SITE + path, {
		headers: { Connection: 'close' },
		signal: AbortSignal.timeout( 20000 ),
	} );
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
	isReady = await ask( '/' )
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
wp( 'rewrite', 'structure', '/%postname%/' );
wp(
	'eval',
	"add_filter( 'got_rewrite', '__return_true' ); require_once ABSPATH . 'wp-admin/includes/admin.php'; Pressylo\\Core\\Plugin::get_container()->get( Pressylo\\Modules\\Articles\\SiteAddresses::class )->choose_for_new_site(); flush_rewrite_rules();"
);
wp( 'eval-file', '/tools/add-samples.php' );
for ( const [ path, sign ] of [
	[ '/', 'pressylo-daily' ],
	[ '/newsroom/login', 'pressylo/build/' ],
] ) {
	const answer = await ask( path );
	if ( ! answer.ok || ! ( await answer.text() ).includes( sign ) ) {
		throw new Error( `${ path } does not work: ${ answer.status }` );
	}
}
process.stdout.write(
	`\nWebsite:  ${ SITE }\nNewsroom: ${ SITE }/newsroom\nUser:     owner\nPassword: ${ password }\n`
);
