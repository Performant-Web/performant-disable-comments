<?php
/**
 * F11: PERFDC_KEEP_DISCUSSION_PAGE keeps Settings → Discussion.
 *
 * @package Performant\DisableComments
 */

// Tests call core hooks directly.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores, WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\AdminScreens;
use Performant\DisableComments\Constants;
use Performant\DisableComments\PostTypes;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use WP_Admin_Bar;
use WP_UnitTestCase;

/**
 * Covers F11 in AdminScreens (SPEC §7 F11, §8 flow 9, §12).
 */
class KeepDiscussionTest extends WP_UnitTestCase {

	/**
	 * Snapshot of core's post type features.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $features_before = array();

	/**
	 * Checksum taken in set_up.
	 *
	 * @var string
	 */
	private $checksum = '';

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		add_post_type_support( 'post', array( 'comments', 'trackbacks' ) );
		add_post_type_support( 'page', 'comments' );
		$this->features_before = $GLOBALS['_wp_post_type_features'];
		CommentsFixture::post_with_comments( 'post', 2 );
		$this->checksum = Checksum::take();
		AdminScreens::register();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		$this->assertSame( $this->checksum, Checksum::take() );
		AdminScreens::unregister();
		Constants::override( null );
		remove_all_filters( 'wp_redirect' );
		$GLOBALS['_wp_post_type_features'] = $this->features_before;
		unset( $GLOBALS['menu'], $GLOBALS['submenu'] );
		parent::tear_down();
	}

	private function build_menus(): void {
		PostTypes::strip_all();
		$GLOBALS['menu']    = array(
			array( 'Comments', 'moderate_comments', 'edit-comments.php' ),
			array( 'Settings', 'manage_options', 'options-general.php' ),
		);
		$GLOBALS['submenu'] = array(
			'options-general.php' => array(
				array( 'Discussion', 'manage_options', 'options-discussion.php' ),
			),
		);
		do_action( 'admin_menu', '' );
	}

	private function discussion_capability(): ?string {
		foreach ( $GLOBALS['submenu']['options-general.php'] as $item ) {
			if ( 'options-discussion.php' === $item[2] ) {
				return $item[1];
			}
		}
		return null;
	}

	private function redirected( string $address ): bool {
		$seen = false;
		add_filter(
			'wp_redirect',
			static function () use ( &$seen ) {
				$seen = true;
				return false;
			}
		);
		do_action( "load-{$address}" );
		remove_all_filters( 'wp_redirect' );
		return $seen;
	}

	public function test_true_keeps_discussion_and_removes_comments_menu() {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		$this->build_menus();

		$this->assertSame( 'manage_options', $this->discussion_capability() );
		$this->assertNotContains( 'edit-comments.php', wp_list_pluck( $GLOBALS['menu'], 2 ) );
	}

	public function test_true_removes_admin_bar_item_and_redirects_other_screens() {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		PostTypes::strip_all();
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		$bar = new WP_Admin_Bar();
		$bar->add_node( array( 'id' => 'comments' ) );
		do_action_ref_array( 'admin_bar_menu', array( &$bar ) );

		$this->assertNull( $bar->get_node( 'comments' ) );
		$this->assertFalse( $this->redirected( 'options-discussion.php' ) );
		$this->assertTrue( $this->redirected( 'edit-comments.php' ) );
		$this->assertTrue( $this->redirected( 'comment.php' ) );
	}

	/**
	 * Unset and non-true values keep v0.1 behaviour.
	 *
	 * @dataProvider not_on
	 * @param array $values Override map.
	 */
	public function test_unset_or_ignored_behaves_as_v01( array $values ) {
		Constants::override( $values );
		$this->build_menus();

		$this->assertNull( $this->discussion_capability() );
		$this->assertTrue( $this->redirected( 'options-discussion.php' ) );
	}

	public function not_on(): array {
		return array(
			'unset'  => array( array() ),
			'string' => array( array( Constants::DISCUSSION_PAGE => 'false' ) ),
		);
	}

	public function test_kept_type_makes_constant_irrelevant() {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$this->build_menus();

		$this->assertSame( 'manage_options', $this->discussion_capability() );
		$this->assertContains( 'edit-comments.php', wp_list_pluck( $GLOBALS['menu'], 2 ) );
		$this->assertFalse( $this->redirected( 'options-discussion.php' ) );
		$this->assertFalse( $this->redirected( 'edit-comments.php' ) );
	}
}
