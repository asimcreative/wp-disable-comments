<?php
/**
 * Network Admin → Settings → Disable Comments screen.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Admin;

use AsimSaleem\DisableComments\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Network settings for a network-activated plugin.
 *
 * The Settings API does not work in the network admin, so the form posts to
 * edit.php?action=wpdc_network, which checks the nonce and the
 * "manage_network_options" capability before saving the site option.
 */
final class NetworkSettingsPage {

	const SLUG   = 'wp-disable-comments-network';
	const ACTION = 'wpdc_network';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'network_admin_menu', array( $this, 'add_page' ) );
		add_action( 'network_admin_edit_' . self::ACTION, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the page under Settings in the network admin.
	 *
	 * @return void
	 */
	public function add_page() {
		add_submenu_page(
			'settings.php',
			__( 'Disable Comments', 'wp-disable-comments' ),
			__( 'Disable Comments', 'wp-disable-comments' ),
			'manage_network_options',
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
		if ( 'settings_page_' . self::SLUG === $hook_suffix ) {
			SettingsPage::enqueue_script();
		}
	}

	/**
	 * Save the network settings.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-disable-comments' ), 403 );
		}
		check_admin_referer( self::ACTION );

		// Sanitized field by field in Settings::sanitize_network().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input = isset( $_POST[ Settings::NETWORK_OPTION ] ) ? wp_unslash( $_POST[ Settings::NETWORK_OPTION ] ) : array();
		$input = is_array( $input ) ? $input : array();

		// Sub-sites can register post types the main site does not know, so
		// extra keys can be typed in.
		$extra = isset( $_POST['wpdc_extra_post_types'] ) ? sanitize_text_field( wp_unslash( $_POST['wpdc_extra_post_types'] ) ) : '';
		$types = isset( $input['post_types'] ) ? (array) $input['post_types'] : array();

		$input['post_types'] = array_merge( Settings::sanitize_post_types( $types ), Settings::sanitize_post_types( $extra ) );

		update_site_option( Settings::NETWORK_OPTION, Settings::sanitize_network( $input ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'updated' => 'true',
				),
				network_admin_url( 'settings.php' )
			)
		);
		exit;
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}

		$settings = Settings::network_from_storage( get_site_option( Settings::NETWORK_OPTION, array() ) );
		$known    = array_keys( Fields::post_type_choices() );
		$extra    = array_diff( $settings['post_types'], $known );

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'Disable Comments: network settings', 'wp-disable-comments' ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag set by our own redirect.
		if ( isset( $_GET['updated'] ) ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Settings saved.', 'wp-disable-comments' ) );
		}

		printf(
			'<p>%s</p>',
			esc_html__( 'With "Apply to every site" ticked, these settings replace each site\'s own settings and site administrators can no longer change them. Otherwise every site keeps its own settings under Settings → Disable Comments.', 'wp-disable-comments' )
		);

		echo '<form method="post" action="' . esc_url( network_admin_url( 'edit.php?action=' . self::ACTION ) ) . '">';
		wp_nonce_field( self::ACTION );

		echo '<table class="form-table" role="presentation"><tbody>';
		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s[force]" value="1" %3$s /> %4$s</label></td></tr>',
			esc_html__( 'Network control', 'wp-disable-comments' ),
			esc_attr( Settings::NETWORK_OPTION ),
			checked( $settings['force'], true, false ),
			esc_html__( 'Apply to every site in the network', 'wp-disable-comments' )
		);
		echo '</tbody></table>';

		$shown               = $settings;
		$shown['post_types'] = array_values( array_intersect( $settings['post_types'], $known ) );
		Fields::render( Settings::NETWORK_OPTION, $shown );

		echo '<table class="form-table" role="presentation"><tbody>';
		printf(
			'<tr><th scope="row"><label for="wpdc-extra-post-types">%1$s</label></th><td><input type="text" id="wpdc-extra-post-types" name="wpdc_extra_post_types" class="regular-text code" value="%2$s" /><p class="description">%3$s</p></td></tr>',
			esc_html__( 'Other post types', 'wp-disable-comments' ),
			esc_attr( implode( ', ', $extra ) ),
			esc_html__( 'Comma separated keys of post types that only exist on some sites, for example product, event.', 'wp-disable-comments' )
		);
		echo '</tbody></table>';

		submit_button();
		echo '</form>';

		Fields::footer();
		echo '</div>';
	}
}
