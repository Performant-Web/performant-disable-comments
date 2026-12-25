<?php
/**
 * Which post types and posts have comments off (SPEC §9, §7 F1).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Post;

/**
 * Answers "is this type or post off?" from the stored settings. It hooks into nothing; the other components ask it.
 */
final class Scope {

	/**
	 * Whether comments and pingbacks are off for a post type (or one post). Reads the autoloaded option only.
	 *
	 * @param string $post_type Post type slug.
	 * @param int    $post_id   Post ID, or 0 for the type as a whole.
	 * @return bool
	 */
	public static function is_off( string $post_type, int $post_id = 0 ): bool {
		$settings = Settings::effective();
		// With "all", the listed types are the exceptions; with a list, the listed types are the ones off.
		$off = 'all' === $settings['scope']
			? ! in_array( $post_type, self::list( $settings['left_on'] ), true )
			: in_array( $post_type, self::list( $settings['scope'] ), true );

		/**
		 * Decide, per post type or post, whether comments are off.
		 *
		 * @param bool   $off       Whether the settings turn comments off.
		 * @param string $post_type Post type slug.
		 * @param int    $post_id   Post ID, or 0 for the type as a whole.
		 */
		return (bool) apply_filters( 'perfdc_is_off', $off, $post_type, $post_id );
	}

	/**
	 * Whether comments are off for one post.
	 *
	 * @param int|WP_Post $post Post ID or object.
	 * @return bool False when the post does not exist.
	 */
	public static function is_post_off( $post ): bool {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		return self::is_off( $post->post_type, (int) $post->ID );
	}

	/**
	 * Registered post types that support comments and keep them on, sorted by slug.
	 *
	 * @return string[]
	 */
	public static function kept_types(): array {
		$kept = array();
		foreach ( get_post_types( array(), 'names' ) as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) && ! self::is_off( $post_type ) ) {
				$kept[] = $post_type;
			}
		}
		sort( $kept );
		return $kept;
	}

	/**
	 * Whether no post type keeps comments.
	 *
	 * @return bool
	 */
	public static function none_kept(): bool {
		return array() === self::kept_types();
	}

	/**
	 * Whether the settings turn comments off for anything at all.
	 *
	 * @return bool
	 */
	public static function any_off(): bool {
		$scope = Settings::effective()['scope'];
		return 'all' === $scope || array() !== self::list( $scope );
	}

	/**
	 * A stored list, or an empty list when the stored value is not one.
	 *
	 * @param mixed $value Stored value.
	 * @return string[]
	 */
	private static function list( $value ): array {
		return is_array( $value ) ? $value : array();
	}
}
