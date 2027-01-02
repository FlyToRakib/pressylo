/**
 * Every kind of page: it opens without an error, has one main heading, a
 * machine finds nothing that keeps people out, and nothing is cut off.
 */
import { expect, test } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { checkAccess, takePicture, watchProblems } from '../newsroom/tools.mjs';

const STATE = process.env.PRESSYLO_STATE;
const PAGES = JSON.parse(
	readFileSync( new URL( '../../test-addresses.json', import.meta.url ) )
);
const isOurTheme = STATE !== 'plugin';
/** What search engines read on each kind of page. */
const DATA = {
	front: 'WebSite',
	section: 'CollectionPage',
	topic: 'CollectionPage',
	coverage: 'CollectionPage',
	article: 'NewsArticle',
	opinion: 'OpinionNewsArticle',
	gallery: 'NewsArticle',
	review: 'ReviewNewsArticle',
	fact_check: 'ClaimReview',
	live: 'LiveBlogPosting',
	author: 'ProfilePage',
	page: 'WebPage',
};
/** What search engines may not show. All others they may. */
const NOT_INDEXED = [
	'search',
	'nothing',
	'day',
	'missing',
	'latest',
	'place',
	'account',
	// Articles of the sample newspaper are no news.
	'article',
	'opinion',
	'gallery',
	'review',
	'fact_check',
	'live',
];
const WORDS =
	STATE === 'bangla'
		? JSON.parse(
				readFileSync(
					new URL(
						'../../tools/translations/bn_BD.pressylo-daily.json',
						import.meta.url
					)
				)
			)
		: {};

/**
 * What the theme says in the language of the website.
 *
 * @param {string} text In English.
 */
const say = ( text ) => WORDS[ text ] ?? text;

/**
 * A letter that stands in most articles, so there are several pages of results.
 *
 * @param {import('@playwright/test').Page} page Page of the website.
 */
const chooseLetter = async ( page ) =>
	// The Arabic pages show the articles of the Bangla ones.
	STATE === 'arabic' ||
	( await page.locator( 'html' ).getAttribute( 'lang' ) ).startsWith( 'bn' )
		? 'র'
		: 'a';

/**
 * Pictures below load when they come near. A picture of the whole page needs
 * all of them.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
const loadAll = async ( page ) => {
	await page.addStyleTag( {
		content: '* { content-visibility: visible !important; }',
	} );
	await page.evaluate( async () => {
		for ( const image of document.images ) {
			image.loading = 'eager';
		}
		await Promise.all(
			[ ...document.images ].map( ( image ) =>
				image.decode().catch( () => {} )
			)
		);
		await document.fonts.ready;
	} );
};

/**
 * Ads load shortly before a reader sees them.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
const readToTheEnd = async ( page ) => {
	const height = page.viewportSize().height;
	let last = -1;
	for ( let y = 0; y !== last; ) {
		await page.waitForTimeout( 100 );
		last = y;
		y = await page.evaluate( ( step ) => {
			// The website scrolls softly. Here it has to jump.
			window.scrollBy( { top: step, behavior: 'instant' } );
			return Math.round( window.scrollY );
		}, height / 2 );
	}
};

/**
 * All descriptions for search engines on a page, by their type.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
const readData = async ( page ) => {
	const blocks = await page
		.locator( 'script[type="application/ld+json"]' )
		.allTextContents();
	const parts = blocks.flatMap( ( text ) => JSON.parse( text )[ '@graph' ] );
	// A fact check stands inside of its article.
	return new Map(
		parts
			.flatMap( ( part ) => [ part, part.review ?? [] ].flat() )
			.map( ( part ) => [ part[ '@type' ], part ] )
	);
};

/**
 * What must stand in the description of an article.
 *
 * @param {Object} article Part of the page data.
 */
const checkArticleData = ( article ) => {
	expect( article.headline ).toBeTruthy();
	expect( Date.parse( article.datePublished ) ).not.toBeNaN();
	expect( Date.parse( article.dateModified ) ).not.toBeNaN();
	expect( [ article.author ].flat()[ 0 ].name ).toBeTruthy();
	expect( article.publisher ).toBeTruthy();
	expect( [ article.image ].flat().length ).toBeGreaterThan( 0 );
};

