import { request as playwrightRequest, type APIRequestContext } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { setPluginStatus } from './utils/main-flow';
import { wpCli } from './utils/debug-log';

// SPEC §8 flow 4 and §12 (P3) on the real request path: a published post with two approved comments, then
// the plugin active with its defaults, and every surface checked signed out. The PHPUnit half is
// tests/phpunit/Surfaces/; this one goes through core's template loader, real headers and xmlrpc.php over HTTP.
const COMMENTS = [ 'Surfaces spec first comment', 'Surfaces spec second comment' ];

// SPEC §9's removed methods.
const XMLRPC_METHODS = [
	'wp.newComment',
	'wp.getComments',
	'wp.getComment',
	'wp.editComment',
	'wp.deleteComment',
	'wp.getCommentStatusList',
	'wp.getCommentCount',
	'pingback.ping',
	'pingback.extensions.getPingbacks',
];

function xmlrpcCall( method: string, params: string[] = [] ): string {
	const values = params.map( ( param ) => `<param><value><string>${ param }</string></value></param>` ).join( '' );
	return `<?xml version="1.0"?><methodCall><methodName>${ method }</methodName><params>${ values }</params></methodCall>`;
}

test.describe( 'Surfaces (flow 4)', () => {
	let postId: number;
	let postUrl: string;
	let postSlug: string;
	let wasActive: boolean;
	let visitor: APIRequestContext;

	/** The post's own comment feed, /<post path>/feed/. */
	const postFeedUrl = () => `${ postUrl.replace( /\/$/, '' ) }/feed/`;

	test.beforeAll( async ( { requestUtils, baseURL } ) => {
		const plugins = await requestUtils.rest< { plugin: string; status: string }[] >( { path: '/wp/v2/plugins' } );
		wasActive = plugins.some( ( p ) => p.plugin.startsWith( 'performant-disable-comments/' ) && p.status === 'active' );
		// The site under test has pretty permalinks; the post's feed below is its /<path>/feed/ address.
		expect( wpCli( 'option get permalink_structure' ).trim(), 'pretty permalinks' ).not.toBe( '' );

		await setPluginStatus( requestUtils, 'inactive' );
		const post = await requestUtils.rest< { id: number; link: string; slug: string } >( {
			method: 'POST',
			path: '/wp/v2/posts',
			data: {
				title: `Surfaces spec ${ Date.now() }`,
				content: 'Surfaces spec post body.',
				status: 'publish',
				comment_status: 'open',
				ping_status: 'open',
			},
		} );
		postId = post.id;
		postUrl = post.link;
		postSlug = post.slug;
		for ( const content of COMMENTS ) {
			await requestUtils.rest( { method: 'POST', path: '/wp/v2/comments', data: { post: postId, content, status: 'approved' } } );
		}
		await setPluginStatus( requestUtils, 'active' );

		visitor = await playwrightRequest.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await visitor?.dispose();
		await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } ).catch( () => {} );
		await setPluginStatus( requestUtils, wasActive ? 'active' : 'inactive' );
	} );

	test( 'the post page shows no comments, form, reply script, comment feed link or X-Pingback', async () => {
		const response = await visitor.get( postUrl );
		expect( response.status() ).toBe( 200 );
		const html = await response.text();
		expect( html ).toContain( 'Surfaces spec post body.' );

		// 1. No comment text, form, reply script or comment feed link (the block theme's Comments blocks).
		for ( const content of COMMENTS ) {
			expect( html, `comment "${ content }"` ).not.toContain( content );
		}
		expect( html ).not.toMatch( /id=["']commentform["']/ );
		expect( html ).not.toMatch( /<script[^>]+id=["']comment-reply-js["']/ );
		expect( html ).not.toMatch( /<script[^>]+comment-reply(\.min)?\.js/ );
		// Core titles both comment feed links "… Comments Feed" and points them at …/comments/feed/ or <post>/feed/.
		const alternates = html.match( /<link[^>]+rel=["']alternate["'][^>]*>/g ) ?? [];
		const commentFeedLinks = alternates.filter(
			( link ) => /Comments Feed/.test( link ) || link.includes( '/comments/feed' ) || link.includes( postFeedUrl() )
		);
		expect( commentFeedLinks ).toEqual( [] );

		// 2. No X-Pingback header.
		expect( response.headers()[ 'x-pingback' ] ).toBeUndefined();
	} );

	test( 'comment feeds answer 404', async () => {
		// 3. The site comment feed, the post's comment feed at its permalink and at /<slug>/feed/ (flow 4's
		// address; with date-based permalinks core reads it as a page and finds no post, #35), and the
		// plain-query comment feed.
		const urls = [ '/comments/feed/', postFeedUrl(), `/${ postSlug }/feed/`, '/?feed=comments-rss2' ];
		for ( const url of urls ) {
			const response = await visitor.get( url, { maxRedirects: 0 } );
			expect( response.status(), url ).toBe( 404 );
			const body = await response.text();
			for ( const content of COMMENTS ) {
				expect( body, `${ url } has "${ content }"` ).not.toContain( content );
			}
		}
	} );

	test( 'the REST comments route answers 404', async () => {
		// 4.
		const response = await visitor.get( '/?rest_route=/wp/v2/comments' );
		expect( response.status() ).toBe( 404 );
		const pretty = await visitor.get( '/wp-json/wp/v2/comments' );
		expect( pretty.status() ).toBe( 404 );
	} );

	test( 'a comment form POST answers core\'s closed-comments error', async () => {
		// 5. That no row is created is PHPUnit CloserTest's job.
		const response = await visitor.post( '/wp-comments-post.php', {
			form: {
				comment_post_ID: String( postId ),
				comment: 'Surfaces spec posted comment',
				author: 'Visitor',
				email: 'visitor@example.org',
				url: '',
				comment_parent: '0',
			},
			maxRedirects: 0,
		} );
		expect( response.status() ).toBe( 403 );
		// Core's comment_closed message: "Sorry, comments are closed for this item." on WordPress 7.2.
		expect( await response.text() ).toMatch( /comments are closed/i );
	} );

	test( 'XML-RPC lists none of the comment methods and pingback.ping faults', async () => {
		// 6.
		const list = await visitor.post( '/xmlrpc.php', { data: xmlrpcCall( 'system.listMethods' ), headers: { 'Content-Type': 'text/xml' } } );
		expect( list.status() ).toBe( 200 );
		const methods = await list.text();
		expect( methods ).toContain( '<string>system.listMethods</string>' );
		for ( const method of XMLRPC_METHODS ) {
			expect( methods, method ).not.toContain( `<string>${ method }</string>` );
		}

		const ping = await visitor.post( '/xmlrpc.php', {
			data: xmlrpcCall( 'pingback.ping', [ 'https://example.org/source/', postUrl ] ),
			headers: { 'Content-Type': 'text/xml' },
		} );
		expect( await ping.text() ).toContain( '<fault>' );
	} );
} );
