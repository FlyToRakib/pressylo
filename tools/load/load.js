/* Load for k6. Settings come from the environment: KIND and RATE. The addresses come from prepare.php. */
/* global __ENV, __ITER, __VU, open */
/* eslint-disable import/no-unresolved -- k6 brings these itself. */
import http from 'k6/http';
import { check } from 'k6';

const site = JSON.parse( open( '/results/site.json' ) );
const rate = Number( __ENV.RATE );
const scenario = ( exec, perSecond, seconds ) => ( {
	executor: 'constant-arrival-rate',
	exec,
	rate: perSecond,
	timeUnit: '1s',
	duration: `${ seconds }s`,
	preAllocatedVUs: Math.min( 600, Math.max( 20, perSecond ) ),
	maxVUs: 1200,
	gracefulStop: '3s',
} );
const kinds = {
	pages: { pages: scenario( 'page', rate, 8 ) },
	live: { live: scenario( 'live', rate, 8 ) },
	uncached: { uncached: scenario( 'uncached', rate, 8 ) },
	visits: { visits: scenario( 'visit', rate, 8 ) },
	// What 10,000 readers cause at the same moment.
	together: {
		pages: scenario( 'page', 170, 20 ),
		live: scenario( 'live', 500, 20 ),
		visits: scenario( 'visit', 170, 20 ),
	},
	peak: {
		pages: scenario( 'page', 500, 15 ),
		live: scenario( 'live', 500, 15 ),
		visits: scenario( 'visit', 170, 15 ),
	},
};

export const options = {
	scenarios: kinds[ __ENV.KIND ],
	discardResponseBodies: true,
	// Always kept. They make k6 measure each kind also alone.
	thresholds: Object.fromEntries(
		Object.keys( kinds[ __ENV.KIND ] ).map( ( kind ) => [
			`http_req_duration{scenario:${ kind }}`,
			[ 'p(95)>=0' ],
		] )
	),
	summaryTrendStats: [ 'med', 'p(95)', 'max' ],
};

const choose = ( list ) => list[ Math.floor( Math.random() * list.length ) ];
const number = ( most ) => Math.floor( Math.random() * most );
const get = ( address ) =>
	check( http.get( address, { timeout: '5s' } ), {
		ok: ( { status } ) => status === 200,
	} );

export const page = () =>
	get( __ITER % 3 ? choose( site.articles ) : site.front );
export const live = () => get( site.live );
export const uncached = () =>
	get( `${ choose( site.articles ) }?uncached=${ __VU }-${ __ITER }` );

/** The message that visit.js sends when a reader leaves the page. */
export const visit = () => {
	const answer = http.post(
		site.visit,
		JSON.stringify( {
			ads: [],
			view: {
				article: choose( site.ids ),
				first: true,
				seconds: number( 300 ),
				depth: number( 100 ),
				device: 'phone',
				host: 'www.example.com',
			},
		} ),
		{
			headers: {
				'Content-Type': 'text/plain',
				'User-Agent': 'Mozilla/5.0 (Android 15; Mobile) Firefox/145.0',
				'X-Forwarded-For': `10.${ number( 250 ) }.${ number( 250 ) }.${ number( 250 ) }`,
			},
			timeout: '5s',
		}
	);
	check( answer, { ok: ( { status } ) => status === 204 } );
};

export function handleSummary( { metrics } ) {
	const { values } = metrics.http_req_duration;
	const wrong = 1 - ( metrics.checks?.values.rate ?? 0 );
	const dropped = metrics.dropped_iterations?.values.count ?? 0;
	const total = metrics.http_reqs.values.count;
	const high = Object.fromEntries(
		Object.keys( kinds[ __ENV.KIND ] ).map( ( kind ) => [
			kind,
			Math.round(
				metrics[ `http_req_duration{scenario:${ kind }}` ].values[
					'p(95)'
				]
			),
		] )
	);
	return {
		'/results/last.json': JSON.stringify( {
			kinds: high,
			perSecond: Math.round( metrics.http_reqs.values.rate ),
			middle: Math.round( values.med * 10 ) / 10,
			high: Math.round( values[ 'p(95)' ] ),
			most: Math.round( values.max ),
			wrong: Math.round( wrong * 10000 ) / 100,
			dropped:
				Math.round( ( dropped / ( total + dropped ) ) * 10000 ) / 100,
		} ),
	};
}
