/**
 * Load test with the finished zips. Starts one size of server, raises the load
 * step by step, and notes the highest that it answers well: 95% within half a
 * second, no errors.
 *
 * Usage: node run.mjs <small|medium|large>
 */
import { execFileSync } from 'node:child_process';
import { chmodSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';

const SIZES = {
	small: {
		CORES: '0',
		DATABASE_MEMORY: '700m',
		DATABASE_BUFFER: '128M',
		PHP_MEMORY: '900m',
		CHILDREN: '8',
	},
	medium: {
		CORES: '0,1',
		DATABASE_MEMORY: '1500m',
		DATABASE_BUFFER: '512M',
		PHP_MEMORY: '2500m',
		CHILDREN: '16',
	},
	large: {
		CORES: '0-2',
		DATABASE_MEMORY: '3g',
		DATABASE_BUFFER: '1G',
		PHP_MEMORY: '5g',
		CHILDREN: '32',
	},
};
const size = process.argv[ 2 ];
const env = {
	...process.env,
	...SIZES[ size ],
	COMPOSE_FILE: 'tools/load/compose.yml',
	COMPOSE_PROJECT_NAME: 'load',
};
const run = ( command, args, options = {} ) =>
	execFileSync( command, args, { env, encoding: 'utf8', ...options } );
const docker = ( ...args ) => run( 'docker', args );
const wp = ( ...args ) =>
	docker(
		'run',
		'--rm',
		'--network',
		'load_default',
		'--volumes-from',
		'load-php-1',
		'--user',
		'82:82',
		'-e',
		'WORDPRESS_DB_HOST=database',
		'-e',
		'WORDPRESS_DB_USER=root',
		'-e',
		'WORDPRESS_DB_PASSWORD=root',
		'-e',
		'WORDPRESS_DB_NAME=wordpress',
		'wordpress:cli-php8.3',
		'wp',
		'--path=/var/www/html',
		...args
	);
const sql = ( text ) =>
	docker(
		'compose',
		'exec',
		'-T',
		'database',
		'mysql',
		'-proot',
		'-N',
		'wordpress',
		'-e',
		text
	);
const print = ( text ) => process.stdout.write( `${ text }\n` );
const wait = ( seconds ) =>
	new Promise( ( done ) => setTimeout( done, seconds * 1000 ) );

docker( 'compose', 'up', '-d', '--quiet-pull' );
for ( let n = 0; n < 60; n++ ) {
	const answer = await fetch( 'http://127.0.0.1:8080/' ).catch( () => null );
	if ( answer && answer.status < 500 ) {
		break;
	}
	await wait( 1 );
}
wp(
	'core',
	'install',
	'--url=http://127.0.0.1:8080',
	'--title=Load',
	'--admin_user=owner',
	`--admin_password=${ crypto.randomUUID() }`,
	'--admin_email=owner@example.com',
	'--skip-email'
);
// No loopback inside of the containers. The timed work runs at the end.
wp( 'config', 'set', 'DISABLE_WP_CRON', 'true', '--raw' );
wp( 'plugin', 'install', '/repository/dist/pressylo.zip', '--activate' );
wp( 'theme', 'install', '/repository/dist/pressylo-daily.zip', '--activate' );
wp( 'eval-file', '/repository/tools/wordpress/switch-modules-on.php' );
wp( 'eval-file', '/repository/tools/wordpress/add-samples.php' );
const site = wp( 'eval-file', '/repository/tools/load/prepare.php' );
if ( ! JSON.parse( site ).live.includes( '/uploads/' ) ) {
	throw new Error( `There is no file of the live blog: ${ site }` );
}

mkdirSync( 'results', { recursive: true } );
chmodSync( 'results', 0o777 );
writeFileSync( 'results/site.json', site );
const load = ( KIND, RATE = 0 ) => {
	docker(
		'run',
		'--rm',
		'--network',
		'host',
		'--cpuset-cpus',
		'3',
		'-e',
		`KIND=${ KIND }`,
		'-e',
		`RATE=${ RATE }`,
		'-v',
		`${ process.cwd() }/tools/load:/load:ro`,
		'-v',
		`${ process.cwd() }/results:/results`,
		'grafana/k6:1.3.0',
		'run',
		'--quiet',
		'/load/load.js'
	);
	return JSON.parse( readFileSync( 'results/last.json', 'utf8' ) );
};
const isGood = ( { high, wrong, dropped } ) =>
	high <= 500 && wrong < 0.1 && dropped < 1;
/*
 * Readers wait for pages and the live blog, so those must be fast. Nobody waits
 * for the counting of visits: it must only take all of them, without errors.
 */
const isGoodForReaders = ( { kinds, wrong, dropped } ) =>
	Math.max( kinds.pages, kinds.live ) <= 500 && wrong < 0.1 && dropped < 1;
const lineOfAll = ( name, asked, result ) =>
	print(
		`| ${ name } | ${ asked } | ${ result.perSecond } | ${ result.middle } ms | pages ${ result.kinds.pages } ms, live ${ result.kinds.live } ms, visits ${ result.kinds.visits } ms | ${ result.wrong }%, not sent ${ result.dropped }% | ${ isGoodForReaders( result ) ? 'ok' : '**too much**' } |`
	);
const line = ( name, asked, result ) =>
	print(
		`| ${ name } | ${ asked } | ${ result.perSecond } | ${ result.middle } ms | ${ result.high } ms | ${ result.wrong }% | ${ isGood( result ) ? 'ok' : '**too much**' } |`
	);

print(
	`\n### ${ size }: ${ SIZES[ size ].CORES } (cores), ${ SIZES[ size ].CHILDREN } PHP processes\n\n| | Asked per second | Answered | Middle | 95% | Errors | |\n|---|---|---|---|---|---|---|`
);
load( 'pages', 20 );
const STEPS = {
	pages: [ 170, 500, 1500 ],
	live: [ 500, 1500 ],
	uncached: [ 10, 20, 40, 80, 160 ],
	visits: [ 50, 100, 170, 300, 500 ],
};
for ( const [ kind, steps ] of Object.entries( STEPS ) ) {
	for ( const step of steps ) {
		const result = load( kind, step );
		line( kind, step, result );
		if ( ! isGood( result ) ) {
			break;
		}
		await wait( 1 );
	}
	await wait( 3 );
}
// The steps before end with too much on purpose. The server has to finish that first.
await wait( 25 );
const together = load( 'together' );
lineOfAll( '**10,000 readers together**', '170 + 500 + 170', together );
await wait( 3 );
lineOfAll( '**Peak together**', '500 + 500 + 170', load( 'peak' ) );
const kept = Number(
	sql( 'SELECT COUNT(*) FROM wp_pressylo_metric_events' ).trim()
);
const started = Date.now();
wp( 'cron', 'event', 'run', '--due-now' );
const left = Number(
	sql( 'SELECT COUNT(*) FROM wp_pressylo_metric_events' ).trim()
);
print(
	`\nVisits: ${ kept } messages were kept. The timed work took ${ Math.round( ( Date.now() - started ) / 1000 ) } s, ${ left } wait for the next minute.\n`
);
docker( 'compose', 'down', '-v' );
// Machines on GitHub differ by half in speed. The planned load has to hold with
// three cores on each of them. Two cores hold it only on a quick machine, so
// medium and small ones are measured to say it openly.
process.exit(
	kept && ( size !== 'large' || isGoodForReaders( together ) ) ? 0 : 1
);
