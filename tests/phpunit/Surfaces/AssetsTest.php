<?php
/**
 * Assets: comment-reply, Recent Comments widget, Latest Comments block.
 *
 * @package Performant\DisableComments
 */

// Tests call core hooks directly.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\Assets;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use Performant\DisableComments\Tests\Lab\ProductType;
use WP_UnitTestCase;

/**
 * Covers Assets (SPEC §7 F5, F2, flow 4).
 */
class AssetsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		add_post_type_support( 'post', 'comments' );
		add_post_type_support( 'page', 'comments' );
		Assets::register();
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_enqueue_script( 'comment-reply' );
			}
		);
	}

	public function tear_down() {
		Assets::unregister();
		ProductType::unregister();
		parent::tear_down();
	}

	public function test_defaults_have_no_comment_reply() {
		$fixture = CommentsFixture::post_with_comments();
		$res     = FrontRequest::get( get_permalink( $fixture['post_id'] ) );

		$this->assertNotContains( 'comment-reply', $res['scripts'] );
	}

	public function test_product_page_keeps_comment_reply() {
		ProductType::register();
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array( 'product' ),
			)
		);
		$fixture = CommentsFixture::post_with_comments( 'product' );
		$res     = FrontRequest::get( get_permalink( $fixture['post_id'] ) );

		$this->assertContains( 'comment-reply', $res['scripts'] );
	}

	public function test_recent_comments_widget_and_block_are_gone() {
		global $wp_widget_factory;
		do_action( 'widgets_init' );
		$block = array(
			'blockName'    => 'core/latest-comments',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);

		$this->assertArrayNotHasKey( 'WP_Widget_Recent_Comments', $wp_widget_factory->widgets );
		$this->assertSame( '', render_block( $block ) );
	}

	public function test_widget_list_shows_only_kept_types() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$post = CommentsFixture::post_with_comments( 'post', 1 );
		$page = CommentsFixture::post_with_comments( 'page', 1 );

		$args     = apply_filters( 'widget_comments_args', array( 'status' => 'approve' ), array() );
		$post_ids = wp_list_pluck( get_comments( $args ), 'comment_post_ID' );

		$this->assertContains( (string) $post['post_id'], $post_ids );
		$this->assertNotContains( (string) $page['post_id'], $post_ids );
	}

	public function test_comment_reply_is_gone_on_an_off_post_only() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$off     = CommentsFixture::post_with_comments( 'post', 1 );
		$control = CommentsFixture::post_with_comments( 'post', 1 );
		$this->turn_off_post( $off['post_id'] );

		$off_res     = FrontRequest::get( get_permalink( $off['post_id'] ) );
		$control_res = FrontRequest::get( get_permalink( $control['post_id'] ) );

		$this->assertNotContains( 'comment-reply', $off_res['scripts'] );
		$this->assertContains( 'comment-reply', $control_res['scripts'] );
	}

	/**
	 * Turn comments off for one post through the developer filter.
	 *
	 * @param int $post_id Post ID.
	 */
	private function turn_off_post( int $post_id ): void {
		add_filter(
			'perfdc_is_off',
			static function ( $off, $post_type, $id ) use ( $post_id ) {
				return $id === $post_id ? true : $off;
			},
			10,
			3
		);
	}
}
