/**
 * A person writes an article in the editor outside wp-admin: typing,
 * Bangla input, paste from Word and Google Docs, undo, picture, phone.
 *
 * Usage: node test.mjs <chromium|webkit>
 */
import { mkdirSync } from 'node:fs';
import playwright from 'playwright-core';

const name = process.argv[ 2 ];
const SITE = 'http://127.0.0.1:8080';
const results = [];
let failed = false;
const report = ( what, ok, note = '' ) => {
	results.push( `| ${ what } | ${ ok ? 'ok' : '**wrong**' } | ${ note } |` );
	failed ||= ! ok;
};
mkdirSync( 'pictures', { recursive: true } );

const WORD = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word"><head><meta name=Generator content="Microsoft Word 15"><style><!-- p.MsoNormal {margin:0cm; font-family:Calibri} --></style></head><body lang=EN-US><!--StartFragment--><h2 style='mso-style-link:"Heading 2"'>Prices at the market<o:p></o:p></h2><p class=MsoNormal><span style='font-size:12.0pt;font-family:"SolaimanLipi"'>দাম <b style='mso-bidi-font-weight:normal'>কমেছে</b> আজ<o:p></o:p></span></p><p class=MsoNormal><span lang=EN-US>Rice is <i>cheaper</i>, see <a href="https://example.com/rice">the list</a>.</span></p><p class=MsoListParagraphCxSpFirst style='text-indent:-18.0pt;mso-list:l0 level1 lfo1'><![if !supportLists]><span style='font-family:Symbol;mso-list:Ignore'>·<span style='font:7.0pt "Times New Roman"'>&nbsp;&nbsp; </span></span><![endif]>First<o:p></o:p></p><p class=MsoListParagraphCxSpLast style='text-indent:-18.0pt;mso-list:l0 level1 lfo1'><![if !supportLists]><span style='font-family:Symbol;mso-list:Ignore'>·<span style='font:7.0pt "Times New Roman"'>&nbsp;&nbsp; </span></span><![endif]>Second<o:p></o:p></p><!--EndFragment--></body></html>`;
const DOCS = `<meta charset='utf-8'><b style="font-weight:normal;" id="docs-internal-guid-1f2e3d4c"><h2 dir="ltr" style="line-height:1.38;margin-top:18pt;"><span style="font-size:16pt;font-family:Arial;color:#000000;">Ferry timetable</span></h2><p dir="ltr" style="line-height:1.38;"><span style="font-size:11pt;font-family:Arial;font-weight:400;">নতুন সময়সূচি </span><span style="font-size:11pt;font-weight:700;">আজ থেকে</span><span style="font-size:11pt;font-weight:400;"> চালু।</span></p><ul style="margin-top:0;"><li dir="ltr" style="list-style-type:disc;"><p dir="ltr"><span style="font-size:11pt;">Morning</span></p></li><li dir="ltr"><p dir="ltr"><span style="font-size:11pt;">Evening</span></p></li></ul></b>`;

const browser = await playwright[ name ].launch();

async function open( size, address = '/editor-proof-sign-in' ) {
	const context = await browser.newContext( {
		viewport: size,
		hasTouch: size.width < 700,
	} );
	const page = await context.newPage();
	const problems = [];
	page.on( 'console', ( message ) => {
		if (
			message.type() === 'error' ||
			/Content.Security/i.test( message.text() )
		) {
			problems.push( message.text().slice( 0, 300 ) );
		}
	} );
	page.on( 'pageerror', ( error ) =>
		problems.push( String( error ).slice( 0, 300 ) )
	);
	let bytes = 0;
	page.on( 'response', async ( response ) => {
		if ( response.request().resourceType() === 'script' ) {
			bytes += ( await response.body().catch( () => '' ) ).length;
		}
	} );
	if ( address !== '/editor-proof-sign-in' ) {
		await page.goto( `${ SITE }/editor-proof-sign-in` );
	}
	await page.goto( SITE + address );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas
		.locator( '.block-editor-block-list__layout' )
		.first()
		.waitFor( { timeout: 30000 } )
		.catch( async ( error ) => {
			problems.forEach( ( line ) => console.log( line ) );
			console.log(
				page.url(),
				page.frames().map( ( frame ) => frame.url() )
			);
			await page.screenshot( { path: `pictures/${ name }-stopped.png` } );
			throw error;
		} );
	return { page, canvas, problems, context, getBytes: () => bytes };
}

