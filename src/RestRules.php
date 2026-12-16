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
	 * Exclude disabled post types from a REST comments query
	 * ("rest_comment_query" filter), keeping any exclusions already present.
	 *
	 * @param array    $args     WP_Comment_Query arguments.
	 * @param string[] $disabled Disabled post type keys.
	 * @return array
	 */
	public static function exclude_post_types( array $args, array $disabled ) {
		if ( array() === $disabled ) {
			return $args;
		}
		$existing = array();
		if ( isset( $args['post_type__not_in'] ) ) {
			$existing = (array) $args['post_type__not_in'];
		}
		$args['post_type__not_in'] = array_values( array_unique( array_merge( $existing, $disabled ) ) );
		return $args;
	}
}
