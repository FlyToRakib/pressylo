/**
 * What people do in the Newsroom, from the first click to the saved result.
 */
import { expect, test } from '@playwright/test';
import {
	checkAccess,
	NEWSROOM,
	NOBODY,
	PASSWORD,
	takePicture,
	watchProblems,
	waitUntilQuiet,
} from './tools.mjs';

const IS_PHONE = process.env.PRESSYLO_DEVICE === 'phone';

/**
 * The settings of an article stand beside it. A phone opens them over it.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function openArticleSettings( page ) {
	if ( IS_PHONE ) {
		await page
			.getByRole( 'button', { name: 'Settings of the article' } )
			.click();
	}
	return page.getByRole( IS_PHONE ? 'dialog' : 'complementary', {
		name: 'Settings of the article',
	} );
}

/**
 * Shows the article again.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function closeArticleSettings( page ) {
	if ( IS_PHONE ) {
		const settings = page.getByRole( 'dialog', {
			name: 'Settings of the article',
		} );
		await settings
			.getByRole( 'button', { name: 'Close', exact: true } )
			.click();
		await expect( settings ).toHaveCount( 0 );
	}
}

/**
 * Important changes ask for the password again.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function confirmIdentity( page ) {
	await page.addLocatorHandler(
		page.getByRole( 'dialog', { name: 'Is it really you?' } ),
		async ( dialog ) => {
			await dialog.getByLabel( 'Your password' ).fill( PASSWORD );
			await dialog.getByRole( 'button', { name: 'Confirm' } ).click();
		}
	);
}

test( 'a person is added, gets another role and is blocked', async ( {
	page,
} ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/people` );
	await page.getByRole( 'button', { name: 'Add a person' } ).click();
	const dialog = page.getByRole( 'dialog', { name: 'Add a person' } );
	await dialog
		.getByLabel( 'Name', { exact: false } )
		.first()
		.fill( 'Rina Das' );
	await dialog.getByLabel( 'Email' ).fill( 'rina@example.com' );
	await dialog
		.getByRole( 'button', { name: /^Role|Please choose/ } )
		.first()
		.click();
	await page.getByRole( 'option', { name: 'Reporter' } ).click();
	await dialog.getByRole( 'button', { name: 'Add', exact: true } ).click();
	await expect(
		page.getByRole( 'heading', { name: 'Rina Das' } )
	).toBeVisible();

	await page.getByRole( 'button', { name: 'Actions' } ).click();
	await page.getByRole( 'menuitem', { name: 'Block the account' } ).click();
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Block' } )
		.click();
	// Somebody else can go on with the open work.
	await page
		.getByRole( 'dialog', { name: 'Who goes on with the open work?' } )
		.getByRole( 'button', { name: 'Not now' } )
		.click();
	await expect( page.locator( 'main' ).getByText( 'Blocked' ) ).toBeVisible();
	await takePicture( page, 'work-blocked' );

	await page
		.getByRole( 'link', { name: 'What this person has done' } )
		.click();
	await expect( page ).toHaveURL( /audit-log/ );
	expect( problems ).toEqual( [] );
} );

test( 'a role of its own is made and deleted', async ( { page } ) => {
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/roles` );
	await page.getByRole( 'button', { name: 'New role' } ).click();
	const dialog = page.getByRole( 'dialog', { name: 'New role' } );
	await dialog.getByLabel( 'Name' ).fill( 'Night desk' );
	await dialog.getByText( 'See the audit log' ).click();
	await takePicture( page, 'work-role' );
	await dialog.getByRole( 'button', { name: 'Save' } ).click();
	const row = page.getByRole( 'group', { name: 'Night desk' } );
	await expect( row ).toBeVisible();
	await row.getByRole( 'button', { name: 'Open' } ).click();
	await page
		.getByRole( 'dialog', { name: 'Night desk' } )
		.getByRole( 'button', { name: 'Delete' } )
		.click();
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Delete' } )
		.click();
	await expect( row ).toHaveCount( 0 );
} );

test( 'an article is written, saved by itself and published', async ( {
	page,
} ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/articles` );
	await page
		.locator( 'main' )
		.getByRole( 'button', { name: 'New article' } )
		.click();
	await expect( page ).toHaveURL( /articles\/\d+$/ );
	const sheet = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const headline = sheet.getByRole( 'textbox', { name: 'Headline' } );
	await headline.fill( 'The bridge opens in spring' );
	await sheet
		.getByRole( 'textbox', { name: 'Introduction' } )
		.fill( 'After three years of work the first cars may cross.' );
	await sheet.getByRole( 'document', { name: 'Add default block' } ).click();
	await page.keyboard.type( 'The city has set a date.' );
	await page.keyboard.press( 'Enter' );
	await page.keyboard.type( 'It is the twelfth of April.' );
	await takePicture( page, 'work-writing' );
	await expect( page.getByText( 'Saved', { exact: true } ) ).toBeVisible( {
		timeout: 15_000,
	} );

	await page.reload();
	await expect( headline ).toHaveValue( 'The bridge opens in spring' );
	await expect(
		sheet.getByText( 'It is the twelfth of April.' )
	).toBeVisible();
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	const dialog = page.getByRole( 'dialog', { name: 'Publish' } );
	await takePicture( page, 'work-publish' );

	// A day typed by hand is the years 2, 20 and 202 first.
	await dialog.getByText( 'Later', { exact: true } ).click();
	await dialog.getByRole( 'spinbutton' ).first().click();
	await page.keyboard.type( '12312099' );
	await expect(
		dialog.getByRole( 'button', { name: 'Publish later' } )
	).toBeEnabled();
	await dialog.getByText( 'Now', { exact: true } ).click();

	await dialog.getByRole( 'button', { name: 'Publish now' } ).click();
	await expect(
		page.getByText( 'The article is on the website.' )
	).toBeVisible();

	// The website shows a change only after "Update".
	await headline.fill( 'The bridge opens in April' );
	await expect( page.getByText( 'Not on the website yet' ) ).toBeVisible();
	await page.getByRole( 'button', { name: 'Update' } ).click();
	await expect(
		page.getByText( 'The website shows the new text.' )
	).toBeVisible();
	const website = await page.request.get( '/?s=bridge+opens' );
	expect( await website.text() ).toContain( 'The bridge opens in April' );

	await page.goto( `${ page.url() }/history` );
	await expect(
		page.getByText( 'The text is the same as now.' )
	).toBeVisible();
	await page.locator( 'main li button' ).nth( 1 ).click();
	await expect( page.locator( 'main ins' ).first() ).toBeVisible();
	await takePicture( page, 'work-history' );
	expect( problems ).toEqual( [] );
} );

test( 'two people write in the same article', async ( { page } ) => {
	await page.goto( `${ NEWSROOM }/articles/1` );
	const sheet = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const headline = sheet.getByRole( 'textbox', { name: 'Headline' } );
	await expect( headline ).toBeVisible();

	// The same person, in a second window.
	const second = await page.context().newPage();
	await second.goto( page.url() );
	const secondHeadline = second
		.frameLocator( 'iframe[name="editor-canvas"]' )
		.getByRole( 'textbox', { name: 'Headline' } );
	await secondHeadline.fill( 'Written in the second window' );
	await second.getByRole( 'button', { name: 'Update' } ).click();
	await expect(
		second.getByText( 'The website shows the new text.' )
	).toBeVisible();

	await headline.fill( 'Written in the first window' );
	await page.getByRole( 'button', { name: 'Update' } ).click();
	await expect(
		page.getByText( 'Somebody else has saved this article' )
	).toBeVisible();
	await takePicture( page, 'work-conflict' );
	await page.getByRole( 'button', { name: 'Show both' } ).click();
	await page.getByRole( 'button', { name: 'Take the other' } ).click();
	await expect( headline ).toHaveValue( 'Written in the second window' );
} );

test( 'sections and topics are made', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/sections` );
	await page
		.locator( 'main' )
		.getByRole( 'button', { name: 'New section' } )
		.first()
		.click();
	const dialog = page.getByRole( 'dialog' );
	await dialog.getByLabel( 'Name' ).first().fill( 'Politics' );
	await takePicture( page, 'work-section' );
	await dialog.getByRole( 'button', { name: /Save|Add/ } ).click();
	await expect(
		page.locator( 'main' ).getByText( 'Politics' ).first()
	).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'the brand color changes, but not to one that nobody can read', async ( {
	page,
} ) => {
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/settings/brand` );
	await page.getByLabel( 'Brand color' ).fill( '#ffee00' );
	await page.getByRole( 'button', { name: 'Save' } ).click();
	await expect(
		page
			.locator( 'main' )
			.getByText( /#[0-9a-f]{6}/i )
			.first()
	).toBeVisible();
	await takePicture( page, 'work-wrong-color' );
	await page.getByLabel( 'Brand color' ).fill( '#0a5c36' );
	await page.getByRole( 'button', { name: 'Save' } ).click();
	await expect( page.getByText( 'The brand was saved.' ) ).toBeVisible();
	await page.reload();
	await expect( page.getByLabel( 'Brand color' ) ).toHaveValue( '#0a5c36' );
	await takePicture( page, 'work-green-brand' );
} );

test( 'a text of a message is changed and comes back', async ( { page } ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/settings/message-texts` );
	await page
		.locator( 'main' )
		.getByRole( 'button', { name: 'Open' } )
		.first()
		.click();
	const dialog = page.getByRole( 'dialog' );
	const title = dialog.getByRole( 'textbox' ).first();
	const words = await title.inputValue();
	await title.fill( `${ words } – new` );
	await expect( dialog.locator( 'section' ) ).toBeVisible();
	await page.waitForTimeout( 1000 );
	await takePicture( page, 'work-message-text' );
	await dialog.getByRole( 'button', { name: 'Save' } ).click();
	await expect( page.getByText( 'Changed', { exact: true } ) ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'the look and the language are remembered', async ( { page } ) => {
	if ( IS_PHONE ) {
		await page.goto( `${ NEWSROOM }/my-account` );
		await page.getByRole( 'button', { name: /Light or dark/ } ).click();
		await page.getByRole( 'option', { name: 'Dark' } ).click();
	} else {
		await page.goto( NEWSROOM );
		await page.getByRole( 'button', { name: 'Light or dark' } ).click();
		await page
			.getByRole( 'menuitemradio', { name: 'Dark' } )
			.or( page.getByRole( 'menuitem', { name: 'Dark' } ) )
			.first()
			.click();
	}
	await expect( page.locator( 'html' ) ).toHaveAttribute(
		'data-color-mode',
		'dark'
	);
	await page.waitForLoadState( 'networkidle' );
	await page.goto( `${ NEWSROOM }/my-account` );
	await expect( page.locator( 'html' ) ).toHaveAttribute(
		'data-color-mode',
		'dark'
	);
	await page.getByRole( 'button', { name: /Language/ } ).click();
	await page.getByRole( 'option', { name: 'বাংলা' } ).click();
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', 'bn-BD' );
	await page.goto( `${ NEWSROOM }/audit-log` );
	await expect( page.locator( 'main h1' ) ).toBeVisible();
	await page.waitForLoadState( 'networkidle' );
	await takePicture( page, 'work-bangla' );
	// The next tests read English.
	await page.goto( `${ NEWSROOM }/my-account` );
	await page.getByRole( 'button', { name: /ভাষা/ } ).click();
	await page.getByRole( 'option', { name: 'English' } ).first().click();
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', 'en-US' );
} );

test( 'a reporter sees only what belongs to the role', async ( {
	browser,
} ) => {
	const page = await browser.newPage( {
		baseURL: 'http://127.0.0.1:8080',
		storageState: NOBODY,
	} );
	await page.goto( `${ NEWSROOM }/login` );
	await page.getByLabel( 'Email or username' ).fill( 'rafi' );
	await page.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await page.getByRole( 'button', { name: 'Sign in', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Skip' } ).click();
	await expect( page.getByRole( 'link', { name: 'People' } ) ).toHaveCount(
		0
	);
	await page.goto( `${ NEWSROOM }/people` );
	await expect(
		page.getByText( 'You have no access to this page' )
	).toBeVisible();
	await takePicture( page, 'work-reporter' );
	await page.getByRole( 'button', { name: /^Your menu/ } ).click();
	await page.getByRole( 'menuitem', { name: 'Sign out' } ).click();
	await expect( page ).toHaveURL( /\/login/ );
} );

test( 'an idea becomes an article that two people have seen', async ( {
	page,
	browser,
} ) => {
	// Two people, one after the other, through the whole workflow.
	test.setTimeout( 180_000 );
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/settings/workflow` );
	await page
		.getByRole( 'group', { name: /^Simple/ } )
		.getByRole( 'button', { name: 'Change' } )
		.click();
	await page
		.getByRole( 'dialog' )
		.getByText( 'For all sections that chose nothing else' )
		.click();
	await takePicture( page, 'work-workflow' );
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Save' } )
		.click();
	await expect( page.getByText( 'In use for all' ) ).toBeVisible();

	const reporter = await browser.newPage( {
		baseURL: 'http://127.0.0.1:8080',
		storageState: NOBODY,
	} );
	await reporter.goto( `${ NEWSROOM }/login` );
	await reporter.getByLabel( 'Email or username' ).fill( 'rafi' );
	await reporter.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await reporter
		.getByRole( 'button', { name: 'Sign in', exact: true } )
		.click();
	await expect(
		reporter.getByRole( 'button', { name: /^Your menu/ } )
	).toBeVisible();
	await reporter.goto( `${ NEWSROOM }/pitches?new=1` );
	const pitch = reporter.getByRole( 'dialog' );
	await pitch
		.getByLabel( 'Your idea in one line' )
		.fill( 'Night on a ferry' );
	await pitch
		.getByLabel( 'Why readers should know it' )
		.fill( 'Thousands cross the river every night.' );
	await pitch.getByRole( 'button', { name: 'Send' } ).click();
	await expect( reporter.getByText( 'Your idea was sent.' ) ).toBeVisible();

	await page.goto( `${ NEWSROOM }/inbox` );
	await page.getByRole( 'link', { name: 'Night on a ferry' } ).click();
	await page.getByRole( 'button', { name: 'Accept…' } ).click();
	await takePicture( page, 'work-pitch' );
	await page.getByRole( 'button', { name: 'Accept', exact: true } ).click();
	await expect( page.getByText( 'The person was told.' ) ).toBeVisible();

	await reporter.goto( `${ NEWSROOM }/assignments` );
	await reporter.getByRole( 'button', { name: 'Night on a ferry' } ).click();
	await reporter.getByRole( 'link', { name: 'Open the article' } ).click();
	const sheet = reporter.frameLocator( 'iframe[name="editor-canvas"]' );
	await expect(
		sheet.getByRole( 'textbox', { name: 'Headline' } )
	).toHaveValue( 'Night on a ferry' );
	await sheet.getByRole( 'document', { name: 'Add default block' } ).click();
	await reporter.keyboard.type( 'The horn sounds at nine.' );
	const settings = await openArticleSettings( reporter );
	await settings.getByRole( 'button', { name: 'Comments' } ).click();
	await reporter
		.getByLabel( 'New comment' )
		.fill( 'Is the captain named correctly?' );
	await reporter.getByRole( 'button', { name: 'Send', exact: true } ).click();
	await expect(
		reporter.getByText( 'Is the captain named correctly?' ).last()
	).toBeVisible();
	await takePicture( reporter, 'work-comments' );
	await closeArticleSettings( reporter );
	await reporter.getByRole( 'button', { name: 'Send in' } ).click();
	await expect( reporter.getByText( 'Now at: Section edit' ) ).toBeVisible();

	await page.goto( `${ NEWSROOM }/articles/board` );
	if ( IS_PHONE ) {
		// A phone shows one step at a time.
		await page.getByRole( 'button', { name: /^Section edit/ } ).click();
	}
	await expect(
		page
			.getByRole( 'region', { name: 'Section edit' } )
			.getByRole( 'link', { name: 'Night on a ferry' } )
	).toBeVisible();
	await takePicture( page, 'work-board' );
	await page.goto( `${ NEWSROOM }/inbox` );
	await takePicture( page, 'work-inbox' );
	const line = page.getByRole( 'group', { name: 'Night on a ferry' } );
	await line.getByRole( 'button', { name: 'Send back' } ).click();
	await page
		.getByRole( 'dialog' )
		.getByLabel( 'What is missing?' )
		.fill( 'Who is the captain?' );
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Send back' } )
		.click();
	await expect( page.getByText( 'It was sent back.' ) ).toBeVisible();

	await reporter.goto( `${ NEWSROOM }/inbox` );
	await expect(
		reporter.getByText( 'Who is the captain?' ).first()
	).toBeVisible();
	await reporter.getByRole( 'link', { name: 'Night on a ferry' } ).click();
	await reporter.getByRole( 'button', { name: 'Send in' } ).click();
	await expect( reporter.getByText( 'Now at: Section edit' ) ).toBeVisible();
	// As long as the article is open there, nobody else can write.
	const articleUrl = reporter.url();
	await waitUntilQuiet( reporter );
	await reporter.goto( `${ NEWSROOM }/inbox` );

	await page.goto( `${ NEWSROOM }/inbox` );
	await line.getByRole( 'button', { name: 'Approve' } ).click();
	await expect( page.getByText( 'Now at: Ready' ) ).toBeVisible();
	await page.getByRole( 'link', { name: 'Night on a ferry' } ).click();
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await page.getByRole( 'button', { name: 'Publish now' } ).click();
	await expect(
		page.getByText( 'The article is on the website.' )
	).toBeVisible();

	// The writer may not change what is published, but suggest it.
	await reporter.goto( articleUrl );
	await reporter.getByRole( 'button', { name: 'Suggest a change' } ).click();
	await sheet
		.getByRole( 'textbox', { name: 'Headline' } )
		.fill( 'A night on the ferry' );
	await reporter.getByRole( 'button', { name: 'Send', exact: true } ).click();
	await reporter
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Send' } )
		.click();
	await expect(
		reporter.getByText( 'An editor looks at your change.' )
	).toBeVisible();

	await page.goto( `${ NEWSROOM }/inbox` );
	await page.getByRole( 'link', { name: 'Night on a ferry' } ).click();
	await expect( page.locator( 'main ins' ).first() ).toBeVisible();
	await takePicture( page, 'work-suggestion' );
	await page.getByRole( 'button', { name: 'Use the change' } ).click();
	// The page of the article loads anew, with the editor of WordPress.
	await expect(
		page.getByText( 'The website shows the change.' )
	).toBeVisible( { timeout: 15_000 } );

	await page.getByRole( 'button', { name: 'Actions' } ).click();
	await page
		.getByRole( 'menuitem', { name: 'Publish a correction' } )
		.click();
	await page
		.getByRole( 'dialog' )
		.getByLabel( 'What readers should know' )
		.fill( 'The ferry leaves at nine, not at ten.' );
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Publish' } )
		.click();
	await expect( page.getByText( 'Readers see it now.' ) ).toBeVisible();
	await page.goto( `${ NEWSROOM }/corrections` );
	await expect(
		page.getByText( 'The ferry leaves at nine, not at ten.' )
	).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'something moves in the calendar', async ( { page } ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/calendar` );
	await page
		.getByRole( 'button', { name: /^New assignment for/ } )
		.first()
		.click();
	const dialog = page.getByRole( 'dialog' );
	await dialog.getByLabel( 'What is it about?' ).fill( 'Budget of the city' );
	await dialog
		.getByRole( 'searchbox', { name: 'Who writes it' } )
		.fill( 'Rafi' );
	await dialog.getByRole( 'button', { name: 'Rafi Islam' } ).click();
	await dialog.getByRole( 'button', { name: 'Give the assignment' } ).click();
	const entry = page.locator( 'main li li', {
		hasText: 'Budget of the city',
	} );
	await expect( entry ).toBeVisible();
	const days = page.locator( 'main ol > li' );
	// A phone shows one day, and things move there with the button.
	if ( ! IS_PHONE ) {
		await entry.dragTo( days.nth( 2 ) );
		await expect(
			days.nth( 2 ).getByText( 'Budget of the city' )
		).toBeVisible();
	}
	// Safari does not count the first click after something was dragged.
	await expect( async () => {
		await entry
			.getByRole( 'button', { name: /^Move:/ } )
			.click( { timeout: 2000 } );
		await expect( page.getByRole( 'dialog' ) ).toBeVisible( {
			timeout: 2000,
		} );
	} ).toPass( { timeout: 15_000 } );
	await page.getByRole( 'dialog' ).getByLabel( 'Time' ).fill( '08:15' );
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Move', exact: true } )
		.click();
	await expect( entry.getByText( /[8৮]:[1১][5৫]/ ) ).toBeVisible();
	await takePicture( page, 'work-calendar' );
	expect( problems ).toEqual( [] );
} );

/**
 * Writes an article for a test and publishes it.
 *
 * @param {import('@playwright/test').Page} page     Page.
 * @param {string}                          headline Headline.
 * @param {string}                          format   Story format.
 */
