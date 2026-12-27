<?php
/**
 * Admin\SettingsScreen: the screen for one site.
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests\Admin;

use Performant\DisableComments\Admin\SettingsScreen;
use Performant\DisableComments\Constants;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\ProductType;
use Performant\DisableComments\Tests\Lab\QueryCounter;
use WP_UnitTestCase;

/**
 * Covers SettingsScreen (SPEC §9 Admin, §10, §8 flows 5, 6, 8).
 */
class SettingsScreenTest extends WP_UnitTestCase {

	/**
	 * Snapshot of core's post type features.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $features_before = array();

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		ProductType::register();
		$this->features_before = $GLOBALS['_wp_post_type_features'];
		add_post_type_support( 'page', 'comments' );
		add_post_type_support( 'attachment', 'comments' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$GLOBALS['menu']    = array();
		$GLOBALS['submenu'] = array();
	}

	public function tear_down() {
		Constants::override( null );
		SettingsScreen::unregister();
		ProductType::unregister();
		$GLOBALS['_wp_post_type_features'] = $this->features_before;
		unset( $GLOBALS['menu'], $GLOBALS['submenu'], $GLOBALS['admin_page_hooks'], $GLOBALS['_registered_pages'] );
		parent::tear_down();
	}

	/**
	 * The capability the Settings submenu entry asks for.
	 */
	private function menu_capability(): string {
		foreach ( $GLOBALS['submenu']['options-general.php'] ?? array() as $item ) {
			if ( SettingsScreen::SLUG === $item[2] ) {
				return $item[1];
			}
		}
		return 'do_not_allow';
	}

	private function render(): string {
		ob_start();
		SettingsScreen::render();
		return (string) ob_get_clean();
	}

	public function test_it_shows_the_stored_comment_count(): void {
		CommentsFixture::post_with_comments( 'post', 1 );
		$this->assertStringContainsString( '3 comments are stored. They are kept, not deleted.', $this->render() );
	}

	public function test_the_count_is_approved_plus_pending_without_spam_or_trash(): void {
		$post_id = self::factory()->post->create();
		foreach ( array( '1', '1', '0', 'spam', 'trash' ) as $approved ) {
			self::factory()->comment->create(
				array(
					'comment_post_ID'  => $post_id,
					'comment_approved' => $approved,
				)
			);
		}
		$counts = wp_count_comments();

		$this->assertSame( 3, $counts->approved + $counts->moderated );
		$this->assertStringContainsString( '3 comments are stored. They are kept, not deleted.', $this->render() );
	}

	public function test_it_says_product_reviews_are_left_on_by_default(): void {
		$html = $this->render();
		$this->assertStringContainsString( 'Product reviews are left on.', $html );
		$this->assertDoesNotMatchRegularExpression( '/id="perfdc-product-on"\s+hidden/', $html );
	}

	public function test_it_hides_the_product_line_when_reviews_are_off(): void {
		Settings::save( array( 'left_on' => array() ) );
		$this->assertMatchesRegularExpression( '/id="perfdc-product-on"\s+hidden/', $this->render() );
	}

	public function test_it_lists_post_types_that_support_comments(): void {
		$html = $this->render();
		$this->assertStringContainsString( 'value="page"', $html );
		$this->assertStringContainsString( 'value="attachment"', $html );
	}

	public function test_rendering_costs_at_most_three_queries(): void {
		wp_get_theme(); // Core loads the active theme on every admin page; the diagnostics block reads it.
		$queries = QueryCounter::during( fn() => $this->render() );
		$this->assertLessThanOrEqual( 3, $queries );
	}

	public function test_an_administrator_gets_the_menu_entry(): void {
		SettingsScreen::register();
		do_action( 'admin_menu' );
		$this->assertTrue( current_user_can( $this->menu_capability() ) );
	}

	public function test_an_editor_gets_no_menu_entry(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		SettingsScreen::register();
		do_action( 'admin_menu' );
		$this->assertFalse( current_user_can( $this->menu_capability() ) );
	}

	public function test_an_editor_cannot_open_the_page(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->expectException( \WPDieException::class );
		SettingsScreen::render();
	}

	public function test_discussion_constant_true_shows_a_line_and_trims_the_list(): void {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		$html = html_entity_decode( $this->render(), ENT_QUOTES );
		$this->assertStringContainsString( 'Discussion settings kept by PERFDC_KEEP_DISCUSSION_PAGE', $html );
		$this->assertStringNotContainsString( 'and Discussion settings (when', $html );
		$this->assertDoesNotMatchRegularExpression( '/<input[^>]*PERFDC_/', $html );
	}

	public function test_template_constant_true_shows_a_line(): void {
		Constants::override( array( Constants::COMMENTS_TEMPLATE => true ) );
		$this->assertStringContainsString( 'Comments template kept by PERFDC_KEEP_COMMENTS_TEMPLATE', $this->render() );
	}

	public function test_false_or_unset_constants_leave_the_v01_output(): void {
		Constants::override( array() );
		$unset = preg_replace( '#<textarea.*?</textarea>#s', '', $this->render() );
		Constants::override(
			array(
				Constants::DISCUSSION_PAGE   => 'false',
				Constants::COMMENTS_TEMPLATE => 'false',
			)
		);
		$ignored = preg_replace( '#<textarea.*?</textarea>#s', '', $this->render() );
		$this->assertSame( $unset, $ignored );
		$this->assertStringNotContainsString( 'kept by', $ignored );
		$this->assertStringContainsString( 'The Comments menu and Discussion settings', $ignored );
	}

	public function test_constant_lines_add_no_queries(): void {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		$this->render();
		$this->assertLessThanOrEqual( 3, QueryCounter::during( fn() => $this->render() ) );
	}
}
