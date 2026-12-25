import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from '../utils/debug-log';

// Org pain suite, accessibility (QUALITY §3): axe-core on each of our screens, failing on any violation of
// impact serious or critical. Moderate and minor ones are attached to the test's report, not failed on.
// axe-core is injected from node_modules (the dev image's copy), not through @axe-core/playwright.
// Only our part of the page is checked: #wpbody-content, without WordPress core's chrome around it.
const PLUGIN = 'performant-disable-comments/performant-disable-comments';
const SCREEN = 'options-general.php?page=performant-disable-comments';
const AXE = require.resolve( 'axe-core/axe.min.js' );
const TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const FAIL_ON = [ 'serious', 'critical' ];
const WRAPPER = [ '#wpbody-content' ];

type Violation = { id: string; impact: string | null; help: string; nodes: string[] };

async function axeViolations( page: Page, include: string[] ): Promise< Violation[] > {
	await page.addScriptTag( { path: AXE } );
	return page.evaluate( async ( { tags, selectors } ) => {
		// @ts-expect-error axe is the global the injected script defines.
		const results = await window.axe.run( { include: selectors.map( ( s: string ) => [ s ] ) }, { runOnly: { type: 'tag', values: tags } } );
		return results.violations.map( ( v: { id: string; impact: string | null; help: string; nodes: { target: string[] }[] } ) => ( {
			id: v.id,
			impact: v.impact,
			help: v.help,
			nodes: v.nodes.map( ( node ) => node.target.join( ' ' ) ),
		} ) );
	}, { tags: TAGS, selectors: include } );
}

async function expectAccessible( page: Page, name: string, include: string[] = WRAPPER ): Promise< void > {
	const violations = await axeViolations( page, include );
	await test.info().attach( `axe-${ name }`, { body: JSON.stringify( violations, null, '\t' ), contentType: 'application/json' } );
	const blocking = violations.filter( ( v ) => FAIL_ON.includes( v.impact ?? '' ) );
	expect( blocking, `serious or critical axe violations on ${ name }` ).toEqual( [] );
}

test.describe( 'Org pain suite: accessibility', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		wpCli( 'option delete perfdc_settings' );
	} );

	test.afterEach( () => {
		wpCli( 'option delete perfdc_settings' );
	} );

	test( 'the settings screen, with defaults', async ( { admin, page } ) => {
		await admin.visitAdminPage( SCREEN );
		await expect( page.getByRole( 'button', { name: 'Save Changes' } ) ).toBeVisible();
		await expectAccessible( page, 'settings' );
	} );

	test( 'the settings screen, after a save', async ( { admin, page } ) => {
		await admin.visitAdminPage( SCREEN );
		await page.getByLabel( 'Only these post types' ).check();
		await page.getByLabel( 'Pages', { exact: true } ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.getByText( 'Settings saved.' ) ).toBeVisible();
		await expectAccessible( page, 'settings-saved' );
	} );
} );
