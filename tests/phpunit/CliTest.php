<?php
/**
 * The WP-CLI logic: status rows and applying a scope (SPEC §7 F9, §8).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Cli;
use Performant\DisableComments\Constants;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\ProductType;
use WP_UnitTestCase;

/**
 * Covers Cli. The command methods only print, so the logic is tested through status_rows() and apply_scope().
 */
class CliTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		ProductType::register();
	}

	public function tear_down() {
		ProductType::unregister();
		parent::tear_down();
	}

	public function test_status_rows_with_defaults_turn_off_posts_and_pages_and_keep_product() {
		$rows = Cli::status_rows();

		$by_type = array_column( $rows, 'comments', 'post_type' );
		$this->assertSame( 'off', $by_type['page'] );
		$this->assertSame( 'off', $by_type['post'] );
		$this->assertSame( 'on', $by_type['product'] );
	}

	public function test_status_rows_are_sorted_by_slug() {
		$slugs = array_column( Cli::status_rows(), 'post_type' );

		$sorted = $slugs;
		sort( $sorted );
		$this->assertSame( $sorted, $slugs );
	}

	public function test_apply_scope_page_turns_posts_back_on_and_page_off() {
		$this->assertTrue( Cli::apply_scope( 'page' ) );

		$rows = array_column( Cli::status_rows(), 'comments', 'post_type' );
		$this->assertSame( 'off', $rows['page'] );
		$this->assertSame( 'on', $rows['post'] );
		$this->assertSame( array( 'page' ), Settings::get()['scope'] );
	}

	public function test_apply_scope_accepts_a_comma_separated_list() {
		$this->assertTrue( Cli::apply_scope( 'page,post' ) );

		$this->assertSame( array( 'page', 'post' ), Settings::get()['scope'] );
	}

	public function test_apply_scope_with_an_unknown_type_is_rejected_and_nothing_changes() {
		Cli::apply_scope( 'page' );
		$before = serialize( get_option( Settings::OPTION ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

		$result = Cli::apply_scope( 'nope' );

		$this->assertWPError( $result );
		$this->assertSame( 'perfdc_invalid_settings', $result->get_error_code() );
		$this->assertSame( $before, serialize( get_option( Settings::OPTION ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	}

	public function test_apply_scope_with_an_empty_value_is_rejected() {
		$this->assertWPError( Cli::apply_scope( '' ) );
	}

	public function test_constant_lines_when_both_are_unset() {
		Constants::override( array() );

		$this->assertSame(
			array(
				'PERFDC_KEEP_DISCUSSION_PAGE: not defined',
				'PERFDC_KEEP_COMMENTS_TEMPLATE: not defined',
			),
			Cli::constant_lines()
		);
		Constants::override( null );
	}

	public function test_constant_lines_when_both_are_true() {
		Constants::override(
			array(
				Constants::DISCUSSION_PAGE   => true,
				Constants::COMMENTS_TEMPLATE => true,
			)
		);

		$this->assertSame(
			array(
				'PERFDC_KEEP_DISCUSSION_PAGE: true (used)',
				'PERFDC_KEEP_COMMENTS_TEMPLATE: true (used)',
			),
			Cli::constant_lines()
		);
		Constants::override( null );
	}

	public function test_constant_lines_name_the_type_of_an_ignored_value_and_never_the_value() {
		Constants::override(
			array(
				Constants::DISCUSSION_PAGE   => 'false',
				Constants::COMMENTS_TEMPLATE => false,
			)
		);

		$this->assertSame(
			array(
				'PERFDC_KEEP_DISCUSSION_PAGE: ignored (string value, not boolean true)',
				'PERFDC_KEEP_COMMENTS_TEMPLATE: ignored (boolean value, not boolean true)',
			),
			Cli::constant_lines()
		);
		Constants::override( null );
	}

	public function test_status_rows_are_unchanged_by_the_constants() {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );

		$by_type = array_column( Cli::status_rows(), 'comments', 'post_type' );
		$this->assertSame( 'off', $by_type['page'] );
		$this->assertSame( 'off', $by_type['post'] );
		$this->assertSame( 'on', $by_type['product'] );
		Constants::override( null );
	}

	public function test_apply_scope_all_keeps_left_on() {
		Settings::save( array( 'left_on' => array( 'post', 'product' ) ) );

		$this->assertTrue( Cli::apply_scope( 'all' ) );

		$this->assertSame( 'all', Settings::get()['scope'] );
		$this->assertSame( array( 'post', 'product' ), Settings::get()['left_on'] );
	}
}
