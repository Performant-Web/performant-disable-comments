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
use Performant\DisableComments\Tests\Lab\FrontRequest;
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

	public function test_front_end_hides_comments_and_form_and_writes_nothing() {
		$fx     = CommentsFixture::post_with_comments();
		$before = Checksum::take();

		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );

		$this->assertStringNotContainsString( 'Lab comment.', $res['html'] );
		$this->assertStringNotContainsString( '<form id="commentform"', $res['html'] );
		$this->assertSame( $before, Checksum::take() );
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
		$this->go_to( get_permalink( $fx['post_id'] ) );
		$GLOBALS['post'] = get_post( $fx['post_id'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		$this->assertSame( '', render_block( array( 'blockName' => $block, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ) );
	}

	public function block_provider(): array {
		$names = array( 'core/comments', 'core/post-comments-form', 'core/comments-title', 'core/comment-template', 'core/comments-pagination', 'core/post-comments-count', 'core/post-comments-link', 'core/post-comments' );
		return array_combine( $names, array_map( static fn( $n ) => array( $n ), $names ) );
	}

	public function test_page_only_scope_leaves_posts_open() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$post = CommentsFixture::post_with_comments( 'post' );
		$page = CommentsFixture::post_with_comments( 'page' );

		$this->assertTrue( comments_open( $post['post_id'] ) );
		$this->assertFalse( comments_open( $page['post_id'] ) );
	}
}