async function publishArticle( page, headline, format = 'standard' ) {
	await page.goto( `${ NEWSROOM }/articles` );
	return page.evaluate(
		async ( [ words, kind ] ) => {
			const start = window.pressyloStart;
			const run = async ( action, input ) => {
				const answer = await fetch( start.rest_url + action, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': start.request_key,
					},
					body: JSON.stringify( input ),
				} );
				const result = await answer.json();
				if ( ! answer.ok ) {
					throw new Error( JSON.stringify( result ) );
				}
				return result;
			};
			const { id, version } = await run( '/articles/create-article', {
				headline: words,
				story_format: kind,
				content: `<!-- wp:paragraph --><p>${ words }.</p><!-- /wp:paragraph -->`,
			} );
			await run( '/articles/publish-article', {
				article_id: id,
				version,
			} );
			return id;
		},
		[ headline, format ]
	);
}

test( 'an article is put at the top of the front page', async ( { page } ) => {
	await publishArticle( page, 'The river has reached the town' );
	await publishArticle( page, 'A quiet day at the market' );
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/front-page` );
	await page
		.getByRole( 'button', { name: 'Choose an article' } )
		.first()
		.click();
	const dialog = page.getByRole( 'dialog', { name: 'Choose an article' } );
	await dialog.getByLabel( 'Headline' ).fill( 'The river' );
	await dialog
		.getByRole( 'button', { name: /The river has reached/ } )
		.click();
	await expect( dialog ).toBeHidden();
	await expect(
		page.getByText( 'Draft. Readers do not see it yet.' )
	).toBeVisible();
	// The real page stands beside the list.
	await expect(
		page
			.frameLocator( 'iframe[title="Preview of this page"]' )
			.locator( 'main h2' )
			.first()
	).toContainText( 'The river has reached the town' );
	await takePicture( page, 'work-front-page' );
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await expect(
		page.getByText( 'The page is on the website.' )
	).toBeVisible();
	await page.goto( '/' );
	await expect( page.locator( 'main h2' ).first() ).toContainText(
		'The river has reached the town'
	);
	expect( problems ).toEqual( [] );
} );

test( 'breaking news is public in one step, and several articles change at once', async ( {
	page,
} ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/` );
	await page
		.getByRole( 'banner' )
		.getByRole( 'link', { name: 'Breaking' } )
		.click();
	const headline = 'The harbour is closed after a fire';
	await page.getByLabel( 'Headline' ).fill( headline );
	await page
		.getByLabel( 'What has happened?' )
		.fill( 'Nobody is hurt. Ferries wait outside the harbour.' );
	await page.getByRole( 'button', { name: /Section/ } ).click();
	await page.getByRole( 'option' ).nth( 1 ).click();
	await page.getByRole( 'button', { name: 'Publish now' } ).click();
	await expect(
		page.getByText( 'The article is on the website.' )
	).toBeVisible();
	// Safari reports parts that were still on their way when the page is left.
	await waitUntilQuiet( page );

	await page.goto( `${ NEWSROOM }/articles?search=harbour` );
	await page.getByRole( 'button', { name: 'Mine' } ).click();
	await page
		.getByRole( 'checkbox', { name: headline } )
		.first()
		.check( { force: true } );
	await takePicture( page, 'work-several-articles' );
	await page.getByRole( 'button', { name: 'Take off the website' } ).click();
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Take off the website' } )
		.click();
	await expect( page.getByText( '1 entry is done.' ) ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'a reader keeps a list of what was read, only on the device', async ( {
	page,
} ) => {
	const id = await publishArticle( page, 'The library opens on Sundays' );
	const problems = watchProblems( page );
	await page.goto( '/account/history/' );
	await page.getByLabel( /Remember what I read/ ).check();
	await page.goto( `/?p=${ id }` );
	await page.goto( '/account/history/' );
	const line = page
		.locator( '[data-pressylo-history-list]' )
		.getByRole( 'link', { name: 'The library opens on Sundays' } );
	await expect( line ).toBeVisible();
	await page.getByLabel( /Remember what I read/ ).uncheck();
	await expect( line ).toHaveCount( 0 );
	expect( problems ).toEqual( [] );
} );

test( 'the breaking bar shows a message', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/breaking` );
	await page.getByRole( 'button', { name: 'Add a message' } ).click();
	await page
		.getByLabel( 'Text', { exact: true } )
		.first()
		.fill( 'Schools stay closed today' );
	await takePicture( page, 'work-breaking' );
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await expect( page.getByText( 'Readers see the new bar.' ) ).toBeVisible();
	await page.goto( '/' );
	await expect( page.getByText( 'Schools stay closed today' ) ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'several breaking messages slide or scroll, and readers can stop them', async ( {
	page,
} ) => {
	const problems = watchProblems( page );
	const words = [ 'The bridge is open again', 'The port is closed today' ];
	await page.goto( `${ NEWSROOM }/breaking` );
	for ( const text of words ) {
		await page.getByRole( 'button', { name: 'Add a message' } ).click();
		await page.getByLabel( 'Text', { exact: true } ).first().fill( text );
	}
	const save = async () => {
		await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
		await expect(
			page.getByText( 'Readers see the new bar.' )
		).toBeVisible();
	};
	await save();
	await page.goto( '/' );
	const bar = page.locator( '[data-breaking]' );
	const shown = bar.getByRole( 'listitem' ).first();
	await expect( bar ).toHaveAttribute( 'data-motion', 'slide' );
	await expect( shown ).toHaveText( words[ 1 ] );
	// The next one comes by itself.
	await expect( shown ).toHaveText( words[ 0 ], { timeout: 8000 } );
	const pause = bar.getByRole( 'button', { name: 'Pause headlines' } );
	await pause.click();
	await expect( pause ).toHaveAttribute( 'aria-pressed', 'true' );
	await bar.getByRole( 'button', { name: 'Previous headline' } ).click();
	await expect( shown ).toHaveText( words[ 1 ] );

	await page.goto( `${ NEWSROOM }/breaking` );
	await page
		.getByRole( 'radio', { name: /^Scroll/ } )
		.check( { force: true } );
	await takePicture( page, 'work-breaking-movement' );
	await save();
	await page.goto( '/' );
	await expect( bar ).toHaveAttribute( 'data-motion', 'scroll' );
	const list = bar.getByRole( 'list' );
	const getPlace = () =>
		list.evaluate( ( element ) => element.getBoundingClientRect().x );
	const first = await getPlace();
	await expect.poll( getPlace ).not.toBe( first );
	await pause.click();
	// It stops with the next picture that the browser draws.
	await page.waitForTimeout( 100 );
	const stopped = await getPlace();
	await page.waitForTimeout( 300 );
	expect( await getPlace() ).toBe( stopped );
	expect( problems ).toEqual( [] );
} );

test( 'two people change the breaking bar, and nobody loses words', async ( {
	page,
} ) => {
	const other = await page.context().newPage();
	const addMessage = async ( tab, words ) => {
		await tab.goto( `${ NEWSROOM }/breaking` );
		await tab.getByRole( 'button', { name: 'Add a message' } ).click();
		await tab.getByLabel( 'Text', { exact: true } ).first().fill( words );
	};
	const save = ( tab ) =>
		tab.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await addMessage( page, 'My own words' );
	await addMessage( other, 'Words of a colleague' );
	await save( other );
	await expect( other.getByText( 'Readers see the new bar.' ) ).toBeVisible();
	await save( page );
	await expect(
		page.getByText( /^This was changed meanwhile/ ).first()
	).toBeVisible();
	const text = page.getByLabel( 'Text', { exact: true } ).first();
	await expect( text ).toHaveValue( 'My own words' );
	await page.getByRole( 'button', { name: 'Show the new version' } ).click();
	await expect( text ).toHaveValue( 'Words of a colleague' );
	await other.close();
} );

test( 'readers get a new entry of a live blog', async ( { page } ) => {
	const id = await publishArticle( page, 'Election night', 'live_blog' );
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/live-blogs/${ id }` );
	await page
		.getByLabel( 'What is happening?' )
		.fill( 'The first votes are counted.' );
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await expect(
		page.getByText( 'Readers have the new entry.' )
	).toBeVisible();
	await expect(
		page.locator( 'main article' ).getByText( 'The first votes' )
	).toBeVisible();
	await takePicture( page, 'work-live-blog' );
	await page.goto( `/?p=${ id }` );
	await expect( page.getByText( 'The first votes' ).first() ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'articles become a special coverage', async ( { page } ) => {
	await publishArticle( page, 'Who may vote this year' );
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/coverage` );
	await page
		.getByRole( 'button', { name: 'New special coverage' } )
		.first()
		.click();
	await page.getByLabel( 'Name' ).fill( 'Election' );
	await page.getByRole( 'button', { name: 'Create' } ).click();
	await expect( page ).toHaveURL( /coverage\/\d+$/ );
	await page.getByLabel( 'Add an article' ).fill( 'Who may' );
	await page.getByRole( 'button', { name: /Who may vote/ } ).click();
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await expect(
		page.locator( 'main' ).getByText( 'On the website' )
	).toBeVisible();
	await takePicture( page, 'work-coverage' );
	const website = await page.request.get(
		await page
			.getByRole( 'link', { name: 'Look at it (new tab)' } )
			.getAttribute( 'href' )
	);
	expect( await website.text() ).toContain( 'Who may vote this year' );
	expect( problems ).toEqual( [] );
} );

test( 'the printed newspaper comes to the website', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/epaper` );
	await page.getByRole( 'button', { name: 'New edition' } ).first().click();
	await page.getByLabel( 'Name' ).fill( 'City' );
	await page.getByRole( 'button', { name: 'Create' } ).click();
	await expect( page ).toHaveURL( /epaper\/\d+$/ );
	await page.getByRole( 'button', { name: 'Add pages' } ).click();
	const library = page.getByRole( 'dialog' );
	await library
		.getByRole( 'button', { name: /Newspaper page 1/ } )
		.first()
		.click();
	await library
		.getByRole( 'button', { name: /Newspaper page 2/ } )
		.first()
		.click();
	await library.getByRole( 'button', { name: 'Use it' } ).click();
	await page.getByLabel( 'Page 2', { exact: true } ).fill( 'Sport' );
	await page.getByRole( 'button', { name: 'Move page 2 forward' } ).click();
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await expect(
		page.locator( 'main' ).getByText( 'On the website' )
	).toBeVisible();
	await takePicture( page, 'work-epaper' );
	await page.goto(
		await page
			.getByRole( 'link', { name: 'Look at it (new tab)' } )
			.getAttribute( 'href' )
	);
	await expect(
		page.getByRole( 'link', { name: 'Page 1: Sport' } )
	).toBeVisible();
	await page.getByRole( 'link', { name: 'Page 1: Sport' } ).click();
	const viewer = page.getByRole( 'dialog', { name: 'Page 1: Sport' } );
	await expect( viewer ).toBeVisible();
	await viewer.getByRole( 'button', { name: 'Next page' } ).click();
	await expect(
		page.getByRole( 'dialog', { name: 'Page 2' } )
	).toBeVisible();
	await takePicture( page, 'work-epaper-reader' );
	await page.keyboard.press( 'Escape' );
	await expect( page.getByRole( 'dialog' ) ).toHaveCount( 0 );
	expect( problems ).toEqual( [] );
} );

