/**
 * Every screen: it opens without an error, a machine finds nothing that keeps
 * people out, and nothing is cut off.
 */
import { expect, test } from '@playwright/test';
import {
	checkAccess,
	NEWSROOM,
	takePicture,
	waitUntilQuiet,
	watchProblems,
} from './tools.mjs';

const SCREENS = [
	'',
	'inbox',
	'analytics',
	'analytics?from=2020-01-01&until=2019-01-01',
	'analytics/articles/1',
	'analytics/production',
	'calendar',
	'calendar?view=month',
	'articles',
	'articles/board',
	'articles/1',
	'articles/1/history',
	'assignments',
	'assignments?new=1',
	'pitches',
	'corrections',
	'front-page',
	'breaking',
	'breaking-news',
	'pages',
	'pages?new=1',
	'pages/2',
	'menus',
	'speed',
	'live-blogs',
	'coverage',
	'coverage?new=1',
	'classifieds',
	'classifieds?new=1',
	'epaper',
	'epaper?new=1',
	'epaper/1',
	'setup?step=publication',
	'setup?step=kind',
	'setup?step=sections',
	'setup?step=team',
	'setup?step=look',
	'setup?step=ai',
	'setup?step=search',
	'setup?step=speed',
	'setup?step=ready',
	'ads',
	'ads/campaigns',
	'ads/campaigns?new=1',
	'ads/creatives',
	'ads/orders?new=1',
	'ads/invoices',
	'ads/advertisers?new=1',
	'ads/availability',
	'ads/reports',
	'ads/slots',
	'ads/prices',
	'ads/networks',
	'ads/rules',
	'search-health',
	'search-health/articles',
	'redirects',
	'redirects/missing',
	'media',
	'photocards',
	'photocards?new=1',
	'photocards/templates',
	'social',
	'comments',
	'reader-accounts',
	'newsletters',
	'newsletters/new',
	'newsletters/1',
	'newsletters/issues/1',
	'subscribers',
	'push',
	'polls',
	'polls/1',
	'polls/new',
	'tips',
	'tips/1',
	'push?new=1',
	'assistant',
	'changes',
	'articles?ai=1',
	'my-account/ai-apps',
	'settings/ai',
	'automations',
	'automations/new',
	'automations/new?example=withdrawn',
	'automations/runs',
	'api',
	'api?new=key',
	'api?new=webhook',
	'api/documentation',
	'api/webhooks/1',
	'imports',
	'imports?new=1',
	'imports/items',
	'imports/1',
	'imports/2',
	'imports/3',
	'imports/4',
	'sections',
	'topics',
	'desks',
	'authors',
	'people',
	'people?new=1',
	'people/1',
	'roles',
	'audit-log',
	'health',
	'notifications',
	'help',
	'my-account',
	'my-account/security',
	'my-account/notifications',
	'settings',
	'settings/addresses',
	'settings/appearance',
	'settings/brand',
	'settings/counting',
	'settings/email',
	'settings/email-log',
	'settings/images',
	'settings/message-texts',
	'settings/modules',
	'settings/notifications',
	'settings/comments',
	'settings/readers',
	'settings/photocards',
	'settings/feeds',
	'settings/publication',
	'settings/push',
	'settings/robots',
	'settings/sample-newspaper',
	'settings/search',
	'settings/security',
	'settings/social',
	'settings/workflow',
	'settings/data-retention',
	'this-does-not-exist',
];

for ( const path of SCREENS ) {
	test( `screen ${ path || 'home' }`, async ( { page }, { project } ) => {
		const problems = watchProblems( page );
		await page.goto( `${ NEWSROOM }/${ path }` );
		await expect( page.locator( 'main h1' ) ).toBeVisible();
		await waitUntilQuiet( page );
		await expect( page.getByText( 'Loading…' ) ).toHaveCount( 0 );
		await expect( page.getByText( 'This could not be shown' ) ).toHaveCount(
			0
		);
		await takePicture(
			page,
			`${ project.name }-${ path.replace( /\W+/g, '-' ) || 'home' }`
		);
		await checkAccess( page );
		expect( problems ).toEqual( [] );
	} );
}

test( 'the menu and the search', async ( { page, isMobile }, { project } ) => {
	await page.goto( NEWSROOM );
	if ( isMobile ) {
		await page.getByRole( 'button', { name: 'More' } ).click();
		await expect( page.getByRole( 'dialog' ) ).toBeVisible();
		await takePicture( page, `${ project.name }-menu` );
		await checkAccess( page );
		await page.getByRole( 'button', { name: 'Close' } ).click();
	}
	await page.getByRole( 'button', { name: /Search or jump/ } ).click();
	await page.getByRole( 'searchbox' ).fill( 'brand' );
	await expect(
		page.getByRole( 'menuitem', { name: 'Brand' } ).first()
	).toBeVisible();
	await takePicture( page, `${ project.name }-search` );
	await checkAccess( page );
	await page.keyboard.press( 'Enter' );
	await expect( page ).toHaveURL( /settings\/brand$/ );
} );
