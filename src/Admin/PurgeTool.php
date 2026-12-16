<?php
/**
 * Bulk delete form and handler.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Admin;

use AsimSaleem\DisableComments\Purge;
use AsimSaleem\DisableComments\PurgeRunner;

defined( 'ABSPATH' ) || exit;

/**
 * "Delete comments" box on the settings screen.
 *
 * The form posts to admin-post.php. The handler checks the capability, the
 * nonce and the typed confirmation before anything is deleted; the browser
 * also asks for a final confirmation.
 */
final class PurgeTool {

	const ACTION = 'wpdc_purge';

	/**
	 * Capability needed to delete comments in bulk.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Print the box.
	 *
	 * @param string $return_url Screen to come back to.
	 * @return void
	 */
	public static function render( $return_url ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		// Counted with the same conditions as the delete, so the numbers shown are the rows removed.
		$spam  = PurgeRunner::count( Purge::SCOPE_SPAM );
		$total = PurgeRunner::count( Purge::SCOPE_ALL );

		self::render_notice();

		echo '<hr />';
		printf( '<h2>%s</h2>', esc_html__( 'Delete comments', 'wp-disable-comments' ) );
		printf(
			'<p>%s</p>',
			esc_html__( 'Permanently remove comments from the database. This cannot be undone, so take a backup first. Disabling comments above does not delete anything; this tool is optional.', 'wp-disable-comments' )
		);
		printf(
			'<p>%s</p>',
			esc_html__( 'Only comments, pingbacks, trackbacks and product reviews are deleted. Records other plugins keep in the comments table, such as WooCommerce order notes, are left alone and are not included in the numbers below.', 'wp-disable-comments' )
		);

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wpdc-purge">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		echo '<input type="hidden" name="return" value="' . esc_url( $return_url ) . '" />';
		wp_nonce_field( self::ACTION );

		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row">' . esc_html__( 'What to delete', 'wp-disable-comments' ) . '</th><td><fieldset>';
		printf( '<legend class="screen-reader-text">%s</legend>', esc_html__( 'What to delete', 'wp-disable-comments' ) );

		$scopes = array(
			Purge::SCOPE_SPAM       => sprintf(
				/* translators: %s: number of spam comments. */
				__( 'Spam comments only (%s)', 'wp-disable-comments' ),
				number_format_i18n( $spam )
			),
			Purge::SCOPE_ALL        => sprintf(
				/* translators: %s: number of comments, including spam and trash. */
				__( 'All comments, including spam and trash (%s)', 'wp-disable-comments' ),
				number_format_i18n( $total )
			),
			Purge::SCOPE_POST_TYPES => __( 'All comments on these post types:', 'wp-disable-comments' ),
		);
		foreach ( $scopes as $value => $label ) {
			printf(
				'<p><label><input type="radio" name="scope" value="%1$s" %2$s /> %3$s</label></p>',
				esc_attr( $value ),
				checked( Purge::SCOPE_SPAM, $value, false ),
				esc_html( $label )
			);
		}
		echo '<div class="wpdc-purge-types" style="margin-left:24px;">';
		foreach ( Fields::post_type_choices() as $key => $label ) {
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="post_types[]" value="%1$s" /> %2$s <code>%1$s</code></label>',
				esc_attr( $key ),
				esc_html( $label )
			);
		}
		echo '</div></fieldset></td></tr>';

		printf(
			'<tr><th scope="row"><label for="wpdc-confirm">%1$s</label></th><td><input type="text" id="wpdc-confirm" name="confirm" class="regular-text" autocomplete="off" spellcheck="false" aria-describedby="wpdc-confirm-help" /><p class="description" id="wpdc-confirm-help">%2$s</p></td></tr>',
			esc_html__( 'Confirm', 'wp-disable-comments' ),
			sprintf(
				/* translators: %s: the word to type, "DELETE". */
				esc_html__( 'Type %s in capital letters to confirm.', 'wp-disable-comments' ),
				'<code>' . esc_html( Purge::CONFIRMATION ) . '</code>'
			)
		);
		echo '</tbody></table>';

		printf(
			'<p><button type="submit" class="button button-secondary wpdc-purge-submit" data-confirm="%1$s" style="color:#b32d2e;border-color:#b32d2e;">%2$s</button></p>',
			esc_attr__( 'Permanently delete the selected comments? This cannot be undone.', 'wp-disable-comments' ),
			esc_html__( 'Delete comments permanently', 'wp-disable-comments' )
		);
		echo '</form>';
	}

	/**
	 * Result notice after a redirect from handle().
	 *
	 * @return void
	 */
	private static function render_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only values set by our own redirect.
		if ( isset( $_GET['wpdc_purged'] ) ) {
			$count = absint( wp_unslash( $_GET['wpdc_purged'] ) );
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: number of deleted comments. */
						_n( '%s comment was deleted.', '%s comments were deleted.', $count, 'wp-disable-comments' ),
						number_format_i18n( $count )
					)
				)
			);
		}

		if ( isset( $_GET['wpdc_purge_error'] ) ) {
			$messages = self::error_messages();
			$code     = sanitize_key( wp_unslash( $_GET['wpdc_purge_error'] ) );
			if ( isset( $messages[ $code ] ) ) {
				printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $messages[ $code ] ) );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Messages for Purge::validate() error codes.
	 *
	 * @return array<string, string>
	 */
	public static function error_messages() {
		return array(
			'scope'        => __( 'Choose what to delete.', 'wp-disable-comments' ),
			'post_types'   => __( 'Tick at least one post type.', 'wp-disable-comments' ),
			'confirmation' => sprintf(
				/* translators: %s: the word to type, "DELETE". */
				__( 'Nothing was deleted. Type %s to confirm.', 'wp-disable-comments' ),
				Purge::CONFIRMATION
			),
		);
	}

	/**
	 * Handle the form (admin-post).
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-disable-comments' ), 403 );
		}
		check_admin_referer( self::ACTION );

		$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : '';
		$return = wp_validate_redirect( $return, admin_url( 'options-general.php?page=' . SettingsPage::SLUG ) );

		$input = array(
			'scope'      => isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : '',
			'post_types' => isset( $_POST['post_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['post_types'] ) ) : array(),
			'confirm'    => isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : '',
		);

		$request = Purge::validate( $input, array_keys( Fields::post_type_choices() ) );
		if ( ! $request['valid'] ) {
			wp_safe_redirect( add_query_arg( 'wpdc_purge_error', $request['error'], $return ) );
			exit;
		}

		$deleted = PurgeRunner::run( $request['scope'], $request['post_types'] );

		wp_safe_redirect( add_query_arg( 'wpdc_purged', $deleted, $return ) );
		exit;
	}
}
