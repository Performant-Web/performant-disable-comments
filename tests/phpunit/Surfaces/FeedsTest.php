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

	public function test_feed_of_an_off_post_is_404_and_its_control_is_200() {
		$this->set_permalink_structure( '/%postname%/' );
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$off     = CommentsFixture::post_with_comments( 'post', 1 );
		$control = CommentsFixture::post_with_comments( 'post', 1 );
		$this->turn_off_post( $off['post_id'] );

		$off_slug     = get_post_field( 'post_name', $off['post_id'] );
		$control_slug = get_post_field( 'post_name', $control['post_id'] );

		$this->assertSame( 404, FrontRequest::get( home_url( "/{$off_slug}/feed/" ) )['status'] );
		$this->assertSame( 200, FrontRequest::get( home_url( "/{$control_slug}/feed/" ) )['status'] );
	}

	/**
	 * With date-based permalinks, /<slug>/feed/ is core's page rule: it finds no post, and core answers an empty
	 * comment feed with 200 (#35). With comments off, that address answers 404 too; with nothing off, core's answer stays.
	 */
	public function test_post_slug_feed_that_matches_no_post_is_404_when_comments_are_off() {
		$this->set_permalink_structure( '/%year%/%monthnum%/%day%/%postname%/' );
		$fixture = CommentsFixture::post_with_comments();
		$slug    = get_post_field( 'post_name', $fixture['post_id'] );

		$this->assertSame( 404, FrontRequest::get( home_url( "/{$slug}/feed/" ) )['status'] );

		Settings::save( array( 'scope' => array() ) );
		$this->assertSame( 200, FrontRequest::get( home_url( "/{$slug}/feed/" ) )['status'] );
	}

	public function test_comment_feed_link_is_removed_for_an_off_post_only() {
		$this->set_permalink_structure( '/%postname%/' );
		add_theme_support( 'automatic-feed-links' );
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$off     = CommentsFixture::post_with_comments( 'post', 1 );
		$control = CommentsFixture::post_with_comments( 'post', 1 );
		$this->turn_off_post( $off['post_id'] );
		$off_slug     = get_post_field( 'post_name', $off['post_id'] );
		$control_slug = get_post_field( 'post_name', $control['post_id'] );

		$html = FrontRequest::get( get_permalink( $off['post_id'] ) )['html'];
		$this->assertSame( '', $this->comment_links( $html, $off_slug ) );
		$this->assertSame( '', get_post_comments_feed_link( $off['post_id'] ) );

		$html = FrontRequest::get( get_permalink( $control['post_id'] ) )['html'];
		$this->assertNotSame( '', $this->comment_links( $html, $control_slug ) );
		$this->assertNotSame( '', get_post_comments_feed_link( $control['post_id'] ) );
	}

	public function test_site_feed_lists_no_comments_when_every_type_is_off() {
		$this->set_permalink_structure( '/%postname%/' );
		Settings::save( array( 'scope' => 'all' ) );
		CommentsFixture::post_with_comments( 'post', 1 );
		// Take the 404 out, so the request reaches the feed query and only the SQL limit is under test.
		remove_action( 'template_redirect', array( Feeds::class, 'maybe_404' ), 1 );
		// Read the feed's comments before the lab prints the page, which replaces them.
		$seen = null;
		add_action(
			'template_redirect',
			static function () use ( &$seen ) {
				$seen = $GLOBALS['wp_query']->comments;
			}
		);

		FrontRequest::get( home_url( '/comments/feed/' ) );

		$this->assertIsArray( $seen );
		$this->assertEmpty( $seen );
	}

	/**
	 * The alternate links that point at one post's comment feed.
	 *
	 * @param string $html Page HTML.
	 * @param string $slug Post slug.
	 * @return string
	 */
	private function comment_links( string $html, string $slug ): string {
		preg_match_all( '#<link rel="alternate"[^>]*>#', $html, $m );
		return implode( "\n", array_filter( $m[0], static fn( $tag ) => str_contains( $tag, "/{$slug}/feed/" ) ) );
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