for ( const [ name, address ] of Object.entries( PAGES ) ) {
	test( `ads on page ${ name }`, async ( { page }, { project } ) => {
		test.skip( STATE !== 'ads' );
		await page.addInitScript( () => {
			window.shifts = [];
			new window.PerformanceObserver( ( list ) => {
				for ( const { value, sources } of list.getEntries() ) {
					window.shifts.push( [
						value,
						...sources.map( ( { node } ) => node?.className ),
					] );
				}
			} ).observe( { type: 'layout-shift', buffered: true } );
		} );
		await page.goto( address );
		await readToTheEnd( page );
		const places = await page
			.locator( '.pressylo-ad' )
			.evaluateAll( ( all ) =>
				all
					.filter(
						( place ) =>
							window.getComputedStyle( place ).display !== 'none'
					)
					.map( ( place ) => {
						const image = place.querySelector( 'img' );
						const box = image?.getBoundingClientRect();
						return {
							name: place.dataset.slot,
							// The page never makes an ad smaller than it is.
							isWhole:
								box?.width === image?.width && box?.width > 0,
							isInside:
								box?.left >= 0 &&
								box?.right <= document.body.clientWidth,
							hasLabel: Boolean(
								place
									.querySelector( '.pressylo-ad-label' )
									?.textContent.trim()
							),
						};
					} )
			);
		expect( places.length ).toBeGreaterThan( 1 );
		expect(
			places.filter(
				( { isWhole, isInside, hasLabel } ) =>
					! isWhole || ! isInside || ! hasLabel
			)
		).toEqual( [] );
		// Rule of the Better Ads Standards for the height of all ads together.
		const share = await page.evaluate( () => {
			const main = document.querySelector( 'main' );
			const ads = [ ...main.querySelectorAll( '.pressylo-ad' ) ]
				.map( ( ad ) => ad.getBoundingClientRect() )
				// Beside the text they take nothing from its height.
				.filter( ( { width, left, right } ) => {
					const middle = document.documentElement.clientWidth / 2;
					return width && left < middle && right > middle;
				} )
				.reduce( ( sum, { height } ) => sum + height, 0 );
			return ads / main.getBoundingClientRect().height;
		} );
		expect( share, 'height of ads' ).toBeLessThanOrEqual(
			page.viewportSize().width < 600 ? 0.3 : 0.5
		);
		// Nobody may touch an ad by mistake, and one that stays is narrow.
		const tooClose = await page.evaluate( () => {
			const near = ( a, b ) =>
				a.left < b.right &&
				b.left < a.right &&
				a.top < b.bottom + 8 &&
				b.top < a.bottom + 8;
			const seen = ( { width, height } ) => width > 0 && height > 0;
			const buttons = [
				...document.querySelectorAll(
					'main button, main video, main audio, main .pagination a'
				),
			].filter(
				// Buttons in a closed menu have a place, but nobody sees them.
				( one ) =>
					! one.closest( '.pressylo-ad' ) && one.checkVisibility()
			);
			return [ ...document.querySelectorAll( 'main .pressylo-ad' ) ]
				.filter( ( ad ) => {
					const box = ad.getBoundingClientRect();
					return (
						seen( box ) &&
						buttons
							.map( ( one ) => one.getBoundingClientRect() )
							.some( ( one ) => seen( one ) && near( box, one ) )
					);
				} )
				.map( ( ad ) => ad.dataset.slot );
		} );
		expect( tooClose, 'ads beside buttons' ).toEqual( [] );
		const shifts = await page.evaluate( () => window.shifts );
		expect(
			shifts.filter( ( [ value ] ) => value > 0.01 ),
			'the page jumps'
		).toEqual( [] );
		await page.evaluate( () =>
			window.scrollTo( { top: 0, behavior: 'instant' } )
		);
		await loadAll( page );
		await takePicture( page, `ads-${ project.name }-${ name }` );
		await checkAccess( page );
	} );

	test( `page ${ name }`, async ( { page }, { project } ) => {
		test.skip( STATE === 'ads' );
		const problems = watchProblems( page );
		await page.goto( address );
		await loadAll( page );
		await takePicture( page, `${ STATE }-${ project.name }-${ name }` );
		if ( isOurTheme ) {
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await checkAccess( page );
			expect(
				await page
					.locator( 'img' )
					.evaluateAll( ( images ) =>
						images
							.filter( ( image ) => ! image.naturalWidth )
							.map( ( image ) => image.src )
					)
			).toEqual( [] );
			expect(
				await page.locator( 'h1, h2, h3' ).evaluateAll( ( headings ) =>
					headings
						.filter( ( heading ) => {
							const { left, width } =
								heading.getBoundingClientRect();
							return width > 1 && left >= 0 && left < 12;
						} )
						.map( ( heading ) => heading.textContent.trim() )
				),
				'headings at the edge of the screen'
			).toEqual( [] );
		}
		if ( STATE === 'both' ) {
			const rule = page.locator( 'meta[name="robots"]' );
			const words = ( await rule.count() )
				? await rule.first().getAttribute( 'content' )
				: '';
			expect( words.includes( 'noindex' ), `robots: ${ words }` ).toBe(
				NOT_INDEXED.includes( name )
			);
			if ( ! NOT_INDEXED.includes( name ) ) {
				await expect(
					page.locator( 'link[rel="canonical"]' )
				).toHaveCount( 1 );
			}
		}
		if ( STATE === 'both' && name === 'coverage' ) {
			await expect(
				page.locator( 'meta[name="description"]' )
			).toHaveCount( 1 );
		}
		if ( STATE !== 'theme' && DATA[ name ] ) {
			const data = await readData( page );
			expect( [ ...data.keys() ] ).toContain( DATA[ name ] );
			expect( [ ...data.keys() ] ).toContain( 'NewsMediaOrganization' );
			const article = [ ...data.values() ].find(
				( { headline } ) => headline
			);
			if ( article ) {
				checkArticleData( article );
			}
		}
		expect(
			problems.filter(
				( problem ) =>
					name !== 'missing' || ! problem.startsWith( '404' )
			)
		).toEqual( [] );
	} );
}

