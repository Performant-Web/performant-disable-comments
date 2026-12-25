import { expect, test, type APIRequestContext } from '@wordpress/e2e-test-utils-playwright';
import { securityProbe, wpCli } from '../utils/debug-log';
import { setPluginStatus } from '../utils/main-flow';
import { submitLoginForm } from '../utils/login';

// Org pain suite, security (QUALITY §3, SPEC §13): every entry point of ours refuses anonymous users,
// subscribers and requests without a valid nonce, and nothing changes. An empty plugin has none. The
// PR that adds one (a REST route, an admin-ajax or admin-post action) lists it here and adds its
// refusals: anonymous, a subscriber with their own valid nonce, and the administrator with a missing
// or wrong one. tests/e2e/fixtures/security-probe.php lists our hooks and routes, gives a user's
// own nonce for an action (`nonce_for`), and says whether the site is a multisite (`multisite`).
const REST: string[] = [ '/performant-disable-comments/v1', '/performant-disable-comments/v1/settings' ];
const NETWORK_ROUTE = '/performant-disable-comments/v1/network';
const AJAX: string[] = [];
const ADMIN_POST: string[] = [];

// The network route exists on multisite only (src/Rest.php), so its refusals run there only.
const NETWORK_SKIP = 'network routes exist on multisite only';
const NETWORK_OPTION = 'perfdc_network';
const NETWORK_BODY = { left_on: [ 'post' ] };

type Probe = { ajax: string[]; admin_post: string[]; rest: string[]; nonce: string; multisite: boolean };

async function probe( request: APIRequestContext, nonceFor = '' ): Promise< Probe > {
	const query = nonceFor ? `&nonce_for=${ encodeURIComponent( nonceFor ) }` : '';
	const response = await request.get( `/wp-admin/admin-ajax.php?action=e2e_security_probe${ query }` );
	expect( response.status(), 'the security probe answers' ).toBe( 200 );
	return ( await response.json() ) as Probe;
}

function networkOption(): string {
	return wpCli( `site option get ${ NETWORK_OPTION } --format=json` ).trim();
}

function networkUrl(): string {
	return `/index.php?rest_route=${ NETWORK_ROUTE }`;
}

test.describe( 'Org pain suite: our entry points', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		securityProbe( 'on' );
	} );

	test.afterAll( () => securityProbe( 'off' ) );

	test( 'are the ones this spec checks', async ( { page } ) => {
		const found = await probe( page.request );
		const rest = found.multisite ? [ ...REST, NETWORK_ROUTE ] : REST;
		expect( found.rest, 'REST routes of ours (add them to this spec)' ).toEqual( rest );
		expect( found.ajax, 'admin-ajax actions of ours (add them to this spec)' ).toEqual( AJAX );
		expect( found.admin_post, 'admin-post actions of ours (add them to this spec)' ).toEqual( ADMIN_POST );
	} );

	test.describe( 'network route refusals (multisite)', () => {
		test( 'refuse an anonymous request, and change nothing', async ( { page, browser } ) => {
			test.skip( ! ( await probe( page.request ) ).multisite, NETWORK_SKIP );
			const before = networkOption();
			const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
			const response = await context.request.post( networkUrl(), { data: NETWORK_BODY } );
			await context.close();
			expect( [ 401, 403 ], 'an anonymous request is refused' ).toContain( response.status() );
			expect( networkOption(), 'the network setting is unchanged' ).toBe( before );
		} );

		test( 'refuse a subscriber with their own valid nonce, and change nothing', async ( { page, browser } ) => {
			test.skip( ! ( await probe( page.request ) ).multisite, NETWORK_SKIP );
			const before = networkOption();
			const login = `perfdc-sub-${ Date.now() }`;
			const password = `pw-${ Date.now() }-${ Math.random().toString( 36 ).slice( 2 ) }`;
			wpCli( `user create ${ login } ${ login }@example.test --role=subscriber --user_pass=${ password }` );
			try {
				const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
				const subscriber = await context.newPage();
				await submitLoginForm( subscriber, login, password );
				const nonce = ( await probe( context.request, 'wp_rest' ) ).nonce;
				expect( nonce, 'the subscriber gets their own nonce' ).not.toBe( '' );
				const response = await context.request.post( networkUrl(), {
					headers: { 'X-WP-Nonce': nonce },
					data: NETWORK_BODY,
				} );
				await context.close();
				expect( [ 401, 403 ], 'a subscriber with a valid nonce is refused' ).toContain( response.status() );
				expect( networkOption(), 'the network setting is unchanged' ).toBe( before );
			} finally {
				wpCli( `user delete ${ login } --yes` );
			}
		} );

		test( 'refuse the administrator with a missing nonce, and change nothing', async ( { page } ) => {
			test.skip( ! ( await probe( page.request ) ).multisite, NETWORK_SKIP );
			const before = networkOption();
			const response = await page.request.post( networkUrl(), { data: NETWORK_BODY } );
			expect( [ 401, 403 ], 'an administrator without a nonce is refused' ).toContain( response.status() );
			expect( networkOption(), 'the network setting is unchanged' ).toBe( before );
		} );

		test( 'refuse the administrator with a wrong nonce, and change nothing', async ( { page } ) => {
			test.skip( ! ( await probe( page.request ) ).multisite, NETWORK_SKIP );
			const before = networkOption();
			const response = await page.request.post( networkUrl(), {
				headers: { 'X-WP-Nonce': 'not-a-valid-nonce' },
				data: NETWORK_BODY,
			} );
			expect( [ 401, 403 ], 'an administrator with a wrong nonce is refused' ).toContain( response.status() );
			expect( networkOption(), 'the network setting is unchanged' ).toBe( before );
		} );
	} );
} );
