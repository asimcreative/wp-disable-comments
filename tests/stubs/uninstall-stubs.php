<?php
/**
 * Minimal WordPress function stubs for the uninstall test.
 *
 * @package AsimSaleem\DisableComments
 */

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return ! empty( $GLOBALS['wpdc_test_multisite'] );
	}
}

if ( ! function_exists( 'get_sites' ) ) {
	function get_sites( $args = array() ) {
		$GLOBALS['wpdc_test_get_sites_args'] = $args;
		return array( 1, '2', 7 );
	}
}

if ( ! function_exists( 'switch_to_blog' ) ) {
	function switch_to_blog( $id ) {
		$GLOBALS['wpdc_test_blog'] = $id;
		return true;
	}
}

if ( ! function_exists( 'restore_current_blog' ) ) {
	function restore_current_blog() {
		$GLOBALS['wpdc_test_blog'] = 0;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $option ) {
		$blog = isset( $GLOBALS['wpdc_test_blog'] ) ? $GLOBALS['wpdc_test_blog'] : 0;
		$GLOBALS['wpdc_test_deleted'][] = $blog . ':' . $option;
		return true;
	}
}

if ( ! function_exists( 'delete_site_option' ) ) {
	function delete_site_option( $option ) {
		$GLOBALS['wpdc_test_deleted'][] = 'network:' . $option;
		return true;
	}
}
