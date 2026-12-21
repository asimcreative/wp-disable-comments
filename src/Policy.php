<?php
/**
 * Decides what is disabled for the current settings.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free answers to "are comments off for X?".
 *
 * The hook classes ask the policy instead of reading settings directly, so
 * every rule is covered by unit tests in one place.
 */
final class Policy {

	/**
	 * Effective settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $settings Settings, as returned by Settings::from_storage() or Settings::resolve().
	 */
	public function __construct( array $settings ) {
		$this->settings = array_merge( Settings::defaults(), $settings );
	}

	/**
	 * Settings the policy was built from.
	 *
	 * @return array<string, mixed>
	 */
	public function settings() {
		return $this->settings;
	}

	/**
	 * Whether anything is disabled at all.
	 *
	 * @return bool
	 */
	public function is_active() {
		if ( Settings::MODE_EVERYWHERE === $this->settings['mode'] ) {
			return true;
		}
		return Settings::MODE_POST_TYPES === $this->settings['mode'] && array() !== $this->settings['post_types'];
	}

	/**
	 * Whether comments are disabled on the whole site.
	 *
	 * @return bool
	 */
	public function is_everywhere() {
		return Settings::MODE_EVERYWHERE === $this->settings['mode'];
	}

	/**
	 * Whether comments are disabled for a post type.
	 *
	 * @param string|null $post_type Post type key. Empty when unknown.
	 * @return bool
	 */
	public function is_disabled_for( $post_type ) {
		if ( $this->is_everywhere() ) {
			return true;
		}
		if ( Settings::MODE_POST_TYPES !== $this->settings['mode'] || ! is_string( $post_type ) || '' === $post_type ) {
			return false;
		}
		return in_array( $post_type, $this->settings['post_types'], true );
	}

	/**
	 * Which of the given post types have comments disabled.
	 *
	 * @param string[] $available Registered post type keys.
	 * @return string[]
	 */
	public function disabled_post_types( array $available ) {
		return array_values( array_filter( $available, array( $this, 'is_disabled_for' ) ) );
	}

	/**
	 * Whether existing comments on disabled post types are hidden on the front end.
	 *
	 * @return bool
	 */
	public function hides_existing() {
		return $this->is_active() && $this->settings['hide_existing'];
	}

	/**
	 * Whether lists of comments from the whole site (the Recent Comments
	 * widget and the Latest Comments block) leave out disabled post types.
	 * Everywhere mode removes these lists instead.
	 *
	 * @return bool
	 */
	public function filters_comment_lists() {
		return $this->hides_existing() && ! $this->is_everywhere();
	}

	/**
	 * Whether the /wp/v2/comments REST routes are removed. Only when comments
	 * are off everywhere; with some post types still open the routes are kept
	 * and filtered instead.
	 *
	 * @return bool
	 */
	public function removes_rest_routes() {
		return $this->is_everywhere() && $this->settings['remove_rest'];
	}

	/**
	 * Whether comment queries through the REST API exclude disabled post types.
	 *
	 * @return bool
	 */
	public function filters_rest_queries() {
		return $this->is_active() && ! $this->is_everywhere() && $this->settings['remove_rest'];
	}

	/**
	 * Whether comment feeds (site-wide and per post) are switched off.
	 *
	 * @return bool
	 */
	public function removes_feeds() {
		return $this->is_active() && $this->settings['remove_feeds'];
	}

	/**
	 * Whether the site-wide comments feed is switched off.
	 *
	 * @return bool
	 */
	public function removes_site_feed() {
		return $this->is_everywhere() && $this->settings['remove_feeds'];
	}

	/**
	 * Whether the site-wide comments feed is kept, but leaves out comments on
	 * disabled post types.
	 *
	 * @return bool
	 */
	public function filters_site_feed() {
		return $this->removes_feeds() && ! $this->is_everywhere();
	}

	/**
	 * Whether pingback and comment methods are removed from XML-RPC and the
	 * X-Pingback header is dropped.
	 *
	 * @return bool
	 */
	public function removes_xmlrpc() {
		return $this->is_everywhere() && $this->settings['remove_xmlrpc'];
	}

	/**
	 * Whether site-wide comment UI (menu, discussion screen, widgets, admin bar)
	 * is removed. Only when nothing can receive comments any more.
	 *
	 * @return bool
	 */
	public function removes_admin_ui() {
		return $this->is_everywhere();
	}
}
