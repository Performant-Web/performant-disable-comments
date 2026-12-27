<?php
/**
 * F12: PERFDC_KEEP_COMMENTS_TEMPLATE keeps the theme's comments template, empty and closed.
 *
 * @package Performant\DisableComments
 */

// Tests use compact one-line argument arrays and core globals.
// phpcs:disable WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound, WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Closer;
use Performant\DisableComments\Constants;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use WP_UnitTestCase;

/**
 * Covers F12 in Closer (SPEC §7 F12, §8 flow 10, §12).
 */
class KeepTemplateTest extends WP_UnitTestCase {

	/**
	 * Theme active before the test.
	 *
	 * @var string
	 */
	private $previous_theme = '';

	/**
	 * Checksum taken in set_up.
	 *
	 * @var string
	 */
	private $checksum = '';

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		$this->previous_theme = get_stylesheet();
		register_theme_directory( dirname( __DIR__ ) . '/fixtures' );
		wp_clean_themes_cache();
		switch_theme( 'perfdc-classic' );
		Closer::register();
	}

	public function tear_down() {
		$this->assertSame( $this->checksum, Checksum::take() );
		Closer::unregister();
		Constants::override( null );
		switch_theme( $this->previous_theme );
		parent::tear_down();
	}

	/**
	 * Print the template for the fixture post and return the output.
	 *
	 * @param string $post_type Post type.
	 * @return array{0: string, 1: int, 2: array<string, mixed>} Output, post ID, fixture.
	 */
	private function template_for( string $post_type = 'post' ): array {
		$fx             = CommentsFixture::post_with_comments( $post_type );
		$this->checksum = Checksum::take();
		wp_set_current_user( 0 );
		$this->go_to( get_permalink( $fx['post_id'] ) );
		$GLOBALS['wp_stylesheet_path'] = get_stylesheet_directory();
		ob_start();
		comments_template();
		return array( trim( (string) ob_get_clean() ), $fx['post_id'], $fx );
	}

	public function test_constant_true_loads_theme_template_empty_and_closed() {
		Constants::override( array( Constants::COMMENTS_TEMPLATE => true ) );

		list( $out ) = $this->template_for();

		$this->assertStringContainsString( 'id="perfdc-theme-comments"', $out );
		$this->assertStringContainsString( 'data-have-comments="0"', $out );
		$this->assertStringContainsString( 'data-open="0"', $out );
		$this->assertStringNotContainsString( 'id="commentform"', $out );
		$this->assertStringNotContainsString( 'Lab comment comment.', $out );
		$this->assertStringNotContainsString( 'Lab pingback comment.', $out );
		$this->assertStringNotContainsString( 'Lab review comment.', $out );
	}

	/**
	 * Unset and non-true values leave v0.1 behaviour.
	 *
	 * @dataProvider ignored_provider
	 * @param array<string, mixed>|null $values Override map.
	 */
	public function test_constant_unset_or_not_true_prints_nothing( $values ) {
		Constants::override( $values );

		list( $out ) = $this->template_for();

		$this->assertSame( '', $out );
	}

	public function ignored_provider(): array {
		return array(
			'unset'        => array( array() ),
			'string false' => array( array( Constants::COMMENTS_TEMPLATE => 'false' ) ),
			'string true'  => array( array( Constants::COMMENTS_TEMPLATE => 'true' ) ),
		);
	}

	public function test_comments_blocks_still_render_nothing() {
		Constants::override( array( Constants::COMMENTS_TEMPLATE => true ) );
		$fx             = CommentsFixture::post_with_comments();
		$this->checksum = Checksum::take();
		$this->go_to( get_permalink( $fx['post_id'] ) );
		$GLOBALS['post'] = get_post( $fx['post_id'] );

		$names = array( 'core/comments', 'core/post-comments-form', 'core/comments-title', 'core/comment-template', 'core/comments-pagination', 'core/post-comments-count', 'core/post-comments-link', 'core/post-comments' );
		foreach ( $names as $name ) {
			$child = array( 'blockName' => $name, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
			if ( 'core/comments' !== $name ) {
				$child = array( 'blockName' => 'core/comments', 'attrs' => array(), 'innerBlocks' => array( $child ), 'innerHTML' => '', 'innerContent' => array( null ) );
			}
			$this->assertSame( '', (string) render_block( $child ), $name );
		}
	}

	public function test_kept_type_is_unaffected_by_the_constant() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		Constants::override( array( Constants::COMMENTS_TEMPLATE => true ) );

		list( $out ) = $this->template_for( 'post' );

		$this->assertStringContainsString( 'data-open="1"', $out );
		$this->assertStringContainsString( 'Lab comment comment.', $out );
		$this->assertStringContainsString( 'id="commentform"', $out );
	}
}
