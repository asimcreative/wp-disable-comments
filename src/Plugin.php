<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

use AsimSaleem\DisableComments\Admin\AdminCleanup;
use AsimSaleem\DisableComments\Admin\NetworkSettingsPage;
use AsimSaleem\DisableComments\Admin\PurgeTool;
use AsimSaleem\DisableComments\Admin\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		$policy = new Policy( self::settings() );

		( new Comments( $policy ) )->register();
		( new Rest( $policy ) )->register();
		( new Pingbacks( $policy ) )->register();
		( new Feeds( $policy ) )->register();
		( new Widgets( $policy ) )->register();
		( new AdminCleanup( $policy, self::is_network_forced() ) )->register();

		if ( is_admin() ) {
			( new SettingsPage() )->register();
			( new PurgeTool() )->register();
			add_filter( 'plugin_action_links_' . plugin_basename( WPDC_FILE ), array( __CLASS__, 'action_links' ) );

			if ( self::is_network_active() ) {
				( new NetworkSettingsPage() )->register();
				add_filter( 'network_admin_plugin_action_links_' . plugin_basename( WPDC_FILE ), array( __CLASS__, 'network_action_links' ) );
			}
		}
	}

	/**
	 * Whether the plugin is network activated on a multisite install.
	 *
	 * @return bool
	 */
	public static function is_network_active() {
		if ( ! is_multisite() ) {
			return false;
		}
		$plugins = get_site_option( 'active_sitewide_plugins', array() );
		return is_array( $plugins ) && isset( $plugins[ plugin_basename( WPDC_FILE ) ] );
	}

	/**
	 * Add a "Settings" link on the network Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function network_action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( network_admin_url( 'settings.php?page=' . NetworkSettingsPage::SLUG ) ),
				esc_html__( 'Settings', 'wp-disable-comments' )
			)
		);
		return $links;
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . SettingsPage::SLUG ) ),
				esc_html__( 'Settings', 'wp-disable-comments' )
			)
		);
		return $links;
	}

	/**
	 * Effective settings for the current site, after the "wpdc_settings" filter.
	 *
	 * Network settings only count while the plugin is network activated, so a
	 * leftover "force" flag cannot override a site that activated it alone.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		$network_active = self::is_network_active();
		$settings       = Settings::resolve(
			get_option( Settings::OPTION, array() ),
			$network_active ? get_site_option( Settings::NETWORK_OPTION, array() ) : array(),
			$network_active
		);

		/**
		 * Filter the effective settings. Values are sanitized again afterwards.
		 *
		 * @param array<string, mixed> $settings Settings.
		 */
		$filtered = apply_filters( 'wpdc_settings', $settings );

		return Settings::from_storage( is_array( $filtered ) ? $filtered : $settings );
	}

	/**
	 * Whether the network admin forces the network settings on every site.
	 *
	 * @return bool
	 */
	public static function is_network_forced() {
		return self::is_network_active() && Settings::is_forced( get_site_option( Settings::NETWORK_OPTION, array() ) );
	}

	/**
	 * Whether comments are disabled for a post type, after the
	 * "wpdc_disabled_for_post_type" filter.
	 *
	 * @param Policy      $policy    Policy.
	 * @param string|null $post_type Post type key, or null when unknown.
	 * @return bool
	 */
	public static function disabled_for( Policy $policy, $post_type ) {
		/**
		 * Filter whether comments are disabled for a post type.
		 *
		 * @param bool        $disabled  Decision from the settings.
		 * @param string|null $post_type Post type key, or null when unknown.
		 */
		return (bool) apply_filters( 'wpdc_disabled_for_post_type', $policy->is_disabled_for( $post_type ), $post_type );
	}

	/**
	 * Registered post types with comments disabled.
	 *
	 * @param Policy   $policy    Policy.
	 * @param string[] $available Registered post type keys.
	 * @return string[]
	 */
	public static function disabled_post_types( Policy $policy, array $available ) {
		$disabled = array();
		foreach ( $available as $post_type ) {
			if ( self::disabled_for( $policy, $post_type ) ) {
				$disabled[] = $post_type;
			}
		}
		return $disabled;
	}

	/**
	 * Whether comments are disabled for a post.
	 *
	 * @param Policy            $policy Policy.
	 * @param int|\WP_Post|null $post   Post, ID or null for the current post.
	 * @return bool
	 */
	public static function disabled_for_post( Policy $policy, $post = null ) {
		$post = get_post( $post );
		return self::disabled_for( $policy, $post ? $post->post_type : null );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'wp-disable-comments', false, dirname( plugin_basename( WPDC_FILE ) ) . '/languages' );
	}
}
