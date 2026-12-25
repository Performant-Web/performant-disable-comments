<?php
/**
 * Scope: which post types and posts have comments off.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Scope;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\ProductType;
use Performant\DisableComments\Tests\Lab\QueryCounter;
use WP_UnitTestCase;

/**
 * Covers Scope (SPEC §9, §8 flows 1, 2 and 5, §15.4).
 */
class ScopeTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
	}

	public function tear_down() {
		ProductType::unregister();
		foreach ( array( 'perfdc_later', 'perfdc_plain' ) as $type ) {
			if ( post_type_exists( $type ) ) {
				unregister_post_type( $type );
			}
		}
		parent::tear_down();
	}

	public function test_defaults_turn_posts_and_pages_off_and_leave_product_on() {
		$this->assertTrue( Scope::is_off( 'post' ) );
		$this->assertTrue( Scope::is_off( 'page' ) );
		$this->assertFalse( Scope::is_off( 'product' ) );
	}

	public function test_scope_list_turns_off_only_the_listed_types() {
		Settings::save( array( 'scope' => array( 'page' ) ) );

		$this->assertTrue( Scope::is_off( 'page' ) );
		$this->assertFalse( Scope::is_off( 'post' ) );
	}

	public function test_all_with_product_removed_from_left_on_turns_product_off() {
		// Settings keeps stored slugs that are not registered (SPEC §6.5), so the type must exist to be removed.
		ProductType::register();
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);

		$this->assertTrue( Scope::is_off( 'product' ) );
	}

	public function test_type_registered_after_saving_all_is_off() {
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array( 'product' ),
			)
		);
		register_post_type(
			'perfdc_later',
			array(
				'public'   => true,
				'supports' => array( 'comments' ),
			)
		);

		$this->assertTrue( Scope::is_off( 'perfdc_later' ) );
	}

	public function test_filter_receives_type_and_post_id_and_can_turn_one_post_back_on() {
		$seen = array();
		$keep = static function ( $off, $post_type, $post_id ) use ( &$seen ) {
			$seen[] = array( $post_type, $post_id );
			return 42 === $post_id ? false : $off;
		};
		add_filter( 'perfdc_is_off', $keep, 10, 3 );

		$this->assertFalse( Scope::is_off( 'post', 42 ) );
		$this->assertTrue( Scope::is_off( 'post', 43 ) );
		$this->assertSame(
			array(
				array( 'post', 42 ),
				array( 'post', 43 ),
			),
			$seen
		);

		remove_filter( 'perfdc_is_off', $keep, 10 );
	}

	public function test_is_post_off_follows_the_post_type() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$post = self::factory()->post->create( array( 'post_type' => 'post' ) );

		Settings::save( array( 'scope' => array( 'page' ) ) );

		$this->assertTrue( Scope::is_post_off( $page ) );
		$this->assertTrue( Scope::is_post_off( get_post( $page ) ) );
		$this->assertFalse( Scope::is_post_off( $post ) );
		$this->assertFalse( Scope::is_post_off( 999999 ) );
	}

	public function test_no_kept_types_with_defaults_and_no_product_type() {
		if ( post_type_exists( 'product' ) ) {
			$this->markTestSkipped( 'A product post type is registered by WooCommerce in this run; the no-product case cannot be set up.' );
		}

		$this->assertTrue( Scope::none_kept() );
		$this->assertSame( array(), Scope::kept_types() );
	}

	public function test_product_is_kept_when_its_type_is_registered() {
		ProductType::register();

		$this->assertContains( 'product', Scope::kept_types() );
		$this->assertFalse( Scope::none_kept() );
	}

	public function test_type_without_comments_support_is_never_kept() {
		register_post_type(
			'perfdc_plain',
			array(
				'public'   => true,
				'supports' => array( 'title' ),
			)
		);
		Settings::save(
			array(
				'scope'   => 'all',
				'left_on' => array( 'product', 'perfdc_plain' ),
			)
		);

		$this->assertNotContains( 'perfdc_plain', Scope::kept_types() );
	}

	public function test_any_off_is_true_for_all_or_a_non_empty_list() {
		$this->assertTrue( Scope::any_off() );

		Settings::save( array( 'scope' => array() ) );
		$this->assertFalse( Scope::any_off() );

		Settings::save( array( 'scope' => array( 'page' ) ) );
		$this->assertTrue( Scope::any_off() );
	}

	public function test_a_hundred_checks_make_no_queries() {
		Scope::is_off( 'post' );

		$queries = QueryCounter::during(
			static function () {
				for ( $i = 0; $i < 100; $i++ ) {
					Scope::is_off( 'post', 1 );
				}
			}
		);

		$this->assertSame( 0, $queries );
	}
}
