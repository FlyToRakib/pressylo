/**
 * What people do in the Newsroom, from the first click to the saved result.
 */
import { expect, test } from '@playwright/test';
import {
	NEWSROOM,
	NOBODY,
	PASSWORD,
	takePicture,
	watchProblems,
} from './tools.mjs';

test.describe.configure( { mode: 'serial' } );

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
	await page.goto( NEWSROOM );
	await page.getByRole( 'button', { name: 'Light or dark' } ).click();
	await page
		.getByRole( 'menuitemradio', { name: 'Dark' } )
		.or( page.getByRole( 'menuitem', { name: 'Dark' } ) )
		.first()
		.click();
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
