<?php
/**
 * Minimal WordPress function stubs for tests of the hook classes.
 *
 * @package AsimSaleem\DisableComments
 */

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
		$GLOBALS['wpdc_test_filters'][ $hook ] = $callback;
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		return add_filter( $hook, $callback, $priority, $args );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		return $value;
	}
}

if ( ! function_exists( 'get_post_types' ) ) {
	function get_post_types() {
		return array(
			'post'    => 'post',
			'page'    => 'page',
			'product' => 'product',
		);
	}
}
