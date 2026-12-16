<?php
/**
 * Plugin Name:       WP Disable Comments
 * Plugin URI:        https://github.com/asimcreative/wp-disable-comments
 * Description:       Disable comments site-wide or per post type. Removes the comment UI, admin menu, dashboard and sidebar widgets, comment blocks, REST endpoints, comment feeds and XML-RPC pingbacks. Includes a bulk delete tool and multisite network settings.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Muhammad Asim Saleem
 * Author URI:        https://www.asimsaleem.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-disable-comments
 * Domain Path:       /languages
 *
 * @package AsimSaleem\DisableComments
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WPDC_VERSION' ) ) {
	return;
}

define( 'WPDC_VERSION', '1.0.0' );
define( 'WPDC_FILE', __FILE__ );
define( 'WPDC_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\DisableComments\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WPDC_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\DisableComments\Plugin::class, 'boot' ) );
