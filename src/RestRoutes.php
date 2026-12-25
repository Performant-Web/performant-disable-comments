<?php
/**
 * Core's comments REST routes (SPEC §7 F6, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Error;
use WP_REST_Request;

/**
 * Removes /wp/v2/comments when no type keeps comments. When some do, comments on off posts are not listed,
 * not readable one by one, and can't be created. Editing and deleting stay (SPEC §6.7). Runtime only.
 */
final class RestRoutes {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'rest_endpoints', array( self::class, 'remove_routes' ) );
		add_filter( 'rest_comment_query', array( self::class, 'limit_query' ) );
		add_filter( 'rest_request_before_callbacks', array( self::class, 'hide_single' ), 10, 3 );
		add_filter( 'rest_pre_insert_comment', array( self::class, 'refuse_insert' ), 10, 2 );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_filter( 'rest_endpoints', array( self::class, 'remove_routes' ) );
		remove_filter( 'rest_comment_query', array( self::class, 'limit_query' ) );
		remove_filter( 'rest_request_before_callbacks', array( self::class, 'hide_single' ), 10 );
		remove_filter( 'rest_pre_insert_comment', array( self::class, 'refuse_insert' ), 10 );
	}

	/**
	 * Drop the comments routes when no type keeps comments.
	 *
	 * @param array<string, mixed> $endpoints Registered routes.
	 * @return array<string, mixed>
	 */
	public static function remove_routes( $endpoints ) {
		if ( ! Scope::none_kept() ) {
			return $endpoints;
		}
		unset( $endpoints['/wp/v2/comments'], $endpoints['/wp/v2/comments/(?P<id>[\d]+)'] );
		return $endpoints;
	}

	/**
	 * List only comments on posts of kept types.
	 *
	 * @param array<string, mixed> $args WP_Comment_Query args.
	 * @return array<string, mixed>
	 */
	public static function limit_query( $args ) {
		if ( ! Scope::any_off() ) {
			return $args;
		}
		$kept = Scope::kept_types();
		if ( array() === $kept ) {
			$args['comment__in'] = array( 0 );
			return $args;
		}
		$args['post_type'] = $kept;
		return $args;
	}

	/**
	 * Answer a read of one comment on an off post as a missing comment.
	 *
	 * @param mixed           $response Response so far.
	 * @param array<mixed>    $handler  Matched handler.
	 * @param WP_REST_Request $request  The request.
	 * @return mixed
	 */
	public static function hide_single( $response, $handler, $request ) {
		unset( $handler );
		if ( ! in_array( $request->get_method(), array( 'GET', 'HEAD' ), true ) ) {
			return $response;
		}
		if ( ! preg_match( '#^/wp/v2/comments/(\d+)$#', $request->get_route(), $m ) ) {
			return $response;
		}
		$comment = get_comment( (int) $m[1] );
		if ( $comment && Scope::is_post_off( (int) $comment->comment_post_ID ) ) {
			return new WP_Error( 'rest_comment_invalid_id', __( 'Invalid comment ID.', 'performant-disable-comments' ), array( 'status' => 404 ) );
		}
		return $response;
	}

	/**
	 * Refuse a new comment on an off post, even from a moderator.
	 *
	 * @param array<string, mixed>|WP_Error $prepared Prepared comment data.
	 * @param WP_REST_Request               $request  The request.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function refuse_insert( $prepared, $request ) {
		unset( $request );
		if ( is_array( $prepared ) && ! empty( $prepared['comment_post_ID'] ) && Scope::is_post_off( (int) $prepared['comment_post_ID'] ) ) {
			return new WP_Error( 'rest_comment_closed', __( 'Sorry, comments are closed for this item.', 'performant-disable-comments' ), array( 'status' => 403 ) );
		}
		return $prepared;
	}
}
