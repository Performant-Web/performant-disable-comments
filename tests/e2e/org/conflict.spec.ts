import { request as playwrightRequest } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { setPluginStatus } from '../utils/main-flow';
import { clearDebugLog, readDebugLog, wpCli } from '../utils/debug-log';

// Org pain suite, conflict (QUALITY §6 and §9, SPEC §11): one comment plugin active alongside ours. Akismet
// ships with every WordPress download, hooks the comment form and the comment screens, and activates without
// an account (#109). With comments off for posts, our switch still holds, and we don't stop Akismet (SPEC §6.7).
// The spec leaves Akismet as it found it: installed or not, active or not.
const AKISMET = 'akismet';
const AKISMET_SCREEN = '/wp-admin/options-general.php?page=akismet-key-config';
const OUR_FILES = 'plugins/performant-disable-comments/';
const AKISMET_FILES = 'plugins/akismet/';

/** Lines of debug.log that come from our files or Akismet's: notices, warnings, deprecations, and any fatal. */
function logLinesFromEither( log: string ): string[] {
	return log
		.split( '\n' )
		.filter( ( line ) => line.includes( OUR_FILES ) || line.includes( AKISMET_FILES ) || /PHP Fatal error/.test( line ) );
}

function akismetInstalled(): boolean {
	return wpCli( `plugin is-installed ${ AKISMET } && echo installed` ).includes( 'installed' );
}

function akismetActive(): boolean {
	return wpCli( `plugin is-active ${ AKISMET } && echo active` ).includes( 'active' );
}

test.describe( 'Org pain suite: conflict with Akismet', () => {
	let wasInstalled: boolean;
	let wasActive: boolean;
	let postId: number;
	let postUrl: string;

	test.beforeAll( async ( { requestUtils } ) => {
		wasInstalled = akismetInstalled();
		wasActive = wasInstalled && akismetActive();
		wpCli( wasInstalled ? `plugin activate ${ AKISMET }` : `plugin install ${ AKISMET } --activate` );
		expect( akismetActive(), 'Akismet is active' ).toBe( true );

		// The defaults switch comments off everywhere, posts included (SPEC §8.1).
		wpCli( 'option delete perfdc_settings' );
		await setPluginStatus( requestUtils, 'active' );

		const post = await requestUtils.rest< { id: number; link: string } >( {
			method: 'POST',
			path: '/wp/v2/posts',
			data: { title: `Conflict spec ${ Date.now() }`, content: 'Conflict spec post body.', status: 'publish', comment_status: 'open' },
		} );
		postId = post.id;
		postUrl = post.link;
		clearDebugLog();
	} );

	test.afterAll( async ( { requestUtils } ) => {
		if ( postId ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } ).catch( () => {} );
		}
		if ( ! wasActive ) {
			wpCli( `plugin deactivate ${ AKISMET }` );
		}
		if ( ! wasInstalled ) {
			wpCli( `plugin delete ${ AKISMET }` );
		}
		expect( akismetInstalled(), 'Akismet installed as before the spec' ).toBe( wasInstalled );
	} );

	test( 'a post shows no comment form and its comments are closed', async ( { baseURL } ) => {
		const visitor = await playwrightRequest.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		const response = await visitor.get( postUrl );
		expect( response.status() ).toBe( 200 );
		const html = await response.text();
		await visitor.dispose();

		expect( html ).toContain( 'Conflict spec post body.' );
		expect( html, 'no comment form' ).not.toMatch( /id=["']commentform["']/ );
		// Akismet adds its hidden fields to the comment form; with no form, there are none.
		expect( html, 'no Akismet comment-form fields' ).not.toMatch( /name=["']ak_js["']|akismet_comment_nonce/ );
		expect( wpCli( `eval 'echo comments_open( ${ postId } ) ? "open" : "closed";'` ).trim() ).toBe( 'closed' );
	} );

	test( 'the Comments menu is absent and edit-comments.php redirects to the dashboard', async ( { page } ) => {
		await page.goto( '/wp-admin/index.php' );
		await expect( page.locator( '#adminmenu' ) ).toBeVisible();
		await expect( page.locator( '#menu-comments' ) ).toHaveCount( 0 );
		await expect( page.locator( '#adminmenu a[href="edit-comments.php"]' ) ).toHaveCount( 0 );

		await page.goto( '/wp-admin/edit-comments.php' );
		expect( new URL( page.url() ).pathname ).toBe( '/wp-admin/' );
	} );

	test( "Akismet's own settings screen still loads", async ( { page } ) => {
		const response = await page.goto( AKISMET_SCREEN );
		expect( response?.status() ).toBe( 200 );
		expect( new URL( page.url() ).searchParams.get( 'page' ) ).toBe( 'akismet-key-config' );
		await expect( page.locator( '.akismet-masthead, .akismet-setup-instructions, #akismet-plugin-container' ).first() ).toBeVisible();
	} );

	test( 'debug.log has no notice, warning or fatal from either plugin', () => {
		expect( logLinesFromEither( readDebugLog() ) ).toEqual( [] );
	} );
} );
