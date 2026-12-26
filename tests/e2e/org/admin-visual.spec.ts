import { test, expect, type Page } from '@wordpress/e2e-test-utils-playwright';
import { testsCli } from '../utils/debug-log';

// Org pain suite, visual (QUALITY §3, STANDARDS §7.5): Settings → Disable Comments with the default
// settings, left-to-right and right-to-left. Baselines are made in the dev image by the
// `update-baselines` label (visual-baselines.yml), never by hand; the PR shows each image before and after.
//
// Right-to-left without a language pack: tests/e2e/fixtures/rtl.php, copied into mu-plugins, turns
// the locale rtl while the option perfdc_e2e_rtl is 1. The stored-comment count depends on what other
// specs left on the tests site, so its text is fixed before the shot; the diagnostics change with every
// version, so they are masked.
const PLUGIN = 'performant-disable-comments/performant-disable-comments';
const SCREEN = 'options-general.php?page=performant-disable-comments';
const MU_PLUGIN = 'wp-content/mu-plugins/perfdc-e2e-rtl.php';
const SHOT = { maxDiffPixelRatio: 0.01, threshold: 0.05, animations: 'disabled' } as const;

function option( name: string ): string {
	return testsCli( `wp option get ${ name } 2>/dev/null || true` ).trim();
}

function rtl( on: boolean ): void {
	testsCli(
		on
			? 'wp option update perfdc_e2e_rtl 1 --autoload=no >/dev/null'
			: 'wp option delete perfdc_e2e_rtl >/dev/null 2>&1 || true'
	);
}

async function shootSettings( page: Page, name: string ): Promise< void > {
	const wrap = page.locator( '#wpbody-content > .wrap' );
	await expect( page.getByRole( 'button', { name: 'Save Changes' } ) ).toBeVisible();
	await expect( page.getByLabel( 'All post types' ) ).toBeChecked();
	await expect( page.getByRole( 'button', { name: 'Copy diagnostics' } ) ).toBeVisible();
	// Only our screen: other plugins' notices are not ours to shoot.
	await page.addStyleTag( { content: '#wpbody-content > .wrap > .notice { display: none !important; }' } );
	await page.evaluate( () => {
		const count = Array.from( document.querySelectorAll( '.form-table td p' ) ).find( ( p ) => /kept, not deleted/.test( p.textContent ?? '' ) );
		if ( count ) {
			count.textContent = '3 comments are stored. They are kept, not deleted.';
		}
	} );
	// The admin bar's empty middle: a corner would open its account menu in one direction or the other.
	await page.mouse.move( ( page.viewportSize()?.width ?? 1280 ) / 2, 4 );
	await page.evaluate( () => ( document.activeElement as HTMLElement | null )?.blur() );
	await page.evaluate( () => document.fonts.ready );
	await expect( wrap ).toHaveScreenshot( name, { ...SHOT, mask: [ page.locator( '#perfdc-diagnostics' ) ] } );
}

test.describe( 'Org pain suite: admin screens, visual', () => {
	test.beforeAll( () => {
		testsCli(
			`mkdir -p wp-content/mu-plugins && cp wp-content/plugins/performant-disable-comments/tests/e2e/fixtures/rtl.php ${ MU_PLUGIN }`
		);
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		testsCli( 'wp option delete perfdc_settings >/dev/null 2>&1 || true' );
	} );

	test.afterEach( () => {
		rtl( false );
	} );

	test.afterAll( () => {
		rtl( false );
		testsCli( `rm -f ${ MU_PLUGIN }` );

		// Nothing of the spec stays behind.
		expect( option( 'perfdc_e2e_rtl' ) ).toBe( '' );
		expect( testsCli( `test -e ${ MU_PLUGIN } && echo yes || echo no` ).trim() ).toBe( 'no' );
	} );

	test( 'the settings screen, left-to-right', async ( { admin, page } ) => {
		await admin.visitAdminPage( SCREEN );
		await expect( page.locator( 'html' ) ).not.toHaveAttribute( 'dir', 'rtl' );
		await shootSettings( page, 'settings-ltr.png' );
	} );

	test( 'the settings screen, right-to-left', async ( { admin, page } ) => {
		rtl( true );
		await admin.visitAdminPage( SCREEN );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'dir', 'rtl' );
		await shootSettings( page, 'settings-rtl.png' );
	} );
} );
