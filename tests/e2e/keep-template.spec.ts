import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { setPluginStatus } from './utils/main-flow';
import { testsCli, wpCli } from './utils/debug-log';

// SPEC §8 flow 10 (F12) on the real request path: a classic theme calls comments_template() on a post with
// stored comments, and PERFDC_KEEP_COMMENTS_TEMPLATE is true (a must-use plugin). The unset and non-true
// cases are PHPUnit's (tests/phpunit/KeepTemplateTest.php), and so are the block themes.
const COMMENTS = [ 'Keep template spec first comment', 'Keep template spec second comment' ];
const THEME = 'perfdc-classic';
const PLUGIN_DIR = 'wp-content/plugins/performant-disable-comments';
const MU_PLUGIN = 'wp-content/mu-plugins/keep-template-constant.php';

test.describe( 'Keep the comments template (flow 10, F12)', () => {
	let postId: number;
	let postUrl: string;
	let wasActive: boolean;
	let previousTheme: string;

	test.beforeAll( async ( { requestUtils } ) => {
		const plugins = await requestUtils.rest< { plugin: string; status: string }[] >( { path: '/wp/v2/plugins' } );
		wasActive = plugins.some( ( p ) => p.plugin.startsWith( 'performant-disable-comments/' ) && p.status === 'active' );
		previousTheme = wpCli( 'option get stylesheet' ).trim();
		expect( previousTheme, 'the site has an active theme to restore' ).not.toBe( '' );

		// Comments are stored while the plugin is off, as surfaces.spec.ts does; the REST route is ours to remove.
		await setPluginStatus( requestUtils, 'inactive' );
		const post = await requestUtils.rest< { id: number; link: string } >( {
			method: 'POST',
			path: '/wp/v2/posts',
			data: {
				title: `Keep template spec ${ Date.now() }`,
				content: 'Keep template spec post body.',
				status: 'publish',
				comment_status: 'open',
				ping_status: 'open',
			},
		} );
		postId = post.id;
		postUrl = post.link;
		for ( const content of COMMENTS ) {
			await requestUtils.rest( { method: 'POST', path: '/wp/v2/comments', data: { post: postId, content, status: 'approved' } } );
		}

		testsCli( `rm -rf wp-content/themes/${ THEME } && cp -R ${ PLUGIN_DIR }/tests/fixtures/${ THEME } wp-content/themes/${ THEME }` );
		testsCli( `mkdir -p wp-content/mu-plugins && cp ${ PLUGIN_DIR }/tests/fixtures/keep-template-constant.php ${ MU_PLUGIN }` );
		testsCli( `wp theme activate ${ THEME }` );
		await setPluginStatus( requestUtils, 'active' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		try {
			if ( previousTheme ) {
				testsCli( `wp theme activate ${ previousTheme }` );
			}
		} finally {
			testsCli( `rm -rf wp-content/themes/${ THEME } && rm -f ${ MU_PLUGIN }` );
			// Activating the theme stores its theme_mods option; the org lifecycle spec counts anything named perfdc* as a leftover.
			wpCli( `option delete theme_mods_${ THEME }` );
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } ).catch( () => {} );
			await setPluginStatus( requestUtils, wasActive ? 'active' : 'inactive' );
		}
	} );

	test( 'a signed-out visit shows the theme comments template, empty and closed, with no form', async ( { browser } ) => {
		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		try {
			const page = await context.newPage();
			const response = await page.goto( postUrl );
			expect( response?.status() ).toBe( 200 );

			// The fixture prints nothing when comments are closed, so the wrapper has no box and Playwright
			// never calls it visible; attached plus its data attributes is the proof the template loaded.
			const wrapper = page.locator( '#perfdc-theme-comments' );
			await expect( wrapper ).toBeAttached();
			await expect( wrapper ).toHaveAttribute( 'data-have-comments', '0' );
			await expect( wrapper ).toHaveAttribute( 'data-open', '0' );
			await expect( page.locator( '#commentform' ) ).toHaveCount( 0 );

			const html = await page.content();
			for ( const content of COMMENTS ) {
				expect( html, `comment "${ content }"` ).not.toContain( content );
			}
		} finally {
			await context.close();
		}
	} );
} );
