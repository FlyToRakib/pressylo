/* Load for k6. Settings come from the environment: KIND and RATE. */
import http from 'k6/http';
import { check } from 'k6';

const SITE = 'http://127.0.0.1:8080';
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
	early: { early: scenario( 'early', rate, 8 ) },
	rest: { rest: scenario( 'rest', rate, 8 ) },
	// What 10,000 readers cause at the same moment.
	together: {
		pages: scenario( 'page', 170, 20 ),
		live: scenario( 'live', 500, 20 ),
		early: scenario( 'early', 170, 20 ),
	},
	peak: {
		pages: scenario( 'page', 500, 15 ),
		live: scenario( 'live', 500, 15 ),
		early: scenario( 'early', 170, 15 ),
	},
};

export const options = {
	scenarios: kinds[ __ENV.KIND ],
	discardResponseBodies: true,
	summaryTrendStats: [ 'med', 'p(95)', 'max' ],
};

const visit = ( address ) => {
	const answer = http.post(
		SITE + address,
		JSON.stringify( {
			article_id: 1 + ( __ITER % 60 ),
			seconds: __ITER % 300,
			depth: __ITER % 100,
			key: `${ __VU }-${ __ITER }`,
		} ),
		{ headers: { 'Content-Type': 'application/json' }, timeout: '5s' }
	);
	check( answer, { ok: ( { status } ) => status === 204 } );
};
const get = ( address ) =>
	check( http.get( SITE + address, { timeout: '5s' } ), {
		ok: ( { status } ) => status === 200,
	} );

export const page = () =>
	get( __ITER % 3 ? `/?p=${ 10 + ( __ITER % 50 ) }&view=1` : '/' );
export const live = () => get( '/wp-content/uploads/live.json' );
export const uncached = () => get( `/?uncached=${ __VU }-${ __ITER }` );
export const early = () => visit( '/visit-early' );
export const rest = () => visit( '/?rest_route=/proof/v1/visit' );

export function handleSummary( { metrics } ) {
	const { values } = metrics.http_req_duration;
	const wrong = 1 - ( metrics.checks?.values.rate ?? 0 );
	const dropped = metrics.dropped_iterations?.values.count ?? 0;
	const total = metrics.http_reqs.values.count;
	return {
		'/results/last.json': JSON.stringify( {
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
