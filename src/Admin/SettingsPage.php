<?php
/**
 * Settings → Disable Comments screen.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Admin;

use AsimSaleem\DisableComments\Plugin;
use AsimSaleem\DisableComments\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Site settings screen built on the Settings API.
 *
 * Saving goes through options.php: settings_fields() prints the nonce and
 * WordPress checks it plus the "manage_options" capability before calling
 * sanitize().
 */
final class SettingsPage {

	const SLUG  = 'wp-disable-comments';
	const GROUP = 'wpdc';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'Disable Comments', 'wp-disable-comments' ),
			__( 'Disable Comments', 'wp-disable-comments' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Admin script, only on this screen.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'settings_page_' . self::SLUG !== $hook_suffix ) {
			return;
		}
		self::enqueue_script();
	}

	/**
	 * Enqueue the shared admin script.
	 *
	 * @return void
	 */
	public static function enqueue_script() {
		wp_enqueue_script(
			'wpdc-admin',
			plugins_url( 'assets/admin.js', WPDC_FILE ),
			array(),
			WPDC_VERSION,
			true
		);
	}

	/**
	 * Register the option.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize callback. Known post types plus those already saved (a custom
	 * post type whose plugin is switched off for a moment) are accepted.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ) {
		$stored    = Settings::from_storage( get_option( Settings::OPTION, array() ) );
		$available = array_merge( array_keys( Fields::post_type_choices() ), $stored['post_types'] );
		return Settings::sanitize( $input, $available );
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$forced = Plugin::is_network_forced();

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'Disable Comments', 'wp-disable-comments' ) );

		if ( $forced ) {
			printf(
				'<div class="notice notice-info inline"><p>%s</p></div>',
				esc_html__( 'The network administrator manages these settings for every site in the network. They are shown read-only below.', 'wp-disable-comments' )
			);
			Fields::render( Settings::OPTION, Plugin::settings(), true );
		} else {
			echo '<form action="options.php" method="post">';
			settings_fields( self::GROUP );
			Fields::render( Settings::OPTION, Settings::from_storage( get_option( Settings::OPTION, array() ) ) );
			submit_button();
			echo '</form>';
		}

		PurgeTool::render( admin_url( 'options-general.php?page=' . self::SLUG ) );
		Fields::footer();
		echo '</div>';
	}
}
