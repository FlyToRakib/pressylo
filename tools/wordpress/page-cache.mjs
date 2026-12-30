/**
 * A very small page cache in front of PHP, for tests of speed: it keeps what
 * may be kept, compresses text and answers from memory. Real newspapers have a
 * cache plugin or a CDN there.
 *
 * node page-cache.mjs <port> <port of PHP>
 */
import { createServer, request } from 'node:http';
import { gzipSync } from 'node:zlib';

const [ port, behind ] = process.argv.slice( 2 ).map( Number );
const kept = new Map();

const ask = ( { method, url, headers }, body ) =>
	new Promise( ( resolve, reject ) => {
		const options = { port: behind, host: '127.0.0.1', method, path: url };
		const asked = request(
			{ ...options, headers: { ...headers, 'accept-encoding': '' } },
			( answer ) => {
				const parts = [];
				answer.on( 'data', ( part ) => parts.push( part ) );
				answer.on( 'end', () =>
					resolve( {
						status: answer.statusCode,
						headers: answer.headers,
						body: Buffer.concat( parts ),
					} )
				);
			}
		);
		asked.on( 'error', reject );
		asked.end( body );
	} );

const compress = ( { status, headers, body } ) => {
	const isText = /text|javascript|json|xml|svg/.test(
		headers[ 'content-type' ] ?? ''
	);
	const small = isText ? gzipSync( body ) : body;
	const next = { ...headers, 'content-length': small.length };
	delete next[ 'transfer-encoding' ];
	if ( isText ) {
		next[ 'content-encoding' ] = 'gzip';
	}
	return { status, headers: next, body: small };
};

createServer( ( asked, answer ) => {
	const parts = [];
	asked.on( 'data', ( part ) => parts.push( part ) );
	asked.on( 'end', async () => {
		try {
			const isPublic = asked.method === 'GET' && ! asked.headers.cookie;
			let page = isPublic ? kept.get( asked.url ) : undefined;
			if ( ! page ) {
				page = compress( await ask( asked, Buffer.concat( parts ) ) );
				const isFile = /\.(css|js|woff2|jpe?g|png|webp|avif|svg)(\?|$)/;
				if ( isFile.test( asked.url ) ) {
					page.headers[ 'cache-control' ] =
						'public, max-age=31536000';
				}
				const rule = page.headers[ 'cache-control' ] ?? '';
				if (
					isPublic &&
					page.status === 200 &&
					/s-maxage|max-age=[1-9]/.test( rule )
				) {
					kept.set( asked.url, page );
				}
			}
			answer.writeHead( page.status, page.headers );
			answer.end( page.body );
		} catch {
			answer.writeHead( 502 );
			answer.end();
		}
	} );
} ).listen( port, '127.0.0.1' );
