<?php
/**
 * AdminScreens: menus, admin bar, dashboard list and direct addresses.
 *
 * @package Performant\DisableComments
 */

// Tests call core hooks directly.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores, WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\AdminScreens;
use Performant\DisableComments\PostTypes;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\ProductType;
use WP_Admin_Bar;
use WP_UnitTestCase;

/**
 * Covers AdminScreens (SPEC §7 F4, §8 flows 1, 2, 5, §12).
 */
class AdminScreensTest extends WP_UnitTestCase {

	/**
	 * Snapshot of core's post type features.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $features_before = array();

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		add_post_type_support( 'post', array( 'comments', 'trackbacks' ) );
		add_post_type_support( 'page', 'comments' );
		$this->features_before = $GLOBALS['_wp_post_type_features'];
		require_once ABSPATH . 'wp-admin/includes/dashboard.php';
		AdminScreens::register();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		AdminScreens::unregister();

		ProductType::unregister();
		$GLOBALS['_wp_post_type_features'] = $this->features_before;
		unset( $GLOBALS['menu'], $GLOBALS['submenu'] );
		parent::tear_down();
	}

	private function build_menus(): void {
		PostTypes::strip_all();
		unset( $GLOBALS['menu'], $GLOBALS['submenu'] );
		// menu.php declares functions, so it can load once per process: seed the entries core builds there.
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

	private function menu_slugs(): array {
		return wp_list_pluck( $GLOBALS['menu'], 2 );
	}

	private function discussion_listed(): bool {
		return in_array( 'options-discussion.php', wp_list_pluck( $GLOBALS['submenu']['options-general.php'], 2 ), true );
	}

	private function admin_bar_has_comments(): bool {
		PostTypes::strip_all();
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		$bar = new WP_Admin_Bar();
		$bar->add_node( array( 'id' => 'comments' ) );
		do_action_ref_array( 'admin_bar_menu', array( &$bar ) );
		return null !== $bar->get_node( 'comments' );
	}

	public function test_defaults_remove_menu_and_discussion_page() {
		$this->build_menus();

		$this->assertNotContains( 'edit-comments.php', $this->menu_slugs() );
		$this->assertFalse( $this->discussion_listed() );
	}

	public function test_defaults_remove_admin_bar_item() {
		$this->assertFalse( $this->admin_bar_has_comments() );
	}

	public function test_defaults_print_no_recent_comments() {
		PostTypes::strip_all();
		CommentsFixture::post_with_comments( 'post', 3 );
		do_action( 'load-index.php' );

		ob_start();
		wp_dashboard_recent_comments();
		$out = ob_get_clean();

		$this->assertStringNotContainsString( 'Recent Comments', $out );
	}

	/**
	 * Each removed address sends everyone to the dashboard.
	 *
	 * @dataProvider addresses
	 * @param string $address Admin screen file.
	 */
	public function test_addresses_redirect_to_dashboard( string $address ) {
		PostTypes::strip_all();
		foreach ( array( 'administrator', 'editor' ) as $role ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$seen = array();
			add_filter(
				'wp_redirect',
				static function ( $location, $status ) use ( &$seen ) {
					$seen = array( $location, $status );
					return false;
				},
				10,
				2
			);

			do_action( "load-{$address}" );

			$this->assertSame( array( admin_url(), 302 ), $seen );
			remove_all_filters( 'wp_redirect' );
		}
	}

	public function addresses(): array {
		return array(
			array( 'edit-comments.php' ),
			array( 'comment.php' ),
			array( 'options-discussion.php' ),
		);
	}

	public function test_page_only_scope_keeps_menu_and_discussion() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$this->build_menus();

		$this->assertContains( 'edit-comments.php', $this->menu_slugs() );
		$this->assertTrue( $this->discussion_listed() );
		$this->assertTrue( $this->admin_bar_has_comments() );
	}

	public function test_product_type_keeps_menu() {
		ProductType::register();
		$this->build_menus();

		$this->assertContains( 'edit-comments.php', $this->menu_slugs() );
	}

	public function test_kept_types_limit_dashboard_comments() {
		ProductType::register();
		PostTypes::strip_all();

		do_action( 'load-index.php' );
		$on_post    = CommentsFixture::post_with_comments( 'post', 3 );
		$on_product = CommentsFixture::post_with_comments( 'product', 3 );
		$ids        = wp_list_pluck( get_comments( array( 'number' => 50 ) ), 'comment_post_ID' );

		$this->assertContains( (string) $on_product['post_id'], $ids );
		$this->assertNotContains( (string) $on_post['post_id'], $ids );
	}

	public function test_dashboard_without_posts_has_no_notice() {
		PostTypes::strip_all();
		do_action( 'load-index.php' );
		ob_start();
		wp_dashboard_recent_comments();
		ob_end_clean();

		$this->assertTrue( true );
	}
}