test( 'an old address leads to a new one', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/redirects` );
	await page.getByRole( 'button', { name: 'New entry' } ).first().click();
	await page
		.getByRole( 'textbox', { name: 'Old address' } )
		.fill( '/former-page' );
	await page.getByLabel( 'New address' ).fill( '/?p=1' );
	await takePicture( page, 'work-redirect' );
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await expect( page.getByText( '/former-page' ).first() ).toBeVisible();
	const answer = await page.request.get( '/former-page' );
	expect( answer.ok() ).toBe( true );
	expect( answer.url() ).not.toContain( 'former-page' );
	expect( problems ).toEqual( [] );
} );

test( 'readers of the week are shown', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/analytics` );
	await expect(
		page.getByText( 'Search engines', { exact: true } )
	).toBeVisible();
	await page.locator( 'main a[href*="analytics/articles/1?"]' ).click();
	await expect( page ).toHaveURL( /analytics\/articles\/1/ );
	await expect( page.getByText( 'Read of the text' ).first() ).toBeVisible();
	await takePicture( page, 'work-article-report' );
	expect( problems ).toEqual( [] );
} );

test( 'an ad is sold, billed and paid', async ( { page } ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/ads/advertisers?new=1` );
	const dialog = page.getByRole( 'dialog' );
	await dialog.getByLabel( 'Name' ).first().fill( 'River Bank' );
	await dialog.getByRole( 'button', { name: 'Save' } ).click();
	await expect(
		page.getByRole( 'button', { name: 'River Bank' } )
	).toBeVisible();

	await page.goto( `${ NEWSROOM }/ads/orders?new=1` );
	await dialog.getByLabel( 'Advertiser' ).fill( 'River' );
	await dialog.getByRole( 'button', { name: /River Bank/ } ).click();
	await dialog.getByRole( 'button', { name: 'Create' } ).click();
	await expect( page ).toHaveURL( /ads\/orders\/\d+$/ );
	await page.getByRole( 'button', { name: 'Add a line' } ).click();
	await page
		.getByLabel( 'Text on the invoice' )
		.fill( 'Front page in January' );
	await page.getByRole( 'textbox', { name: 'Price' } ).fill( '5000' );
	await page.keyboard.press( 'Tab' );
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await expect(
		page
			.locator( 'main' )
			.getByText( /5,000|৫,০০০/ )
			.last()
	).toBeVisible();
	await page.getByRole( 'button', { name: 'Confirm', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Write an invoice' } ).click();
	await takePicture( page, 'work-order' );
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Write the invoice' } )
		.click();
	await expect( page ).toHaveURL( /ads\/invoices\/\d+$/ );
	await expect(
		page.locator( 'main article' ).getByText( 'Front page in January' )
	).toBeVisible();
	await takePicture( page, 'work-invoice' );
	await page.getByRole( 'button', { name: 'Payment', exact: true } ).click();
	await dialog.getByRole( 'button', { name: 'Save' } ).click();
	await expect(
		page.locator( 'main' ).getByText( 'Paid', { exact: true } )
	).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'a page is written and enters a menu', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/pages` );
	await page.getByRole( 'button', { name: 'New page' } ).first().click();
	await page.getByLabel( 'Title' ).fill( 'About our newspaper' );
	await page.getByRole( 'button', { name: 'Create' } ).click();
	await expect( page ).toHaveURL( /pages\/\d+$/ );
	const sheet = page.frameLocator( 'iframe[name="editor-canvas"]' );
	// The account reads WordPress in Bangla, so the name of this place is not in English.
	const lines = sheet.locator( 'p[contenteditable]' );
	// The editor gives a new line the cursor a moment after it is there.
	const hasCursor = ( line, timeout = 5000 ) =>
		expect
			.poll(
				() =>
					line.evaluate( ( element ) =>
						element.contains(
							element.ownerDocument.getSelection().anchorNode
						)
					),
				{ timeout }
			)
			.toBe( true );
	// A click while the editor is still loading does nothing.
	await expect( async () => {
		await sheet.getByRole( 'document' ).last().click();
		await hasCursor( lines.first(), 1500 );
	} ).toPass( { timeout: 20_000 } );
	await page.keyboard.type( 'We report from here since 1971.' );
	await page.keyboard.press( 'Enter' );
	await hasCursor( lines.nth( 1 ) );
	await page.keyboard.type( '/Key points' );
	await page.getByRole( 'option', { name: 'Key points' } ).click();
	await expect(
		sheet.locator( '.wp-block-pressylo-key-points h3' )
	).toHaveText( 'Key points' );
	const point = sheet.locator( '.wp-block-pressylo-key-points li' ).first();
	await point.click();
	await hasCursor( point );
	await page.keyboard.type( 'Every day a new newspaper' );
	await takePicture( page, 'work-page' );
	await page.getByRole( 'button', { name: 'Publish' } ).click();
	await expect(
		page.getByText( 'The page is on the website.' )
	).toBeVisible();

	await page.goto( `${ NEWSROOM }/menus` );
	await page.getByRole( 'button', { name: 'Add an entry' } ).click();
	const dialog = page.getByRole( 'dialog', { name: 'New entry' } );
	await dialog.getByRole( 'button', { name: /Leads to/ } ).click();
	await page.getByRole( 'option', { name: 'Page' } ).click();
	await dialog.getByRole( 'button', { name: /Page/ } ).last().click();
	await page.getByRole( 'option', { name: 'About our newspaper' } ).click();
	await dialog.getByLabel( 'Name in the menu' ).fill( 'About us' );
	await dialog.getByRole( 'button', { name: 'Add', exact: true } ).click();
	await takePicture( page, 'work-menu' );
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await expect( page.getByText( 'Readers see the new menu.' ) ).toBeVisible();
	await page.goto( '/' );
	await page.getByRole( 'link', { name: 'About us' } ).first().click();
	await expect(
		page.getByText( 'We report from here since 1971.' )
	).toBeVisible();
	await expect(
		page.locator( '.wp-block-pressylo-key-points' )
	).toContainText( 'Every day a new newspaper' );
	expect( problems ).toEqual( [] );
} );

