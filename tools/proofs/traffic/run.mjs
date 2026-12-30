/**
 * Starts one size of server, raises the load step by step, and notes the
 * highest that it answers well: 95% within half a second, no errors.
 *
 * Usage: node run.mjs <small|medium|large>
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, chmodSync } from 'node:fs';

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
	COMPOSE_FILE: 'tools/proofs/traffic/compose.yml',
};
const run = ( command, args, options = {} ) =>
	execFileSync( command, args, { env, encoding: 'utf8', ...options } );
const docker = ( ...args ) => run( 'docker', args );
const wp = ( ...args ) =>
	docker(
		'run',
		'--rm',
		'--network',
		'traffic_default',
		'--volumes-from',
		'traffic-php-1',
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
wp( 'post', 'generate', '--count=60' );
sql(
	'CREATE TABLE metric_events (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, article_id BIGINT UNSIGNED NOT NULL, seconds SMALLINT UNSIGNED NOT NULL, depth TINYINT UNSIGNED NOT NULL, source VARCHAR(20) NOT NULL, visit_hash BINARY(16) NOT NULL, created_at DATETIME NOT NULL) ENGINE=InnoDB'
);
docker(
	'compose',
	'exec',
	'-T',
	'php',
	'sh',
	'-c',
	`mkdir -p wp-content/uploads && echo '${ JSON.stringify( { updates: Array.from( { length: 20 }, ( _, id ) => ( { id, text: 'Update '.repeat( 20 ) } ) ) } ) }' > wp-content/uploads/live.json`
);

mkdirSync( 'results', { recursive: true } );
chmodSync( 'results', 0o777 );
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
		`${ process.cwd() }/tools/proofs/traffic:/proof:ro`,
		'-v',
		`${ process.cwd() }/results:/results`,
		'grafana/k6:1.3.0',
		'run',
		'--quiet',
		'/proof/load.js'
	);
	return JSON.parse( readFileSync( 'results/last.json', 'utf8' ) );
};
const isGood = ( { high, wrong, dropped } ) =>
	high <= 500 && wrong < 0.1 && dropped < 1;
const line = ( name, asked, result ) =>
	console.log(
		`| ${ name } | ${ asked } | ${ result.perSecond } | ${ result.middle } ms | ${ result.high } ms | ${ result.wrong }% | ${ isGood( result ) ? 'ok' : '**too much**' } |`
	);

console.log(
	`\n### ${ size }: ${ SIZES[ size ].CORES } (cores), ${ SIZES[ size ].CHILDREN } PHP processes\n\n| | Asked per second | Answered | Middle | 95% | Errors | |\n|---|---|---|---|---|---|---|`
);
load( 'pages', 20 );
const STEPS = {
	pages: [ 170, 500, 1500 ],
	live: [ 500, 1500 ],
	uncached: [ 10, 20, 40, 80, 160 ],
	early: [ 50, 100, 170, 300, 500, 800 ],
	rest: [ 50, 100, 170, 300, 500 ],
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
const together = load( 'together' );
line( '**10,000 readers together**', '170 + 500 + 170', together );
await wait( 3 );
line( '**Peak together**', '500 + 500 + 170', load( 'peak' ) );
const started = Date.now();
sql(
	'CREATE TABLE daily AS SELECT article_id, COUNT(*) views, SUM(seconds) seconds FROM metric_events GROUP BY article_id'
);
console.log(
	`\nCounted: ${ sql( 'SELECT COUNT(*) FROM metric_events' ).trim() } messages, added up in ${ Date.now() - started } ms.\n`
);
docker( 'compose', 'down', '-v' );
// The planned load has to hold on medium and large servers. Small ones are measured to say it openly.
process.exit( size === 'small' || isGood( together ) ? 0 : 1 );
