<?php
/**
 * RestRoutes: core's comments routes.
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\Closer;
use Performant\DisableComments\RestRoutes;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers RestRoutes (SPEC §7 F6, flow 4).
 */
class RestRoutesTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		add_post_type_support( 'post', 'comments' );
		add_post_type_support( 'page', 'comments' );
		Closer::register();
		RestRoutes::register();
		$GLOBALS['wp_rest_server'] = null;
	}

	public function tear_down() {
		RestRoutes::unregister();
		$GLOBALS['wp_rest_server'] = null;
		parent::tear_down();
	}

	private function request( string $method, string $route, array $params = array() ) {
		$request = new WP_REST_Request( $method, $route );
		$request->set_body_params( $params );
		return rest_do_request( $request );
	}

	public function test_routes_are_404_when_no_type_keeps_comments() {
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		foreach ( array( 0, self::factory()->user->create( array( 'role' => 'administrator' ) ) ) as $user ) {
			wp_set_current_user( $user );
			$res = $this->request( 'GET', '/wp/v2/comments' );
			$this->assertSame( 404, $res->get_status() );
			$this->assertSame( 'rest_no_route', $res->as_error()->get_error_code() );
		}
	}

	public function test_only_kept_types_are_listed_and_readable() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$post = CommentsFixture::post_with_comments( 'post', 1 );
		$page = CommentsFixture::post_with_comments( 'page', 1 );

		$res = $this->request( 'GET', '/wp/v2/comments' );
		$this->assertSame( 200, $res->get_status() );
		$ids = wp_list_pluck( $res->get_data(), 'id' );
		$this->assertContains( $post['comment_ids'][0], $ids );
		$this->assertNotContains( $page['comment_ids'][0], $ids );

		$res = $this->request( 'GET', '/wp/v2/comments/' . $page['comment_ids'][0] );
		$this->assertSame( 404, $res->get_status() );
		$this->assertSame( 'rest_comment_invalid_id', $res->as_error()->get_error_code() );
	}

	public function test_create_is_refused_for_an_off_post_only() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$post = CommentsFixture::post_with_comments( 'post', 0 );
		$page = CommentsFixture::post_with_comments( 'page', 0 );
		$args = array( 'content' => 'Hi' );

		$before = (int) wp_count_comments( $page['post_id'] )->total_comments;
		$res    = $this->request( 'POST', '/wp/v2/comments', $args + array( 'post' => $page['post_id'] ) );
		$this->assertSame( 403, $res->get_status() );
		$this->assertSame( 'rest_comment_closed', $res->as_error()->get_error_code() );
		$this->assertSame( $before, (int) wp_count_comments( $page['post_id'] )->total_comments );

		$res = $this->request( 'POST', '/wp/v2/comments', $args + array( 'post' => $post['post_id'] ) );
		$this->assertSame( 201, $res->get_status() );
	}

	public function test_notes_work_when_no_type_keeps_comments() {
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$res = $this->request(
			'POST',
			'/wp/v2/comments',
			array(
				'post'    => $post_id,
				'type'    => 'note',
				'content' => 'A note',
			)
		);
		$this->assertSame( 201, $res->get_status() );
		$id = $res->get_data()['id'];

		$list = new WP_REST_Request( 'GET', '/wp/v2/comments' );
		$list->set_query_params(
			array(
				'post' => $post_id,
				'type' => 'note',
			)
		);
		$res = rest_do_request( $list );
		$this->assertSame( 200, $res->get_status() );
		$this->assertContains( $id, wp_list_pluck( $res->get_data(), 'id' ) );
		$this->assertSame( 200, $this->request( 'GET', '/wp/v2/comments/' . $id )->get_status() );

		// Ordinary comments stay shut.
		$this->assertSame( 404, $this->request( 'GET', '/wp/v2/comments' )->get_status() );
		$res = $this->request(
			'POST',
			'/wp/v2/comments',
			array(
				'post'    => $post_id,
				'content' => 'Hi',
			)
		);
		$this->assertSame( 404, $res->get_status() );
	}

	public function test_signed_out_cannot_list_notes() {
		Settings::save( array( 'scope' => 'all', 'left_on' => array() ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		$post_id = self::factory()->post->create();
		wp_insert_comment(
			array(
				'comment_post_ID' => $post_id,
				'comment_type'    => 'note',
				'comment_content' => 'Secret',
			)
		);
		wp_set_current_user( 0 );
		$list = new WP_REST_Request( 'GET', '/wp/v2/comments' );
		$list->set_query_params( array( 'type' => 'note' ) );
		$this->assertGreaterThanOrEqual( 401, rest_do_request( $list )->get_status() );
	}

	public function test_notes_are_created_on_an_off_post_when_some_types_stay_on() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$page = CommentsFixture::post_with_comments( 'page', 0 );
		$res  = $this->request(
			'POST',
			'/wp/v2/comments',
			array(
				'post'    => $page['post_id'],
				'type'    => 'note',
				'content' => 'A note',
			)
		);
		$this->assertSame( 201, $res->get_status() );
	}
}