/**
 * Where the parts of an article stand on a computer. "start" and "end" count
 * from the side where reading begins, so they fit to Arabic too.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
const measureArticle = ( page ) =>
	page.evaluate( () => {
		const { clientWidth } = document.documentElement;
		const isRtl = document.dir === 'rtl';
		const measure = ( selector ) => {
			const box = document
				.querySelector( `.pressylo-daily-article-grid > ${ selector }` )
				?.getBoundingClientRect();
			return (
				box && {
					width: box.width,
					top: box.top + window.scrollY,
					bottom: box.bottom + window.scrollY,
					start: isRtl ? clientWidth - box.right : box.left,
					end: isRtl ? clientWidth - box.left : box.right,
				}
			);
		};
		return {
			head: measure( '.pressylo-daily-article-head' ),
			lead: measure( '.pressylo-daily-article-lead' ),
			text: measure( '.pressylo-daily-text' ),
			side: measure( '.pressylo-daily-article-side' ),
			ad: measure( '.pressylo-daily-article-side > .pressylo-ad' ),
		};
	} );

test( 'an article shows more than its picture at first', async ( { page } ) => {
	test.skip( ! isOurTheme || ! PAGES.article );
	test.skip( page.viewportSize().width < 1332 );
	await page.goto( PAGES.article );
	const { head, lead, text, side, ad } = await measureArticle( page );
	expect( lead.width ).toBe( 728 );
	expect( lead.width ).toBe( text.width );
	expect( lead.start ).toBe( text.start );
	expect( side.top ).toBe( head.top );
	expect( side.start ).toBeGreaterThanOrEqual( head.end );
	// A long side column opens no gap between headline, picture and text.
	expect( lead.top - head.bottom ).toBeLessThan( 40 );
	if ( STATE === 'ads' ) {
		expect( ad.top ).toBe( head.top );
	}
} );

test( 'blocks of the front page stand where they belong', async ( {
	page,
} ) => {
	test.skip( ! [ 'both', 'ads' ].includes( STATE ) );
	await page.goto( '/' );
	const live = page.locator( '.pressylo-daily-live' );
	const title = await live.locator( 'h2' ).boundingBox();
	const entries = await live.locator( 'li ul' ).boundingBox();
	if ( page.viewportSize().width < 900 ) {
		expect( entries.y ).toBeGreaterThanOrEqual( title.y + title.height );
	} else {
		expect( entries.x ).toBeGreaterThanOrEqual( title.x + title.width );
	}
	await expect(
		page.locator( '.pressylo-daily-block__more[href$="/latest/opinion/"]' )
	).toBeVisible();
	// The only picture story of the sample newspaper stands with the videos.
	await expect(
		page.locator( '.pressylo-daily-swipe .pressylo-daily-card' )
	).toHaveCount( 4 );
	await expect(
		page.locator( 'main a[href$="/latest/gallery/"]' )
	).toHaveCount( 0 );
	if ( STATE === 'ads' ) {
		await expect(
			page.locator( '.pressylo-daily-live + [data-slot="front_1"]' )
		).toBeAttached();
		// Which block is the fourth depends on what the newspaper has.
		const blocksBefore = await page
			.locator( '[data-slot="front_2"]' )
			.evaluate( ( place ) => {
				let count = 0;
				for (
					let block = place.previousElementSibling;
					block && ! block.matches( '.pressylo-daily-top' );
					block = block.previousElementSibling
				) {
					count += block.matches( '[data-slot]' ) ? 0 : 1;
				}
				return count;
			} );
		expect( blocksBefore ).toBe( 4 );
	}
} );

test( 'a small ad leaves no empty room below it', async ( { page } ) => {
	test.skip( STATE !== 'ads' );
	// The draw takes the last possible ad, which is not the largest.
	await page.addInitScript( () => {
		Math.random = () => 0.999;
	} );
	await page.goto( '/' );
	await readToTheEnd( page );
	const rooms = await page
		.locator( '[data-slot^="front_"].is-filled' )
		.evaluateAll( ( all ) =>
			all
				.filter( ( place ) => place.dataset.slot !== 'front_side' )
				.map(
					( place ) =>
						place.getBoundingClientRect().bottom -
						place.lastElementChild.getBoundingClientRect().bottom
				)
		);
	expect( rooms.length ).toBeGreaterThan( 0 );
	expect( Math.max( ...rooms ) ).toBeLessThan( 2 );
} );

test( 'pictures of a gallery are larger than the text', async ( { page } ) => {
	test.skip( ! isOurTheme || STATE === 'theme' || ! PAGES.gallery );
	test.skip( page.viewportSize().width < 1332 );
	await page.goto( PAGES.gallery );
	const { lead, text, side } = await measureArticle( page );
	expect( lead.width ).toBeGreaterThan( text.width );
	expect( lead.end ).toBeLessThan( side.start );
} );

test.describe( 'tools of the page', () => {
	test.skip( ! isOurTheme || STATE === 'ads' );

	test( 'large menu and search', async ( { page }, { project } ) => {
		await page.goto( '/' );
		await page
			.getByRole( 'button', { name: say( 'All sections' ) } )
			.click();
		const menu = page.getByRole( 'dialog' );
		await expect( menu ).toBeVisible();
		await takePicture( page, `${ STATE }-${ project.name }-menu` );
		await checkAccess( page );
		await page.keyboard.press( 'Escape' );
		await expect( menu ).toBeHidden();
		await page
			.getByRole( 'link', { name: say( 'Search' ) } )
			.first()
			.click();
		const letter = await chooseLetter( page );
		await menu.getByRole( 'searchbox' ).fill( letter );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( 'h1' ) ).toContainText(
			say( 'Search: %s' ).replace( '%s', letter )
		);
	} );

	test( 'light or dark is remembered', async ( { page } ) => {
		test.skip( STATE === 'child', 'The owner chose dark for everybody.' );
		const root = page.locator( 'html' );
		await page.goto( '/' );
		const modeSwitch = page.getByRole( 'button', {
			name: say( 'Light or dark' ),
		} );
		const sun = modeSwitch.locator( '.pressylo-daily-icon--sun' );
		const moon = modeSwitch.locator( '.pressylo-daily-icon--moon' );
		const wasDark = await sun.isVisible();
		await expect( moon ).toBeVisible( { visible: ! wasDark } );
		await modeSwitch.click();
		const chosen = await root.getAttribute( 'data-color-mode' );
		expect( chosen ).toBe( wasDark ? 'light' : 'dark' );
		await page.reload();
		await expect( root ).toHaveAttribute( 'data-color-mode', chosen );
		await expect( sun ).toBeVisible( { visible: ! wasDark } );
		await expect( moon ).toBeVisible( { visible: wasDark } );
	} );

	test( 'words on buttons can be read under the mouse', async ( { page }, {
		project,
	} ) => {
		test.skip( ! PAGES.article || project.use.hasTouch );
		await page.goto( PAGES.article );
		const buttons = page.locator(
			'.pressylo-daily-tools > :is(a, button), .pressylo-daily-tools summary'
		);
		for ( const button of await buttons.all() ) {
			await button.hover();
			// Colors may change softly.
			await page.waitForTimeout( 300 );
			await checkAccess( page );
		}
	} );

	test( 'tools of an article', async ( { page, context, browserName } ) => {
		test.skip( ! isOurTheme || ! PAGES.article );
		if ( browserName === 'chromium' ) {
			await context.grantPermissions( [
				'clipboard-read',
				'clipboard-write',
			] );
		}
		// Phones would open their own window.
		await page.addInitScript( () => {
			delete window.Navigator.prototype.share;
			window.print = () => {
				window.isPrinted = true;
			};
		} );
		await page.goto( PAGES.article );
		const tools = page.locator( '.pressylo-daily-tools' );

		const readSize = () =>
			page
				.locator( '.pressylo-daily-text' )
				.evaluate( ( text ) =>
					parseFloat( window.getComputedStyle( text ).fontSize )
				);
		const smaller = tools.locator( '[data-text-size="-1"]' );
		const larger = tools.locator( '[data-text-size="1"]' );
		await expect( smaller ).toHaveText(
			new RegExp( say( 'Smaller text' ) )
		);
		const normal = await readSize();
		await larger.click();
		const large = await readSize();
		expect( large ).toBeGreaterThan( normal );
		await page.reload();
		expect( await readSize() ).toBe( large );
		// One step back to normal, and one to the smallest.
		await smaller.click();
		expect( await readSize() ).toBe( normal );
		await smaller.click();
		expect( await readSize() ).toBeLessThan( normal );
		await expect( smaller ).toHaveAttribute( 'aria-disabled', 'true' );
		await expect( larger ).toHaveAttribute( 'aria-disabled', 'false' );

		const print = tools.locator( '[data-print]' );
		if ( page.viewportSize().width < 600 ) {
			await expect( print ).toBeHidden();
		} else {
			await print.click();
			expect( await page.evaluate( () => window.isPrinted ) ).toBe(
				true
			);
		}

		// The links come from the plugin.
		if ( STATE === 'theme' ) {
			return;
		}
		const opener = tools.locator( 'summary' );
		const list = tools.locator( 'ul' );
		await opener.click();
		await checkAccess( page );
		// The list begins where its button begins.
		const [ button, box ] = [
			await opener.boundingBox(),
			await list.boundingBox(),
		];
		const isRtl = await page.evaluate( () => document.dir === 'rtl' );
		expect(
			isRtl
				? button.x + button.width - box.x - box.width
				: box.x - button.x
		).toBeCloseTo( 0, 0 );
		const address = await tools
			.locator( '[data-share]' )
			.getAttribute( 'data-share' );
		expect( address ).toMatch( /\/\d+$/ );
		const copy = list.locator( '[data-copy]' );
		await copy.click();
		if ( browserName === 'chromium' ) {
			await expect( copy ).toHaveText( say( 'Link copied' ) );
			const [ link, check ] = await copy.locator( 'svg' ).all();
			await expect( check ).toBeVisible();
			await expect( link ).toBeHidden();
			await checkAccess( page );
			expect(
				await page.evaluate( () =>
					window.navigator.clipboard.readText()
				)
			).toBe( address );
		}
		await page.keyboard.press( 'Escape' );
		await expect( list ).toBeHidden();
		await expect( opener ).toBeFocused();
		await opener.click();
		await page.locator( 'h1' ).click();
		await expect( list ).toBeHidden();

		// The short address leads to the full one.
		const full = page.url();
		await page.goto( address );
		expect( page.url() ).toBe( full );
	} );

	test( 'rating and result of a fact check', async ( { page } ) => {
		test.skip( ! PAGES.review || ! PAGES.fact_check );
		const box = page.locator( '.pressylo-daily-format-box' );
		await page.goto( PAGES.review );
		await expect( box ).toContainText( /The Quiet Field|নীরব মাঠ/ );
		await page.goto( PAGES.fact_check );
		await expect( box.locator( 'q' ) ).not.toBeEmpty();
		await expect( box.locator( 'strong' ) ).not.toBeEmpty();
	} );

	test( 'search between two days', async ( { page } ) => {
		const letter = await ( async () => {
			await page.goto( '/' );
			return chooseLetter( page );
		} )();
		await page.goto( `/?s=${ letter }` );
		const cards = page.locator( '[data-list] article' );
		await expect( cards.first() ).toBeVisible();
		await page.locator( 'input[name="until_day"]' ).fill( '2001-01-01' );
		await page.locator( 'input[name="until_day"]' ).press( 'Enter' );
		await expect( page ).toHaveURL( /until_day=2001-01-01/ );
		await expect( cards ).toHaveCount( 0 );
		await expect( page.locator( 'input[name="until_day"]' ) ).toHaveValue(
			'2001-01-01'
		);
	} );

	test( 'older articles come below', async ( { page } ) => {
		await page.goto( '/' );
		await page.goto( `/?s=${ await chooseLetter( page ) }` );
		const cards = page.locator( '[data-list] article' );
		const before = await cards.count();
		await page.getByRole( 'button', { name: say( 'Load more' ) } ).click();
		await expect.poll( () => cards.count() ).toBeGreaterThan( before );
		await expect( page ).toHaveURL( /page\/2|paged=2/ );
	} );
} );

test.describe( 'without scripts', () => {
	test.skip( ! isOurTheme || STATE === 'ads' );
	test.use( { javaScriptEnabled: false } );

	test( 'reading, menu, search and next page', async ( { page } ) => {
		await page.goto( '/' );
		await page.getByRole( 'link', { name: say( 'All sections' ) } ).click();
		await expect( page ).toHaveURL( /#all-sections$/ );
		await page
			.getByRole( 'link', { name: say( 'Search' ) } )
			.first()
			.click();
		await page
			.getByRole( 'main' )
			.getByRole( 'searchbox' )
			.fill( await chooseLetter( page ) );
		await page
			.getByRole( 'main' )
			.getByRole( 'button', { name: say( 'Search' ) } )
			.click();
		await page.getByRole( 'link', { name: say( 'Older' ) } ).click();
		await expect(
			page.locator( '[data-list] article' ).first()
		).toBeVisible();
	} );
} );

test( 'a reader makes an account', async ( { page } ) => {
	test.skip( STATE !== 'both' );
	await page.goto( PAGES.account );
	await page
		.getByLabel( 'Name', { exact: false } )
		.first()
		.fill( 'Nila Roy' );
	await page
		.getByLabel( 'Email address' )
		.fill( `reader-${ Date.now() }@example.com` );
	// People need longer than a program.
	await page.waitForTimeout( 2500 );
	await page.getByRole( 'button', { name: 'Make an account' } ).click();
	await expect(
		page.getByText( 'Please look into your email' )
	).toBeVisible();
} );

test( 'a reader signs up for a newsletter', async ( { page } ) => {
	test.skip( STATE !== 'both' );
	await page.goto( PAGES.newsletters );
	await page.getByRole( 'checkbox', { name: /^Morning news/ } ).check();
	await page.getByLabel( 'Email address' ).fill( 'nila@example.com' );
	await page.getByRole( 'checkbox', { name: /I want to get these/ } ).check();
	// People need longer than a program.
	await page.waitForTimeout( 2500 );
	await page.getByRole( 'button', { name: 'Sign up' } ).click();
	await expect(
		page.getByText( 'Please look into your emails' )
	).toBeVisible();
} );

test( 'a reader votes and sees the result', async ( { page } ) => {
	test.skip( STATE !== 'both' );
	await page.goto( PAGES.blocks );
	const poll = page.locator( 'main .pressylo-poll' );
	await poll.getByRole( 'radio', { name: 'Only at the weekend' } ).check();
	await poll.getByRole( 'button', { name: 'Vote' } ).click();
	await expect( poll.locator( '.pressylo-poll-result' ) ).toBeVisible();
	await expect( poll.getByRole( 'button' ) ).toHaveCount( 0 );
	await page.reload();
	await expect( poll.locator( '.pressylo-poll-result' ) ).toBeVisible();
} );

test( 'a reader sends a tip with a file', async ( { page } ) => {
	test.skip( STATE !== 'both' );
	await page.goto( PAGES.tips );
	await page.getByLabel( 'What is it about?' ).fill( 'A bridge' );
	await page.getByLabel( /What do you know/ ).fill( 'It has cracks.' );
	await page.getByLabel( /Pictures or documents/ ).setInputFiles( {
		name: 'cracks.txt',
		mimeType: 'text/plain',
		buffer: Buffer.from( 'Third arch' ),
	} );
	// People need longer than a program.
	await page.waitForTimeout( 2500 );
	await page.getByRole( 'button', { name: 'Send', exact: true } ).click();
	await expect( page.getByText( 'We have got your tip' ) ).toBeVisible();
} );

test( 'the button says when notifications are on, and stops them', async ( {
	page,
} ) => {
	test.skip( STATE !== 'both' );
	await page.addInitScript( () => {
		if ( 'Notification' in window ) {
			Object.defineProperty( window.Notification, 'permission', {
				get: () => 'granted',
			} );
		}
		window.localStorage.setItem(
			'pressylo-push',
			JSON.stringify( {
				breaking: true,
				topics: [],
				checked: Date.now(),
			} )
		);
	} );
	await page.goto( PAGES.page );
	test.skip(
		! ( await page.evaluate(
			() =>
				'serviceWorker' in window.navigator &&
				'PushManager' in window &&
				'Notification' in window
		) ),
		'This browser has no push messages.'
	);
	const footer = page.getByRole( 'contentinfo' );
	await footer.getByRole( 'button', { name: 'Notifications on' } ).click();
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Stop notifications' } )
		.click();
	await expect(
		footer.getByRole( 'button', {
			name: 'Get notifications',
			includeHidden: true,
		} )
	).toHaveCount( 1 );
} );

test( 'a reader chooses what comes to the phone', async ( { page } ) => {
	test.skip( STATE !== 'both' );
	await page.goto( PAGES.page );
	await page
		.getByRole( 'contentinfo' )
		.getByRole( 'button', { name: 'Get notifications' } )
		.click();
	const dialog = page.getByRole( 'dialog' );
	await expect( dialog.getByLabel( 'Breaking news' ) ).toBeChecked();
	await expect( dialog.locator( '[name="topic"]' ).first() ).toBeVisible();
	await dialog.getByRole( 'button', { name: 'Close' } ).click();
	await expect( dialog ).toBeHidden();
} );
