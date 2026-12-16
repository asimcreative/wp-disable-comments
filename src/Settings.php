<?php
/**
 * Settings schema, defaults and sanitizer.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free settings handling, so it can be unit tested.
 *
 * Site settings live in the "wpdc_settings" option. On multisite the network
 * admin can store the same keys in the "wpdc_network_settings" site option and
 * tick "force" to apply them to every site.
 */
final class Settings {

	const OPTION         = 'wpdc_settings';
	const NETWORK_OPTION = 'wpdc_network_settings';

	const MODE_OFF        = 'off';
	const MODE_EVERYWHERE = 'everywhere';
	const MODE_POST_TYPES = 'post_types';

	/**
	 * Longest post type key WordPress accepts.
	 */
	const POST_TYPE_MAX_LENGTH = 20;

	/**
	 * Allowed modes.
	 *
	 * @return string[]
	 */
	public static function modes() {
		return array( self::MODE_OFF, self::MODE_EVERYWHERE, self::MODE_POST_TYPES );
	}

	/**
	 * Site defaults. Nothing is disabled until the mode is chosen.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'mode'          => self::MODE_OFF,
			'post_types'    => array(),
			'hide_existing' => true,
			'remove_rest'   => true,
			'remove_feeds'  => true,
			'remove_xmlrpc' => true,
		);
	}

	/**
	 * Network defaults: the site keys plus "force".
	 *
	 * @return array<string, mixed>
	 */
	public static function network_defaults() {
		return array_merge( self::defaults(), array( 'force' => false ) );
	}

	/**
	 * Sanitize a submitted form. Checkboxes that are missing are false.
	 *
	 * @param mixed         $input     Raw input.
	 * @param string[]|null $available Post types that may be chosen; null skips that check.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input, $available = null ) {
		if ( ! is_array( $input ) ) {
			return self::defaults();
		}

		$mode = isset( $input['mode'] ) && is_string( $input['mode'] ) ? $input['mode'] : '';

		return array(
			'mode'          => in_array( $mode, self::modes(), true ) ? $mode : self::MODE_OFF,
			'post_types'    => self::sanitize_post_types( isset( $input['post_types'] ) ? $input['post_types'] : array(), $available ),
			'hide_existing' => ! empty( $input['hide_existing'] ),
			'remove_rest'   => ! empty( $input['remove_rest'] ),
			'remove_feeds'  => ! empty( $input['remove_feeds'] ),
			'remove_xmlrpc' => ! empty( $input['remove_xmlrpc'] ),
		);
	}

	/**
	 * Sanitize the network form.
	 *
	 * @param mixed         $input     Raw input.
	 * @param string[]|null $available Post types that may be chosen; null skips that check.
	 * @return array<string, mixed>
	 */
	public static function sanitize_network( $input, $available = null ) {
		if ( ! is_array( $input ) ) {
			return self::network_defaults();
		}
		$clean          = self::sanitize( $input, $available );
		$clean['force'] = ! empty( $input['force'] );
		return $clean;
	}

	/**
	 * Merge a stored value over the defaults. Unlike sanitize(), a missing
	 * key keeps its default, so options saved by an older version still work.
	 *
	 * @param mixed $stored Stored option value.
	 * @return array<string, mixed>
	 */
	public static function from_storage( $stored ) {
		if ( ! is_array( $stored ) ) {
			return self::defaults();
		}
		return self::sanitize( array_merge( self::defaults(), $stored ) );
	}

	/**
	 * Network counterpart of from_storage().
	 *
	 * @param mixed $stored Stored site option value.
	 * @return array<string, mixed>
	 */
	public static function network_from_storage( $stored ) {
		if ( ! is_array( $stored ) ) {
			return self::network_defaults();
		}
		return self::sanitize_network( array_merge( self::network_defaults(), $stored ) );
	}

	/**
	 * Settings that apply to the current site: the network settings when the
	 * site is part of a network whose admin forces them, otherwise the site's own.
	 *
	 * @param mixed $site      Stored site option.
	 * @param mixed $network   Stored network option.
	 * @param bool  $multisite Whether this is a multisite install.
	 * @return array<string, mixed>
	 */
	public static function resolve( $site, $network, $multisite ) {
		if ( $multisite && self::is_forced( $network ) ) {
			$effective = self::network_from_storage( $network );
			unset( $effective['force'] );
			return $effective;
		}
		return self::from_storage( $site );
	}

	/**
	 * Whether the network settings override the site settings.
	 *
	 * @param mixed $network Stored network option.
	 * @return bool
	 */
	public static function is_forced( $network ) {
		return self::network_from_storage( $network )['force'];
	}

	/**
	 * Clean a list of post type keys: same rules as sanitize_key(), WordPress'
	 * 20 character limit, no duplicates, and optionally only known types.
	 *
	 * @param mixed         $value     Raw list.
	 * @param string[]|null $available Allowed keys, or null.
	 * @return string[]
	 */
	public static function sanitize_post_types( $value, $available = null ) {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,]+/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();
		foreach ( $value as $item ) {
			if ( ! is_string( $item ) ) {
				continue;
			}
			$key = preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $item ) );
			if ( '' === $key || strlen( $key ) > self::POST_TYPE_MAX_LENGTH ) {
				continue;
			}
			if ( null !== $available && ! in_array( $key, $available, true ) ) {
				continue;
			}
			$clean[ $key ] = $key;
		}

		return array_values( $clean );
	}
}
