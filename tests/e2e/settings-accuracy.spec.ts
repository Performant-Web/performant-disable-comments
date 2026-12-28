import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { testsCli, wpCli } from './utils/debug-log';

// Source of truth: WP-CLI's own counts of approved plus pending (hold) comments, which is what SPEC §9 calls
// "stored" (no spam, no trash). The spec never calls our PHP to get the expected number.
// Covers QUALITY §9 accuracy for the settings screen's stored-comment count (#105, cron-manager#450 pattern).
const PLUGIN = 'performant-disable-comments/performant-disable-comments';
const SCREEN = 'options-general.php?page=performant-disable-comments';

function sourceOfTruthCount(): number {
	const approved = Number( testsCli( 'wp comment list --status=approve --format=count' ).trim() );
	const pending = Number( testsCli( 'wp comment list --status=hold --format=count' ).trim() );
	return approved + pending;
}

function createPost( title: string ): string {
	return testsCli( `wp post create --post_title='${ title }' --post_status=publish --comment_status=open --porcelain` ).trim();
}

function createComment( postId: string, content: string, approved: '1' | '0' ): string {
	return testsCli(
		`wp comment create --comment_post_ID=${ postId } --comment_author='Settings accuracy' --comment_content='${ content }' --comment_approved=${ approved } --porcelain`
	).trim();
}

test.describe( 'Settings screen counts match their source of truth', () => {
	let postIds: string[] = [];
	let commentIds: string[] = [];
	let countBefore: number;

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		wpCli( 'option delete perfdc_settings' );
		countBefore = sourceOfTruthCount();

		// Known state on two posts: 2 approved, 1 pending, 1 spam, 1 trashed. Only the first three count.
		const first = createPost( 'Settings accuracy first' );
		const second = createPost( 'Settings accuracy second' );
		postIds = [ first, second ];
		const approvedA = createComment( first, 'Accuracy approved one', '1' );
		const approvedB = createComment( second, 'Accuracy approved two', '1' );
		const pending = createComment( first, 'Accuracy pending', '0' );
		const spam = createComment( second, 'Accuracy spam', '0' );
		testsCli( `wp comment spam ${ spam }` );
		const trashed = createComment( first, 'Accuracy trashed', '1' );
		testsCli( `wp comment trash ${ trashed }` );
		commentIds = [ approvedA, approvedB, pending, spam, trashed ];
	} );

	test.afterEach( async () => {
		for ( const id of commentIds ) {
			wpCli( `comment delete ${ id } --force` );
		}
		for ( const id of postIds ) {
			wpCli( `post delete ${ id } --force` );
		}
		wpCli( 'option delete perfdc_settings' );
		expect( sourceOfTruthCount(), 'the spec leaves the stored-comment count as it found it' ).toBe( countBefore );
	} );

	test( 'the stored-comment count on the screen equals approved plus pending in WP-CLI', async ( { admin, page } ) => {
		const expected = sourceOfTruthCount();
		expect( expected, 'the known state is in the count' ).toBeGreaterThanOrEqual( countBefore + 3 );

		await admin.visitAdminPage( SCREEN );
		const sentence = await page.getByText( /\d[\d,]* comments? (is|are) stored\./ ).innerText();
		const shown = Number( sentence.match( /(\d[\d,]*) comments? (?:is|are) stored/ )?.[ 1 ].replace( /,/g, '' ) );

		expect( shown ).toBe( expected );
	} );
} );
