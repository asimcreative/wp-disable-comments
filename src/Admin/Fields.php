<?php
/**
 * Shared form fields for the site and network settings screens.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Admin;

use AsimSaleem\DisableComments\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the settings table used on both screens.
 */
final class Fields {

	/**
	 * Post types offered on the settings screens: every public type,
	 * label => key.
	 *
	 * @return array<string, string> Key => label.
	 */
	public static function post_type_choices() {
		$choices = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $key => $object ) {
			$label           = isset( $object->labels->name ) ? $object->labels->name : $key;
			$choices[ $key ] = $label;
		}

		/**
		 * Filter the post types offered on the settings screens.
		 *
		 * @param array<string, string> $choices Post type key => label.
		 */
		return (array) apply_filters( 'wpdc_post_type_choices', $choices );
	}

	/**
	 * Print the settings rows.
	 *
	 * @param string               $name     Option name used as the input name prefix.
	 * @param array<string, mixed> $settings Current values.
	 * @param bool                 $disabled Render read-only.
	 * @return void
	 */
	public static function render( $name, array $settings, $disabled = false ) {
		$choices  = self::post_type_choices();
		$disabled = $disabled ? ' disabled' : '';

		echo '<table class="form-table" role="presentation"><tbody>';

		// Mode.
		echo '<tr><th scope="row">' . esc_html__( 'Disable comments', 'wp-disable-comments' ) . '</th><td><fieldset class="wpdc-mode">';
		printf( '<legend class="screen-reader-text">%s</legend>', esc_html__( 'Disable comments', 'wp-disable-comments' ) );
		$modes = array(
			Settings::MODE_OFF        => array(
				__( 'Off', 'wp-disable-comments' ),
				__( 'Comments work as normal.', 'wp-disable-comments' ),
			),
			Settings::MODE_EVERYWHERE => array(
				__( 'Everywhere', 'wp-disable-comments' ),
				__( 'Closes comments and pingbacks on all content and removes the Comments menu, Discussion settings, widgets, admin bar item and, if chosen below, the REST endpoints, comment feeds and XML-RPC pingback methods.', 'wp-disable-comments' ),
			),
			Settings::MODE_POST_TYPES => array(
				__( 'Only on selected post types', 'wp-disable-comments' ),
				__( 'Closes comments on the post types ticked below. The Comments menu stays for the others.', 'wp-disable-comments' ),
			),
		);
		foreach ( $modes as $value => $text ) {
			printf(
				'<p><label><input type="radio" name="%1$s[mode]" value="%2$s" %3$s%4$s /> <strong>%5$s</strong></label><br /><span class="description">%6$s</span></p>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( $settings['mode'], $value, false ),
				esc_attr( $disabled ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</fieldset></td></tr>';

		// Post types.
		echo '<tr class="wpdc-post-types-row"><th scope="row">' . esc_html__( 'Post types', 'wp-disable-comments' ) . '</th><td><fieldset>';
		printf( '<legend class="screen-reader-text">%s</legend>', esc_html__( 'Post types', 'wp-disable-comments' ) );
		foreach ( $choices as $key => $label ) {
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="%1$s[post_types][]" value="%2$s" %3$s%4$s /> %5$s <code>%2$s</code></label>',
				esc_attr( $name ),
				esc_attr( $key ),
				checked( in_array( $key, $settings['post_types'], true ), true, false ),
				esc_attr( $disabled ),
				esc_html( $label )
			);
		}
		$unknown = array_diff( $settings['post_types'], array_keys( $choices ) );
		foreach ( $unknown as $key ) {
			// Keep types that are not registered right now (a deactivated plugin's CPT).
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="%1$s[post_types][]" value="%2$s" checked%3$s /> <code>%2$s</code> <em>%4$s</em></label>',
				esc_attr( $name ),
				esc_attr( $key ),
				esc_attr( $disabled ),
				esc_html__( '(not registered at the moment)', 'wp-disable-comments' )
			);
		}
		printf( '<p class="description">%s</p>', esc_html__( 'Used when "Only on selected post types" is chosen.', 'wp-disable-comments' ) );
		echo '</fieldset></td></tr>';

		// Options.
		$options = array(
			'hide_existing' => array(
				__( 'Hide existing comments', 'wp-disable-comments' ),
				__( 'Hide comments that were already approved, on disabled post types. They stay in the database.', 'wp-disable-comments' ),
			),
			'remove_feeds'  => array(
				__( 'Remove comment feeds', 'wp-disable-comments' ),
				__( 'Drop the comment feed links and redirect comment feed URLs to the post (or the home page for the site-wide feed).', 'wp-disable-comments' ),
			),
			'remove_rest'   => array(
				__( 'Remove REST endpoints', 'wp-disable-comments' ),
				__( 'Everywhere: remove /wp/v2/comments. Selected post types: hide their comments from it.', 'wp-disable-comments' ),
			),
			'remove_xmlrpc' => array(
				__( 'Disable XML-RPC pingbacks', 'wp-disable-comments' ),
				__( 'Everywhere only: remove pingback and comment methods from XML-RPC, the X-Pingback header and outgoing pingbacks. Publishing through XML-RPC keeps working.', 'wp-disable-comments' ),
			),
		);
		echo '<tr><th scope="row">' . esc_html__( 'Also', 'wp-disable-comments' ) . '</th><td><fieldset>';
		printf( '<legend class="screen-reader-text">%s</legend>', esc_html__( 'Also', 'wp-disable-comments' ) );
		foreach ( $options as $key => $text ) {
			printf(
				'<p><label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s%4$s /> %5$s</label><br /><span class="description">%6$s</span></p>',
				esc_attr( $name ),
				esc_attr( $key ),
				checked( ! empty( $settings[ $key ] ), true, false ),
				esc_attr( $disabled ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</fieldset></td></tr>';

		echo '</tbody></table>';
	}

	/**
	 * Credit line.
	 *
	 * @return void
	 */
	public static function footer() {
		printf(
			'<p class="wpdc-footer" style="margin-top:2em;color:#646970;">%s</p>',
			wp_kses(
				sprintf(
					/* translators: %s: author link. */
					__( 'Developed by %s', 'wp-disable-comments' ),
					'<a href="https://www.asimsaleem.dev" target="_blank" rel="noopener noreferrer">Asim Saleem</a>'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);
	}
}