async function paste( page, canvas, html, text ) {
	await canvas.locator( '[contenteditable="true"]' ).last().click();
	await page.frame( { name: 'editor-canvas' } ).evaluate(
		( [ htmlText, plain ] ) => {
			const data = new DataTransfer();
			data.setData( 'text/html', htmlText );
			data.setData( 'text/plain', plain );
			document.activeElement.dispatchEvent(
				new ClipboardEvent( 'paste', {
					clipboardData: data,
					bubbles: true,
					cancelable: true,
				} )
			);
		},
		[ html, text ]
	);
	await page.waitForTimeout( 400 );
}

const getText = ( page ) => page.evaluate( () => window.proof.text() );
async function save( page ) {
	await page.getByRole( 'button', { name: 'Save' } ).click();
	await page.waitForFunction(
		() => document.getElementById( 'state' ).textContent === 'saved'
	);
}

try {
	const started = Date.now();
	const { page, canvas, problems, getBytes } = await open( {
		width: 1280,
		height: 800,
	} );
	report(
		'Editor opens outside wp-admin',
		true,
		`${ Date.now() - started } ms`
	);

	await page.getByLabel( 'Headline' ).fill( 'সেতু চালু: Bridge opens' );
	await canvas
		.locator(
			'.block-editor-default-block-appender, [contenteditable="true"]'
		)
		.first()
		.click();
	await page.keyboard.type( 'The bridge opened this morning.' );
	await page.keyboard.press( 'Enter' );
	for ( const letter of 'মৃত্যু নয়, নতুন জীবন। ক্ষুদ্র ব্যবসায়ীরা খুশি।' ) {
		await page.keyboard.insertText( letter );
	}
	let text = await getText( page );
	report(
		'Typing, English and Bangla',
		text.includes( 'The bridge opened this morning.' ) &&
			text.includes( 'মৃত্যু নয়, নতুন জীবন। ক্ষুদ্র ব্যবসায়ীরা খুশি।' )
	);

	if ( name === 'chromium' ) {
		// As Avro and phone keyboards do it: a word grows, then is taken.
		await page.keyboard.press( 'Enter' );
		const keyboard = await page.context().newCDPSession( page );
		for ( const part of [ 'b', 'বা', 'বাং', 'বাংলা' ] ) {
			await keyboard.send( 'Input.imeSetComposition', {
				text: part,
				selectionStart: part.length,
				selectionEnd: part.length,
			} );
		}
		await keyboard.send( 'Input.insertText', { text: 'বাংলা' } );
		await page.waitForTimeout( 200 );
		text = await getText( page );
		report(
			'Bangla through a phonetic keyboard',
			/<p[^>]*>বাংলা<\/p>/.test( text ),
			''
		);
	}

	await page.keyboard.press( 'Enter' );
	await page.waitForTimeout( 1200 );
	await page.keyboard.type( 'wrong words' );
	await page.waitForTimeout( 1200 );
	for (
		let i = 0;
		i < 12 && ( await getText( page ) ).includes( 'wrong' );
		i++
	) {
		await page.keyboard.press( 'Control+z' );
		await page.waitForTimeout( 60 );
	}
	const undone = await getText( page );
	await page.keyboard.press( 'Control+Shift+z' );
	await page.waitForTimeout( 100 );
	const redone = await getText( page );
	report(
		'Undo and redo',
		! undone.includes( 'wrong' ) &&
			undone.includes( 'opened this morning' ) &&
			redone.includes( 'wrong' )
	);
	await page.keyboard.press( 'Control+z' );
	await page.waitForTimeout( 100 );

	await paste( page, canvas, WORD, 'Prices at the market' );
	text = await getText( page );
	const isClean = ( value ) =>
		! /mso|class="?Mso|docs-internal|font-family|<o:p|<span/i.test( value );
	report(
		'Paste from Word',
		isClean( text ) &&
			/<h2[^>]*>Prices at the market<\/h2>/.test( text ) &&
			text.includes( '<strong>কমেছে</strong>' ) &&
			text.includes(
				'<a href="https://example.com/rice">the list</a>'
			) &&
			/<li>First<\/li>/.test( text ),
		isClean( text ) ? '' : 'Word leftovers'
	);
	if ( ! /<li>First<\/li>/.test( text ) ) {
		console.log( text );
	}

	await canvas.locator( '[contenteditable="true"]' ).last().click();
	await page.keyboard.press( 'End' );
	await page.keyboard.press( 'Enter' );
	await page.keyboard.press( 'Enter' );
	await paste( page, canvas, DOCS, 'Ferry timetable' );
	text = await getText( page );
	report(
		'Paste from Google Docs',
		isClean( text ) &&
			/<h2[^>]*>Ferry timetable<\/h2>/.test( text ) &&
			text.includes( '<strong>আজ থেকে</strong>' ) &&
			/<li>Morning<\/li>/.test( text )
	);

	await canvas.locator( '[contenteditable="true"]' ).last().click();
	await page.keyboard.press( 'End' );
	await page.keyboard.press( 'Enter' );
	await page.keyboard.press( 'Enter' );
	await page.keyboard.type( '/image' );
	await page
		.getByRole( 'option', { name: 'Image', exact: true } )
		.first()
		.click();
	const chooser = page.waitForEvent( 'filechooser' );
	await canvas.getByRole( 'button', { name: 'Upload' } ).first().click();
	await (
		await chooser
	).setFiles( 'tools/proofs/photocards/pictures/river.jpg' );
	await page
		.waitForFunction(
			() => /wp-image-\d+/.test( window.proof.text() ),
			null,
			{ timeout: 20000 }
		)
		.catch( () => {} );
	text = await getText( page );
	report(
		'Picture upload',
		/wp-image-\d+/.test( text ) && ! text.includes( 'blob:' )
	);
	await page.screenshot( { path: `pictures/${ name }-computer.png` } );

	await save( page );
	const before = await getText( page );
	const address = new URL( page.url() );
	const violations = await page.evaluate( () => window.violations );
	const again = await open(
		{ width: 390, height: 844 },
		address.pathname + address.search
	);
	const after = await getText( again.page );
	const broken = await again.page.evaluate( () => {
		const all = ( blocks ) =>
			blocks.flatMap( ( block ) => [
				block,
				...all( block.innerBlocks ),
			] );
		return all( window.proof.blocks() ).filter(
			( block ) => ! block.isValid
		).length;
	} );
	report(
		'Saved and opened again without loss',
		before === after && broken === 0,
		`${ before.length } characters, ${ broken } damaged blocks`
	);

	const wide = await again.page.evaluate(
		() => document.documentElement.scrollWidth - window.innerWidth
	);
	await again.canvas.locator( 'p[contenteditable="true"]' ).first().tap();
	await again.page.keyboard.press( 'End' );
	await again.page.keyboard.insertText( ' ফোন থেকে।' );
	await save( again.page );
	report(
		'Writing on a phone (390 wide)',
		wide <= 0 && ( await getText( again.page ) ).includes( 'ফোন থেকে।' ),
		`${ Math.max( 0, wide ) } px too wide`
	);
	await again.page.screenshot( { path: `pictures/${ name }-phone.png` } );

	const blocked = [ ...violations, ...problems, ...again.problems ];
	report(
		'Security policy without foreign or inline scripts',
		blocked.length === 0,
		`${ blocked.length } messages`
	);
	[ ...new Set( blocked ) ]
		.slice( 0, 12 )
		.forEach( ( line ) => console.log( line ) );
	results.push(
		`| Scripts of the editor | | ${ Math.round( getBytes() / 1024 ) } KB before compression |`
	);
} catch ( error ) {
	report( 'Test stopped', false, String( error ).split( '\n' )[ 0 ] );
	console.error( error );
}
await browser.close();
console.log(
	`\n### ${ name }\n\n| | | |\n|---|---|---|\n${ results.join( '\n' ) }\n`
);
process.exit( failed ? 1 : 0 );
