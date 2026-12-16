<?php
/**
 * Removes comment screens and widgets from the dashboard.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Admin;

use AsimSaleem\DisableComments\AdminBarNodes;
use AsimSaleem\DisableComments\Policy;

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI cleanup when comments are disabled everywhere.
 */
final class AdminCleanup {

	/**
	 * Policy.
	 *
	 * @var Policy
	 */
	private $policy;

	/**
	 * Whether the network admin forces the settings on every site.
	 *
	 * @var bool
	 */
	private $network_forced;

	/**
	 * Constructor.
	 *
	 * @param Policy $policy         Policy.
	 * @param bool   $network_forced Whether the network admin forces the settings.
	 */
	public function __construct( Policy $policy, $network_forced = false ) {
		$this->policy         = $policy;
		$this->network_forced = (bool) $network_forced;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! $this->policy->removes_admin_ui() ) {
			return;
		}

		// The admin bar shows on the front end too.
		add_action( 'admin_bar_menu', array( $this, 'clean_admin_bar' ), 999 );

		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( $this, 'remove_menus' ), 999 );
		add_action( 'admin_init', array( $this, 'redirect_screens' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'remove_dashboard_widgets' ) );
		add_filter( 'dashboard_recent_comments_query_args', array( $this, 'empty_recent_comments' ) );
		add_action( 'load-index.php', array( $this, 'hide_glance_count' ) );
	}

	/**
	 * Remove Comments and Settings → Discussion from the menu.
	 *
	 * @return void
	 */
	public function remove_menus() {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	/**
	 * Screens that only manage comments.
	 *
	 * @return string[]
	 */
	public static function comment_screens() {
		return array( 'edit-comments.php', 'comment.php', 'options-discussion.php' );
	}

	/**
	 * Send direct visits to comment screens back to the dashboard.
	 *
	 * @return void
	 */
	public function redirect_screens() {
		global $pagenow;

		if ( wp_doing_ajax() || ! is_string( $pagenow ) ) {
			return;
		}

		/**
		 * Filter the admin screens that redirect to the dashboard.
		 *
		 * @param string[] $screens File names such as "edit-comments.php".
		 */
		$screens = (array) apply_filters( 'wpdc_redirect_admin_screens', self::comment_screens() );

		if ( in_array( $pagenow, $screens, true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Remove the Recent Comments dashboard widget (still registered by some
	 * setups) and the comment list in the Activity widget.
	 *
	 * @return void
	 */
	public function remove_dashboard_widgets() {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	/**
	 * Make the Activity widget's comment query return nothing, so its
	 * "Recent Comments" list is not printed.
	 *
	 * @param array $args Comment query arguments.
	 * @return array
	 */
	public function empty_recent_comments( $args ) {
		$args                = is_array( $args ) ? $args : array();
		$args['comment__in'] = array( 0 );
		return $args;
	}

	/**
	 * Hide the comment count in "At a Glance" on the dashboard only.
	 *
	 * @return void
	 */
	public function hide_glance_count() {
		add_filter( 'wp_count_comments', array( $this, 'zero_counts' ) );
	}

	/**
	 * Zero comment counts.
	 *
	 * @return object
	 */
	public function zero_counts() {
		return (object) array(
			'approved'       => 0,
			'moderated'      => 0,
			'spam'           => 0,
			'trash'          => 0,
			'post-trashed'   => 0,
			'total_comments' => 0,
			'all'            => 0,
		);
	}

	/**
	 * Remove the comments bubble and "Manage Comments" items.
	 *
	 * @param \WP_Admin_Bar $admin_bar Admin bar.
	 * @return void
	 */
	public function clean_admin_bar( $admin_bar ) {
		$nodes = $admin_bar->get_nodes();
		if ( ! is_array( $nodes ) ) {
			return;
		}
		foreach ( AdminBarNodes::to_remove( array_keys( $nodes ), get_current_blog_id(), $this->network_forced ) as $id ) {
			$admin_bar->remove_node( $id );
		}
	}
}
