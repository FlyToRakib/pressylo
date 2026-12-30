/**
 * The first visit of an owner: password, second step, recovery codes. The other
 * tests go on with this session.
 */
import { expect, test } from '@playwright/test';
import {
	checkAccess,
	createCode,
	NEWSROOM,
	NOBODY,
	PASSWORD,
	takePicture,
	watchProblems,
} from './tools.mjs';

test( 'an owner signs in and protects the account', async ( {
	page,
	browser,
} ) => {
	const problems = watchProblems( page );
	await page.goto( NEWSROOM );
	await expect( page ).toHaveURL( /\/newsroom\/login/ );
	await expect(
		page.getByRole( 'heading', { name: 'Sign in' } )
	).toBeVisible();
	await checkAccess( page );
	await takePicture( page, 'sign-in' );

	await page.getByLabel( 'Email or username' ).fill( 'anna' );
	await page.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await page.getByRole( 'button', { name: 'Sign in', exact: true } ).click();

	await expect( page.getByRole( 'dialog' ) ).toContainText( 'Welcome to' );
	await takePicture( page, 'welcome' );
	await page.getByRole( 'button', { name: 'Skip' } ).click();
	await page.getByRole( 'link', { name: 'Set it up' } ).click();

	await page.getByRole( 'button', { name: 'Set up' } ).first().click();
	const confirmation = page.getByRole( 'dialog', {
		name: 'Is it really you?',
	} );
	const setup = page.getByRole( 'dialog', {
		name: 'Set up an authenticator app',
	} );
	await expect( confirmation.or( setup ).last() ).toBeVisible();
	if ( await confirmation.isVisible() ) {
		await confirmation.getByLabel( 'Your password' ).fill( PASSWORD );
		await confirmation.getByRole( 'button', { name: 'Confirm' } ).click();
	}
	await setup.getByText( 'Enter the key by hand' ).click();
	const secret = await setup.locator( 'details p' ).innerText();
	await checkAccess( page );
	await takePicture( page, 'second-step-setup' );
	await setup
		.getByRole( 'textbox', { name: 'Code' } )
		.fill( createCode( secret ) );
	await setup.getByRole( 'button', { name: 'Switch on' } ).click();

	const codes = page.getByRole( 'dialog', { name: 'Your recovery codes' } );
	await expect( codes ).toBeVisible();
	const recoveryCode = await codes
		.getByRole( 'listitem' )
		.first()
		.innerText();
	await codes.getByRole( 'button', { name: 'I have saved them' } ).click();
	await expect( page.getByRole( 'link', { name: 'Set it up' } ) )
		.toHaveCount( 0, { timeout: 1000 } )
		.catch( () => page.reload() );
	await page.context().storageState( { path: 'test-results/owner.json' } );
	expect( problems ).toEqual( [] );

	// Another device is asked for the second step.
	const context = await browser.newContext( {
		baseURL: 'http://127.0.0.1:8080',
		storageState: NOBODY,
	} );
	const other = await context.newPage();
	await other.goto( `${ NEWSROOM }/people` );
	await other.getByLabel( 'Email or username' ).fill( 'anna' );
	await other.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await other.getByRole( 'button', { name: 'Sign in', exact: true } ).click();
	await expect(
		other.getByRole( 'heading', { name: 'One more step' } )
	).toBeVisible();
	await checkAccess( other );
	await takePicture( other, 'second-step' );
	await other.getByRole( 'button', { name: 'Use a recovery code' } ).click();
	await other.getByRole( 'textbox', { name: 'Code' } ).fill( recoveryCode );
	await other.getByRole( 'button', { name: 'Sign in', exact: true } ).click();
	await expect( other ).toHaveURL( /\/newsroom\/people$/ );
	await expect(
		other.getByRole( 'heading', { name: 'People' } )
	).toBeVisible();
} );

test( 'a forgotten password and a broken link', async ( { page } ) => {
	await page.goto( `${ NEWSROOM }/login` );
	await page.getByRole( 'link', { name: 'Forgot your password?' } ).click();
	await page.getByLabel( 'Email or username' ).fill( 'nobody@example.com' );
	await page.getByRole( 'button', { name: 'Send the link' } ).click();
	await expect( page.getByRole( 'status' ) ).toContainText(
		'If there is an account'
	);
	await page.goto( `${ NEWSROOM }/login/new-password` );
	await expect( page.getByText( 'This link is not complete' ) ).toBeVisible();
	await page.goto( `${ NEWSROOM }/login/new-password#token=1.wrong` );
	await page.reload();
	await page.getByLabel( 'New password' ).fill( `${ PASSWORD }-new` );
	await takePicture( page, 'new-password' );
	await page.getByRole( 'button', { name: 'Save the password' } ).click();
	await expect( page.getByRole( 'alert' ) ).toBeVisible();
} );
