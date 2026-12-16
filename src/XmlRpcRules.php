<?php
/**
 * XML-RPC and pingback header rules.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free helpers for the XML-RPC filters.
 *
 * Only comment and pingback methods are removed. Publishing through XML-RPC
 * (the mobile apps, some editors) keeps working.
 */
final class XmlRpcRules {

	/**
	 * Pingback methods.
	 *
	 * @return string[]
	 */
	public static function pingback_methods() {
		return array(
			'pingback.ping',
			'pingback.extensions.getPingbacks',
		);
	}

	/**
	 * Comment methods of the WordPress XML-RPC API.
	 *
	 * @return string[]
	 */
	public static function comment_methods() {
		return array(
			'wp.getCommentCount',
			'wp.getComment',
			'wp.getComments',
			'wp.deleteComment',
			'wp.editComment',
			'wp.newComment',
			'wp.getCommentStatusList',
		);
	}

	/**
	 * Remove pingback and comment methods ("xmlrpc_methods" filter).
	 *
	 * @param mixed $methods Method name => callback map.
	 * @return mixed
	 */
	public static function filter_methods( $methods ) {
		if ( ! is_array( $methods ) ) {
			return $methods;
		}
		foreach ( array_merge( self::pingback_methods(), self::comment_methods() ) as $method ) {
			unset( $methods[ $method ] );
		}
		return $methods;
	}

	/**
	 * Drop the X-Pingback header ("wp_headers" filter). Header names are
	 * case-insensitive, so every spelling is removed.
	 *
	 * @param mixed $headers Header name => value map.
	 * @return mixed
	 */
	public static function filter_headers( $headers ) {
		if ( ! is_array( $headers ) ) {
			return $headers;
		}
		foreach ( array_keys( $headers ) as $name ) {
			if ( is_string( $name ) && 'x-pingback' === strtolower( $name ) ) {
				unset( $headers[ $name ] );
			}
		}
		return $headers;
	}
}
