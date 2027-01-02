<?php
/**
 * Closer: comments closed and hidden at read time.
 *
 * @package Performant\DisableComments
 */

// Tests call core filters directly and use compact one-line argument arrays.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\Closer;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\CoreNotes;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers Closer (SPEC §7 F2, F3, §6.3, flows 1, 2, 4).
 */
class CloserTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		Closer::register();
	}

	public function test_open_post_reads_as_closed_for_comments_and_pings() {
		$fx = CommentsFixture::post_with_comments();

		$this->assertFalse( comments_open( $fx['post_id'] ) );
		$this->assertFalse( pings_open( $fx['post_id'] ) );
		$this->assertSame( 'open', get_post( $fx['post_id'] )->comment_status );
	}

	public function test_front_end_hides_stored_comments_and_writes_nothing() {
		$fx     = CommentsFixture::post_with_comments();
		$before = Checksum::take();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringNotContainsString( 'Lab comment comment.', $res['html'] );
		$this->assertSame( $before, Checksum::take() );
	}

	/**
	 * Own test so the form assertion can fail on its own, not behind the comment-text assertion.
	 */
	public function test_front_end_hides_comment_form() {
		$fx = CommentsFixture::post_with_comments();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringNotContainsString( 'id="commentform"', $res['html'] );
	}

	/**
	 * Control: the same request without Closer shows the comment and the form, so the negative test above can fail.
	 */
	public function test_front_end_shows_comments_and_form_without_closer() {
		$fx = CommentsFixture::post_with_comments();
		Closer::unregister();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringContainsString( 'Lab comment comment.', $res['html'] );
		$this->assertStringContainsString( 'id="commentform"', $res['html'] );
	}

	public function test_signed_out_submission_is_refused() {
		$fx    = CommentsFixture::post_with_comments();
		$count = (int) wp_count_comments( $fx['post_id'] )->total_comments;
		wp_set_current_user( 0 );

		$result = wp_handle_comment_submission(
			array(
				'comment_post_ID' => $fx['post_id'],
				'author'          => 'A',
				'email'           => 'a@example.org',
				'comment'         => 'Hello',
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'comment_closed', $result->get_error_code() );
		$this->assertSame( $count, (int) get_comments( array( 'post_id' => $fx['post_id'], 'count' => true, 'status' => 'all', 'type' => 'all' ) ) );
	}

	public function test_template_prints_nothing_and_count_is_zero() {
		$fx = CommentsFixture::post_with_comments();
		$this->go_to( get_permalink( $fx['post_id'] ) );

		$GLOBALS['wp_stylesheet_path'] = get_stylesheet_directory(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		ob_start();
		comments_template();
		$out = ob_get_clean();

		$this->assertSame( '', trim( $out ) );
		$this->assertSame( 0, (int) get_comments_number( $fx['post_id'] ) );
	}

	/**
	 * Each comments block renders nothing.
	 *
	 * @dataProvider block_provider
	 * @param string $block Block name.
	 */
	public function test_comments_blocks_render_nothing( string $block ) {
		$fx = CommentsFixture::post_with_comments();

		$this->assertSame( '', $this->render_for_post( $block, $fx['post_id'] ) );
	}

	/**
	 * Control: without Closer each block renders something, so the empty output above is Closer's doing.
	 * core/comments and core/comments-pagination render '' in this lab even without Closer, so they have no control.
	 *
	 * @dataProvider block_control_provider
	 * @param string $block Block name.
	 */
	public function test_comments_blocks_render_without_closer( string $block ) {
		$fx = CommentsFixture::post_with_comments();
		Closer::unregister();

		$this->assertNotSame( '', $this->render_for_post( $block, $fx['post_id'] ) );
	}

	/**
	 * Render a block through render_block(), as the front end does. Non-parent blocks sit inside core/comments,
	 * so their own render goes through the inner-block path that pre_render_block also sees.
	 *
	 * @param string $block   Block name.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	private function render_for_post( string $block, int $post_id ): string {
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		$GLOBALS['wp_stylesheet_path'] = get_stylesheet_directory(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		$child = array( 'blockName' => $block, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
		if ( 'core/comments' === $block ) {
			return (string) render_block( $child );
		}
		$parent = array( 'blockName' => 'core/comments', 'attrs' => array(), 'innerBlocks' => array( $child ), 'innerHTML' => '', 'innerContent' => array( null ) );
		return (string) render_block( $parent );
	}

	public function block_control_provider(): array {
		// Only blocks this core registers: WordPress 6.8 has no core/post-comments-count or core/post-comments-link, so
		// there is nothing to render for a control (they render '' with or without Closer).
		$names = array_values( array_filter( array( 'core/comments-title', 'core/comment-template', 'core/post-comments-form', 'core/post-comments-count', 'core/post-comments-link', 'core/post-comments' ), static fn( $n ) => \WP_Block_Type_Registry::get_instance()->is_registered( $n ) ) );
		return array_combine( $names, array_map( static fn( $n ) => array( $n ), $names ) );
	}

	public function block_provider(): array {
		$names = array( 'core/comments', 'core/post-comments-form', 'core/comments-title', 'core/comment-template', 'core/comments-pagination', 'core/post-comments-count', 'core/post-comments-link', 'core/post-comments' );
		return array_combine( $names, array_map( static fn( $n ) => array( $n ), $names ) );
	}

	/**
	 * SPEC F1: a note is never closed or hidden. An editor's REST note on a closed post is still created and listed.
	 */
	public function test_editor_note_on_closed_post_is_created_and_listed() {
		Settings::save( array( 'scope' => 'all', 'left_on' => array() ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$GLOBALS['wp_rest_server'] = null;  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		$request = new WP_REST_Request( 'POST', '/wp/v2/comments' );
		$request->set_body_params( array( 'post' => $post_id, 'type' => 'note', 'content' => 'A note' ) );
		$res = rest_do_request( $request );
		if ( ! CoreNotes::created_or_left_to_core( $res ) ) {
			$GLOBALS['wp_rest_server'] = null;  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			return;
		}
		$id = $res->get_data()['id'];

		$this->assertFalse( comments_open( $post_id ) );
		$ids = wp_list_pluck( get_comments( array( 'post_id' => $post_id, 'type' => 'note' ) ), 'comment_ID' );
		$this->assertContains( (string) $id, array_map( 'strval', $ids ) );

		$GLOBALS['wp_rest_server'] = null;  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	}

	/**
	 * SPEC §12 edge case: custom comment types (pingback, review) are hidden like plain comments, and nothing is written.
	 */
	public function test_custom_comment_types_are_hidden_and_writes_nothing() {
		$fx     = CommentsFixture::post_with_comments();
		$before = Checksum::take();
		$stored = get_comments( array( 'post_id' => $fx['post_id'] ) );
		$this->assertNotEmpty( $stored, 'The fixture must hand comments_array a non-empty input.' );

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringNotContainsString( 'Lab pingback comment.', $res['html'] );
		$this->assertStringNotContainsString( 'Lab review comment.', $res['html'] );
		$this->assertSame( 0, (int) get_comments_number( $fx['post_id'] ) );
		$this->assertSame( array(), apply_filters( 'comments_array', $stored, $fx['post_id'] ) );
		// Closer filters the front end only, so the stored rows must still be there.
		$this->assertCount( 1, get_comments( array( 'post_id' => $fx['post_id'], 'type' => 'pingback', 'status' => 'approve' ) ) );
		$this->assertCount( 1, get_comments( array( 'post_id' => $fx['post_id'], 'type' => 'review', 'status' => 'approve' ) ) );
		$this->assertSame( $before, Checksum::take() );
	}

	/**
	 * Control: without Closer the custom-type comments show and comments_array returns the stored rows,
	 * so the negative assertions above can fail.
	 */
	public function test_custom_comment_types_show_without_closer() {
		$fx     = CommentsFixture::post_with_comments();
		$stored = get_comments( array( 'post_id' => $fx['post_id'] ) );
		Closer::unregister();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringContainsString( 'Lab pingback comment.', $res['html'] );
		$this->assertStringContainsString( 'Lab review comment.', $res['html'] );
		$this->assertCount( count( $stored ), apply_filters( 'comments_array', $stored, $fx['post_id'] ) );
	}

	/**
	 * SPEC §12 edge case: a password-protected post is closed, signed out and with its password cookie set.
	 */
	public function test_password_protected_post_is_closed_signed_out() {
		$fx     = CommentsFixture::post_with_comments( 'post', 3, array( 'post_password' => 'lab-secret' ) );
		$before = Checksum::take();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assert_password_post_closed( $fx['post_id'], $res['html'] );
		$this->assertSame( $before, Checksum::take() );
	}

	/**
	 * Same post with the password cookie the post-password form sets: still closed, no comments, no form.
	 */
	public function test_password_protected_post_is_closed_with_password_cookie() {
		$fx     = CommentsFixture::post_with_comments( 'post', 3, array( 'post_password' => 'lab-secret' ) );
		$before = Checksum::take();

		$cookie = 'wp-postpass_' . COOKIEHASH;
		try {
			$_COOKIE[ $cookie ] = $this->password_cookie_value(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			// Make sure the cookie really counts as "password entered", so this case is not the signed-out one.
			$this->assertFalse( post_password_required( $fx['post_id'] ) );

			$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );
		} finally {
			unset( $_COOKIE[ $cookie ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		}

		$this->assert_password_post_closed( $fx['post_id'], $res['html'] );
		$this->assertSame( $before, Checksum::take() );
	}

	/**
	 * Control: same post, same cookie, without Closer. The comment and form show, so the closed assertions can fail.
	 */
	public function test_password_protected_post_with_cookie_shows_comments_without_closer() {
		$fx = CommentsFixture::post_with_comments( 'post', 3, array( 'post_password' => 'lab-secret' ) );
		Closer::unregister();

		$cookie = 'wp-postpass_' . COOKIEHASH;
		try {
			$_COOKIE[ $cookie ] = $this->password_cookie_value(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

			$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );
		} finally {
			unset( $_COOKIE[ $cookie ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		}

		$this->assertStringContainsString( 'Lab comment comment.', $res['html'] );
		$this->assertStringContainsString( 'id="commentform"', $res['html'] );
	}

	/**
	 * The value the post-password form stores in wp-postpass_: a phpass hash, which post_password_required() accepts.
	 *
	 * @return string
	 */
	private function password_cookie_value(): string {
		require_once ABSPATH . WPINC . '/class-phpass.php';
		return ( new \PasswordHash( 8, true ) )->HashPassword( 'lab-secret' );
	}

	/**
	 * Shared checks for a password-protected post: closed, no comment text, no form, stored fields unchanged.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $html    Front-end HTML.
	 */
	private function assert_password_post_closed( int $post_id, string $html ): void {
		$this->assertFalse( comments_open( $post_id ) );
		$this->assertFalse( pings_open( $post_id ) );
		$this->assertStringNotContainsString( 'Lab comment comment.', $html );
		$this->assertStringNotContainsString( 'id="commentform"', $html );
		$post = get_post( $post_id );
		$this->assertSame( 'lab-secret', $post->post_password );
		$this->assertSame( 'open', $post->comment_status );
	}

	public function test_page_only_scope_leaves_posts_open() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$post = CommentsFixture::post_with_comments( 'post' );
		$page = CommentsFixture::post_with_comments( 'page' );

		$this->assertTrue( comments_open( $post['post_id'] ) );
		$this->assertFalse( comments_open( $page['post_id'] ) );
	}
}
