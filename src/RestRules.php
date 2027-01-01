<?php
/**
 * REST API rules for comments.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free helpers for the REST API filters.
 */
final class RestRules {

	/**
	 * Route prefix of the core comments controller.
	 */
	const COMMENTS_ROUTE = '/wp/v2/comments';

	/**
	 * Whether a route belongs to the core comments endpoints.
	 *
	 * Matches "/wp/v2/comments" and "/wp/v2/comments/(?P<id>[\d]+)", but not
	 * an unrelated route that merely starts with the same letters.
	 *
	 * @param string $route Route pattern.
	 * @return bool
	 */
	public static function is_comment_route( $route ) {
		if ( ! is_string( $route ) ) {
			return false;
		}
		$route = '/' . ltrim( strtolower( $route ), '/' );
		return self::COMMENTS_ROUTE === $route || 0 === strpos( $route, self::COMMENTS_ROUTE . '/' );
	}

	/**
	 * Comment ID of a single comment route such as "/wp/v2/comments/12".
	 *
	 * @param string $route Request route.
	 * @return int 0 for any other route.
	 */
	public static function comment_id_from_route( $route ) {
		// Case-insensitive, as WordPress matches routes that way.
		$pattern = '#^' . self::COMMENTS_ROUTE . '/(\d+)/?$#i';
		return is_string( $route ) && preg_match( $pattern, $route, $match ) ? (int) $match[1] : 0;
	}

	/**
	 * Remove the comments routes from the "rest_endpoints" list.
	 *
	 * @param mixed $endpoints Route => handlers map.
	 * @return mixed
	 */
	public static function filter_endpoints( $endpoints ) {
		if ( ! is_array( $endpoints ) ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( self::is_comment_route( $route ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	/**
	 * Keep comments on disabled post types out of a REST comments query
	 * ("rest_comment_query" filter).
	 *
	 * WP_Comment_Query has no "post_type__not_in" argument, so the query is
	 * limited to the post types that are still open instead, through its
	 * "post_type" argument. A "post_type" already in the query is narrowed,
	 * never widened. When no post type is left the query matches nothing.
	 *
	 * @param array    $args      WP_Comment_Query arguments.
	 * @param string[] $disabled  Disabled post type keys.
	 * @param string[] $available Registered post type keys.
	 * @return array
	 */
	public static function exclude_post_types( array $args, array $disabled, array $available ) {
		if ( array() === $disabled ) {
			return $args;
		}

		$allowed = array_diff( $available, $disabled );
		if ( ! empty( $args['post_type'] ) ) {
			$requested = is_array( $args['post_type'] ) ? $args['post_type'] : explode( ',', (string) $args['post_type'] );
			if ( ! in_array( 'any', $requested, true ) ) {
				$allowed = array_intersect( $allowed, $requested );
			}
		}
		$allowed = array_values( array_unique( $allowed ) );

		if ( array() === $allowed ) {
			unset( $args['post_type'] );
			// "comment_ID IN (0)" matches no row.
			$args['comment__in'] = array( 0 );
			return $args;
		}

		$args['post_type'] = $allowed;
		return $args;
	}
}