test( 'work is done by itself', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/automations` );
	await page.getByRole( 'link', { name: /Use it.*Tell colleagues/ } ).click();
	await page.getByLabel( 'Name', { exact: false } ).first().fill( 'Tell me' );
	await page.getByRole( 'searchbox', { name: 'Who' } ).fill( 'Rafi' );
	await page
		.getByRole( 'listitem' )
		.getByRole( 'button', { name: 'Rafi Islam' } )
		.first()
		.click();
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	const row = page.getByRole( 'group', { name: 'Tell me' } );
	await expect( row ).toBeVisible();
	await takePicture( page, 'work-automation' );
	await row.getByRole( 'link', { name: 'Tell me' } ).click();
	await expect(
		page.getByRole( 'heading', { name: 'Try it' } )
	).toBeVisible();
	await page.getByRole( 'button', { name: 'Delete' } ).click();
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Delete' } )
		.click();
	await expect( row ).toHaveCount( 0 );
	expect( problems ).toEqual( [] );
} );

test( 'AI helps and a person decides', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/articles` );
	await page
		.getByRole( 'link', { name: 'The ferry gets a rival' } )
		.first()
		.click();
	const panel = await openArticleSettings( page );
	await expect(
		panel.getByText( 'The bridge has cost 90 million dollars.' )
	).toBeVisible();
	await takePicture( page, 'work-ai-draft' );
	await panel.getByRole( 'button', { name: 'I have checked it' } ).click();
	await expect(
		panel.getByText( 'Check these sentences', { exact: false } )
	).toHaveCount( 0 );
	await panel
		.getByRole( 'button', { name: 'Ideas for the headline' } )
		.click();
	const ideas = page.getByRole( 'dialog', {
		name: 'Ideas for the headline',
	} );
	await ideas.getByText( 'First buses cross the new bridge' ).click();
	await takePicture( page, 'work-ai-headlines' );
	await ideas.getByRole( 'button', { name: 'Take it' } ).click();
	// The article comes anew with its headline. On a phone the settings are closed then.
	await expect(
		page.getByRole( 'dialog', { name: 'Settings of the article' } )
	).toHaveCount( 0 );
	const sheet = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await expect(
		sheet.getByRole( 'textbox', { name: 'Headline' } )
	).toHaveValue( 'First buses cross the new bridge' );

	// One paragraph gets better words.
	await sheet.getByText( 'Cars may cross from May.' ).first().click();
	await openArticleSettings( page );
	await panel.getByRole( 'button', { name: 'Paragraph' } ).click();
	await panel.getByRole( 'button', { name: 'Show me' } ).click();
	await expect( panel.locator( 'ins' ).first() ).toBeVisible();
	await takePicture( page, 'work-ai-improve' );
	await panel.getByRole( 'button', { name: 'Take it' } ).click();
	await expect(
		sheet.getByText( 'The first bus of the day crosses the new bridge.' )
	).toBeVisible();

	// The assistant prepares something.
	await page.goto( `${ NEWSROOM }/assistant` );
	await page.getByRole( 'button', { name: 'What is late today?' } ).click();
	await expect(
		page.getByText( 'Two articles are late today', { exact: false } )
	).toBeVisible();
	await page
		.getByRole( 'textbox', { name: 'Your question' } )
		.fill( 'Make a topic for the bridge' );
	await page.getByRole( 'button', { name: 'Ask', exact: true } ).click();
	await expect( page.getByText( 'River bridge' ) ).toBeVisible();
	await takePicture( page, 'work-ai-assistant' );
	await page.getByRole( 'button', { name: 'Yes, do it' } ).click();
	await expect(
		page.getByRole( 'main' ).getByText( 'Done', { exact: true } )
	).toBeVisible();
	await page.goto( `${ NEWSROOM }/topics` );
	await expect( page.getByText( 'River bridge' ).first() ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'an AI app is connected and leaves again', async ( { page } ) => {
	const problems = watchProblems( page );
	const back = 'http://127.0.0.1:9797/back';
	await page.route( `${ back }*`, ( route ) =>
		route.fulfill( { contentType: 'text/html', body: '<h1>App</h1>' } )
	);
	const answer = await page.request.post(
		'/wp-json/pressylo/v1/ai-apps/register',
		{ data: { client_name: 'Desk helper', redirect_uris: [ back ] } }
	);
	expect( answer.status() ).toBe( 201 );
	const { client_id: app } = await answer.json();
	await confirmIdentity( page );
	const wish = new URLSearchParams( {
		response_type: 'code',
		client_id: app,
		redirect_uri: back,
		state: 'abc',
		code_challenge: 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
		code_challenge_method: 'S256',
	} );
	await page.goto( `/wp-json/pressylo/v1/ai-apps/authorize?${ wish }` );
	await expect(
		page.getByRole( 'heading', { name: 'Connect "Desk helper"?' } )
	).toBeVisible();
	await takePicture( page, 'work-ai-app' );
	await checkAccess( page );
	await page.getByRole( 'button', { name: 'Connect', exact: true } ).click();
	await expect( page ).toHaveURL(
		/127\.0\.0\.1:9797\/back\?code=.+state=abc/
	);
	const keys = await page.request.post(
		'/wp-json/pressylo/v1/ai-apps/token',
		{
			form: {
				grant_type: 'authorization_code',
				code: new URL( page.url() ).searchParams.get( 'code' ),
				client_id: app,
				redirect_uri: back,
				code_verifier: 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
			},
		}
	);
	expect( keys.status() ).toBe( 200 );
	await page.goto( `${ NEWSROOM }/my-account/ai-apps` );
	const row = page.getByRole( 'group', { name: 'Desk helper' } );
	await expect( row ).toBeVisible();
	await takePicture( page, 'work-ai-apps' );
	await row.getByRole( 'button', { name: 'Disconnect' } ).click();
	await page
		.getByRole( 'alertdialog' )
		.getByRole( 'button', { name: 'Disconnect' } )
		.click();
	await expect( row ).toHaveCount( 0 );
	expect( problems ).toEqual( [] );
} );

