<?php
/**
 * Feeds: comment feed links and requests.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\Feeds;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use WP_UnitTestCase;

/**
 * Covers Feeds (SPEC §7 F5, flow 4, §12).
 */
class FeedsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		add_post_type_support( 'post', 'comments' );
		add_post_type_support( 'page', 'comments' );
		Feeds::register();
	}

	public function tear_down() {
		Feeds::unregister();
		parent::tear_down();
	}

	public function test_pretty_comment_feeds_are_404() {
		$this->set_permalink_structure( '/%postname%/' );
		$fixture = CommentsFixture::post_with_comments();
		$slug    = get_post_field( 'post_name', $fixture['post_id'] );

		$this->assertSame( 404, FrontRequest::get( home_url( '/comments/feed/' ) )['status'] );
		$this->assertSame( 404, FrontRequest::get( home_url( "/{$slug}/feed/" ) )['status'] );
	}

	public function test_plain_comment_feeds_are_404() {
		$this->set_permalink_structure( '' );
		$fixture = CommentsFixture::post_with_comments();

		$this->assertSame( 404, FrontRequest::get( home_url( '/?feed=comments-rss2' ) )['status'] );
		$this->assertSame( 404, FrontRequest::get( home_url( '/?p=' . $fixture['post_id'] . '&feed=rss2' ) )['status'] );
	}

	public function test_no_comment_feed_links_in_head() {
		$this->set_permalink_structure( '/%postname%/' );
		add_theme_support( 'automatic-feed-links' );
		$fixture = CommentsFixture::post_with_comments();

		foreach ( array( home_url( '/' ), get_permalink( $fixture['post_id'] ) ) as $url ) {
			$html = FrontRequest::get( $url )['html'];
			$this->assertDoesNotMatchRegularExpression( '#<link rel="alternate"[^>]*(comments/feed|feed=comments-rss2)#', $html );
		}
	}

	public function test_site_feed_lists_only_kept_types() {
		$this->set_permalink_structure( '/%postname%/' );
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$post = CommentsFixture::post_with_comments( 'post', 1 );
		$page = CommentsFixture::post_with_comments( 'page', 1 );

		$res = FrontRequest::get( home_url( '/comments/feed/' ) );
		$this->assertSame( 200, $res['status'] );

		$post_ids = wp_list_pluck( $GLOBALS['wp_query']->comments, 'comment_post_ID' );
		$this->assertContains( (string) $post['post_id'], $post_ids );
		$this->assertNotContains( (string) $page['post_id'], $post_ids );
	}
}
