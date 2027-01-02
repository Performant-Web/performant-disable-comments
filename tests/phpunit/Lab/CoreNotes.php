<?php
/**
 * Lab: whether the running WordPress has the block editor's Notes.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Notes arrived in WordPress 6.9. Before that a request with type=note is an ordinary comment for core.
 */
class CoreNotes {

	/**
	 * Whether core has Notes.
	 */
	public static function supported(): bool {
		return is_wp_version_compatible( '6.9' );
	}

	/**
	 * What a note request on a post that is off must give: created where core has Notes. Where it has none, the
	 * plugin leaves the request to core (not its own "no route"), and core closes it like any comment on that post.
	 *
	 * @param \WP_REST_Response $res Response to the note POST.
	 * @return bool True when the note was created, so the caller can go on to check it.
	 */
	public static function created_or_left_to_core( $res ): bool {
		if ( self::supported() ) {
			\PHPUnit\Framework\Assert::assertSame( 201, $res->get_status() );
			return true;
		}
		\PHPUnit\Framework\Assert::assertSame( 403, $res->get_status() );
		\PHPUnit\Framework\Assert::assertSame( 'rest_comment_closed', $res->as_error()->get_error_code() );
		return false;
	}
}