test( 'a notice of a reader comes to the website', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( '/classifieds/new/' );
	await page.getByLabel( 'Other notices' ).check();
	await page.getByLabel( 'Title' ).fill( 'Piano to give away' );
	await page.getByLabel( 'Text' ).fill( 'Somebody must carry it.' );
	await page.getByLabel( /How to reach you/ ).fill( '555 0199' );
	// People need longer than a program.
	await page.waitForTimeout( 2500 );
	await page.getByRole( 'button', { name: 'Send', exact: true } ).click();
	await expect(
		page.getByText( 'We look at your notice soon.' )
	).toBeVisible();

	await page.goto( `${ NEWSROOM }/classifieds` );
	await page.getByRole( 'button', { name: 'Piano to give away' } ).click();
	await page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Approve' } )
		.click();
	await expect( page.getByRole( 'dialog' ) ).toHaveCount( 0 );
	await page.goto( '/classifieds/' );
	await page.getByRole( 'link', { name: 'Piano to give away' } ).click();
	await expect( page.getByText( '555 0199' ) ).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'a new newspaper is set up', async ( { page } ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/` );
	await page.getByRole( 'link', { name: 'Start', exact: true } ).click();
	const next = page.getByRole( 'button', { name: 'Save and continue' } );
	const skip = page.getByRole( 'button', { name: 'Skip', exact: true } );
	const question = ( name ) =>
		expect( page.getByRole( 'heading', { name, level: 2 } ) ).toBeVisible();
	const newspaper = page.getByLabel( 'Name of the newspaper' );
	await newspaper.fill( 'River' );
	// Whoever types keeps the place, also when the page is complete later.
	await page.waitForTimeout( 400 );
	await expect( newspaper ).toBeFocused();
	await page.keyboard.type( ' Post' );
	await expect( newspaper ).toHaveValue( 'River Post' );
	await next.click();
	await question( 'What kind of newspaper is it?' );
	await page.getByText( 'Local news' ).click();
	await next.click();
	await question( 'Which sections do you have?' );
	await page
		.locator( 'label' )
		.filter( {
			has: page.getByRole( 'checkbox', { name: 'Add “Schools”' } ),
		} )
		.click();
	await next.click();
	await question( 'How many are you?' );
	await skip.click();
	await question( 'How should the website look?' );
	await skip.click();
	await question( 'Do you want help from AI?' );
	await skip.click();
	await question( 'How do readers find you?' );
	await next.click();
	await question( 'Is the website fast?' );
	await next.click();
	await question( 'Your newspaper is ready' );
	await page.getByText( 'Make the pages every newspaper needs' ).click();
	await takePicture( page, 'work-setup-ready' );
	await page.getByRole( 'button', { name: 'Finish' } ).click();
	await expect( page.getByText( 'Your next steps' ) ).toBeVisible();
	await takePicture( page, 'work-next-steps' );
	await page.goto( '/' );
	await expect( page ).toHaveTitle( /River Post/ );
	await expect(
		page
			.getByRole( 'contentinfo' )
			.getByRole( 'link', { name: 'Contact', exact: true } )
	).toBeVisible();
	expect( problems ).toEqual( [] );
} );

test( 'a newsletter is written and sent', async ( { page } ) => {
	const problems = watchProblems( page );
	await confirmIdentity( page );
	await page.goto( `${ NEWSROOM }/newsletters` );
	await page.getByRole( 'link', { name: 'Good morning' } ).first().click();
	await expect( page ).toHaveURL( /newsletters\/issues\/\d+/ );
	await page
		.getByRole( 'textbox', { name: 'Subject' } )
		.fill( 'Good morning, dear readers' );
	await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await expect( page.getByText( 'Saved.' ) ).toBeVisible();
	await page.getByRole( 'button', { name: 'Send', exact: true } ).click();
	await page
		.getByRole( 'dialog', { name: 'Send' } )
		.getByRole( 'button', { name: 'Send now' } )
		.click();
	await expect( page.getByText( 'The issue is going out.' ) ).toBeVisible();
	await takePicture( page, 'work-newsletter' );
	expect( problems ).toEqual( [] );
} );

test( 'an article of another app is used', async ( { page } ) => {
	const problems = watchProblems( page );
	await page.goto( `${ NEWSROOM }/imports/items` );
	const title = 'Ferry timetable changes in January';
	// We may print what our own app sends, so it is a draft at once.
	const draft = page.getByRole( 'link', { name: title } ).first();
	await expect( draft ).toBeVisible();
	await takePicture( page, 'work-import' );
	await draft.click();
	await expect( page ).toHaveURL( /articles\/\d+$/ );
	await expect(
		page
			.frameLocator( 'iframe[name="editor-canvas"]' )
			.getByRole( 'textbox', { name: 'Headline' } )
	).toHaveValue( title );
	expect( problems ).toEqual( [] );
} );

test( 'a reader saves, follows and leaves', async ( { page, browser } ) => {
	const headline = 'The old lighthouse shines again';
	const id = await publishArticle( page, headline );
	const reader = await browser.newPage( {
		baseURL: 'http://127.0.0.1:8080',
		storageState: NOBODY,
	} );
	const problems = watchProblems( reader );
	await reader.goto( `${ NEWSROOM }/login` );
	await reader.getByLabel( 'Email or username' ).fill( 'nila' );
	await reader.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await reader
		.getByRole( 'button', { name: 'Sign in', exact: true } )
		.click();
	await expect( reader ).toHaveURL( /\/account/ );

	for ( const [ kind, words, list, text ] of [
		[ 'save', 'Saved', 'saved', headline ],
		[ 'section', 'Following', 'following', 'News' ],
	] ) {
		await reader.goto( `/?p=${ id }` );
		const mark = reader
			.locator( `main [data-pressylo-mark="${ kind }"]` )
			.first();
		await expect( mark ).toHaveAttribute( 'aria-pressed', 'false' );
		const answer = reader.waitForResponse( /save-article|follow-item/ );
		await mark.click();
		expect( ( await answer ).status() ).toBe( 200 );
		await expect( mark ).toHaveText( words );
		await reader.goto( `/account/${ list }/` );
		await expect(
			reader.locator( 'main' ).getByRole( 'link', { name: text } ).first()
		).toBeVisible();
	}

	await reader.goto( '/account/profile/' );
	await reader.locator( 'summary', { hasText: 'Delete my account' } ).click();
	const form = reader
		.locator( 'details' )
		.filter( { hasText: 'Delete my account' } );
	await form.locator( 'input[type="password"]' ).fill( PASSWORD );
	await takePicture( reader, 'work-reader-leaves' );
	// People need longer than a program.
	await reader.waitForTimeout( 2500 );
	await form.getByRole( 'button', { name: 'Delete for ever' } ).click();
	await expect(
		reader.getByText( 'Your account is deleted.' )
	).toBeVisible();
	await reader.goto( '/account/profile/' );
	await expect( form ).toHaveCount( 0 );
	// The browser forgets that somebody was signed in.
	await expect
		.poll( async () =>
			( await reader.context().cookies() ).map( ( { name } ) => name )
		)
		.not.toContain( 'pressylo_reader' );
	expect( problems ).toEqual( [] );
} );

test( 'one page of the Newsroom follows the other at once', async ( {
	page,
} ) => {
	test.skip( IS_PHONE, 'The menu is closed on a phone.' );
	await page.goto( `${ NEWSROOM }/inbox` );
	await waitUntilQuiet( page );
	const change = async ( path ) =>
		page.evaluate( async ( address ) => {
			const link = [ ...document.querySelectorAll( 'nav a' ) ].find(
				( one ) => one.pathname.endsWith( address )
			);
			const old = document.querySelector( 'main h1' )?.textContent;
			const begin = performance.now();
			link.click();
			while ( document.querySelector( 'main h1' )?.textContent === old ) {
				await new Promise( window.requestAnimationFrame );
				if ( performance.now() - begin > 5000 ) {
					break;
				}
			}
			return performance.now() - begin;
		}, path );
	// Once to load the parts, then it is measured.
	await change( '/articles' );
	await change( '/inbox' );
	const times = [
		await change( '/articles' ),
		await change( '/inbox' ),
		await change( '/articles' ),
	].sort( ( a, b ) => a - b );
	expect( times[ 1 ] ).toBeLessThan( 300 );
} );
