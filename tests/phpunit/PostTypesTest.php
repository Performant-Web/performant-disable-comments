<?php
/**
 * PostTypes: comments and trackbacks support removed from off post types.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\PostTypes;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\ProductType;
use WP_UnitTestCase;

/**
 * Covers PostTypes (SPEC §7 F4, §8 flow 2, §12 edge cases).
 */
class PostTypesTest extends WP_UnitTestCase {

	/**
	 * Snapshot of core's post type features, restored after each test.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $features_before = array();

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		// The plugin's own init hook ran when the test bootstrap loaded it, so the defaults it left are stripped:
		// put core's support back before taking the snapshot the tests start from.
		add_post_type_support( 'post', array( 'comments', 'trackbacks' ) );
		add_post_type_support( 'page', 'comments' );
		$this->features_before = $GLOBALS['_wp_post_type_features']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		PostTypes::register();
	}

	public function tear_down() {
		PostTypes::unregister();
		ProductType::unregister();
		foreach ( array( 'perfdc_later', 'perfdc_plain' ) as $type ) {
			if ( post_type_exists( $type ) ) {
				unregister_post_type( $type );
			}
		}
		$GLOBALS['_wp_post_type_features'] = $this->features_before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		parent::tear_down();
	}

	public function test_defaults_remove_comments_and_trackbacks_from_posts_and_pages() {
		PostTypes::strip_all();

		$this->assertFalse( post_type_supports( 'post', 'comments' ) );
		$this->assertFalse( post_type_supports( 'page', 'trackbacks' ) );
	}

	public function test_kept_product_type_keeps_comments_support() {
		ProductType::register();
		PostTypes::strip_all();

		$this->assertTrue( post_type_supports( 'product', 'comments' ) );
	}

	public function test_scope_list_strips_only_the_listed_types() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		PostTypes::strip_all();

		$this->assertTrue( post_type_supports( 'post', 'comments' ) );
		$this->assertFalse( post_type_supports( 'page', 'comments' ) );
	}

	public function test_type_registered_after_init_loses_comments_under_all() {
		Settings::save( array( 'scope' => 'all' ) );

		register_post_type(
			'perfdc_later',
			array(
				'public'   => true,
				'supports' => array( 'title', 'comments', 'trackbacks' ),
			)
		);

		$this->assertFalse( post_type_supports( 'perfdc_later', 'comments' ) );
		$this->assertFalse( post_type_supports( 'perfdc_later', 'trackbacks' ) );
	}

	public function test_type_registered_without_comments_support_is_left_alone() {
		Settings::save( array( 'scope' => 'all' ) );

		register_post_type(
			'perfdc_plain',
			array(
				'public'   => true,
				'supports' => array( 'title' ),
			)
		);

		$this->assertFalse( post_type_supports( 'perfdc_plain', 'comments' ) );
		$this->assertTrue( post_type_supports( 'perfdc_plain', 'title' ) );
	}

	public function test_post_list_has_no_comments_column_for_an_off_post_type() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		PostTypes::strip_all();

		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-posts-list-table.php';

		set_current_screen( 'edit-post' );
		$table = new \WP_Posts_List_Table( array( 'screen' => 'edit-post' ) );

		$this->assertArrayNotHasKey( 'comments', $table->get_columns() );
	}

	public function test_scope_empty_removes_nothing() {
		$page_trackbacks = post_type_supports( 'page', 'trackbacks' );
		Settings::save( array( 'scope' => array() ) );
		PostTypes::strip_all();

		$this->assertTrue( post_type_supports( 'post', 'comments' ) );
		$this->assertSame( $page_trackbacks, post_type_supports( 'page', 'trackbacks' ) );
	}
}
