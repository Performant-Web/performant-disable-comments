<?php
/**
 * Lab: a front-end request inside a test.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

// A test helper that stands in for WordPress's own request: it must set its globals and fire core hooks.
// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.Security.NonceVerification.Recommended

/**
 * Runs the front-end hooks for a URL and reports what came out.
 */
class FrontRequest {

	/**
	 * Request a URL as a user (null or 0 for signed out).
	 *
	 * @param string   $url     URL, pretty or plain permalink.
	 * @param int|null $user_id User ID.
	 * @return array{html: string, headers: array, scripts: string[], status: int}
	 */
	public static function get( string $url, ?int $user_id = null ): array {
		global $wp_scripts;

		wp_set_current_user( (int) $user_id );
		$headers = array();
		$collect = static function ( $sent ) use ( &$headers ) {
			$headers = $sent;
			return $sent;
		};
		add_filter( 'wp_headers', $collect, PHP_INT_MAX );

		$wp_scripts = new \WP_Scripts();
		self::go_to( $url );

		// WP::send_headers() runs inside main() and applies wp_headers.
		remove_filter( 'wp_headers', $collect, PHP_INT_MAX );

		ob_start();
		do_action( 'template_redirect' );
		// A feed is answered by do_feed(), which never prints a theme's head or footer. Running them on a feed that
		// matched no post trips core 6.8's feed_links_extra(), which reads $post->comment_count on null.
		if ( ! is_feed() ) {
			do_action( 'wp_enqueue_scripts' );
			do_action( 'wp_head' );
			do_action( 'wp_footer' );
		}
		$html = (string) ob_get_clean();

		return array(
			'html'    => $html . self::content(),
			'headers' => $headers,
			'scripts' => array_values( array_unique( array_merge( $wp_scripts->queue, $wp_scripts->done ) ) ),
			'status'  => is_404() ? 404 : 200,
		);
	}

	/**
	 * The main query's post titles, content and comments, as a theme would print them.
	 *
	 * @return string
	 */
	private static function content(): string {
		ob_start();
		while ( have_posts() ) {
			the_post();
			the_title();
			the_content();
			// A theme's single.php calls this; without it no comment or form could ever appear in the lab.
			$GLOBALS['wp_stylesheet_path'] = get_stylesheet_directory(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			comments_template();
			// The lab theme's comments.php is empty, so nothing prints the form. A real theme's comments.php calls
			// comment_form(); core's comment_form() returns early when comments are closed, the gate Closer filters.
			if ( is_singular() ) {
				comment_form( array(), get_the_ID() );
			}
		}
		return (string) ob_get_clean();
	}

	/**
	 * Point the main query at a URL (WP_UnitTestCase::go_to() equivalent).
	 *
	 * @param string $url URL.
	 */
	private static function go_to( string $url ): void {
		$parts = wp_parse_url( $url );
		$query = $parts['query'] ?? '';
		$path  = ( $parts['path'] ?? '/' ) . ( '' !== $query ? '?' . $query : '' );

		$_GET                   = array();
		$_POST                  = array();
		$_SERVER['REQUEST_URI'] = $path;
		parse_str( $query, $_GET );
		unset( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'] );
		$GLOBALS['wp_the_query'] = new \WP_Query();
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
		$GLOBALS['wp']           = new \WP();
		_cleanup_query_vars();
		$GLOBALS['wp']->main();
	}
}
