<?php
/**
 * Uninstall: remove the plugin's settings.
 *
 * Comments are never touched here. Comments that were hidden while the plugin
 * was active show up again; comments deleted with the bulk delete tool are
 * gone for good.
 *
 * @package AsimSaleem\DisableComments
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$wpdc_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wpdc_site_ids as $wpdc_site_id ) {
		switch_to_blog( (int) $wpdc_site_id );
		delete_option( 'wpdc_settings' );
		restore_current_blog();
	}
	delete_site_option( 'wpdc_network_settings' );
} else {
	delete_option( 'wpdc_settings' );
}
