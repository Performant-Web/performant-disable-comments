import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';

// The screen's main flow (SPEC §9, #30): choose "Only these post types", tick Pages, save, reload.
const PLUGIN = 'performant-disable-comments/performant-disable-comments';
const SCREEN = 'options-general.php?page=performant-disable-comments';

test.describe( 'Settings screen', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		wpCli( 'option delete perfdc_settings' );
	} );

	test.afterEach( () => {
		wpCli( 'option delete perfdc_settings' );
	} );

	test( 'saves a list of post types and keeps it after a reload', async ( { admin, page } ) => {
		await admin.visitAdminPage( SCREEN );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Disable Comments' } ) ).toBeVisible();
		await expect( page.getByText( /comments? (is|are) stored\. (It is|They are) kept, not deleted\./ ) ).toBeVisible();

		await page.getByLabel( 'Only these post types' ).check();
		await page.getByLabel( 'Pages', { exact: true } ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.getByText( 'Settings saved.' ) ).toBeVisible();

		await page.reload();
		await expect( page.getByLabel( 'Only these post types' ) ).toBeChecked();
		await expect( page.getByLabel( 'Pages', { exact: true } ) ).toBeChecked();
	} );
} );
