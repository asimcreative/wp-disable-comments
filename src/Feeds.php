<?php
/**
 * Comment feeds.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Removes comment feed links and redirects comment feed requests.
 */
final class Feeds {

	/**
	 * Policy.
	 *
	 * @var Policy
	 */
	private $policy;

	/**
	 * Constructor.
	 *
	 * @param Policy $policy Policy.
	 */
	public function __construct( Policy $policy ) {
		$this->policy = $policy;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! $this->policy->removes_feeds() ) {
			return;
		}

		if ( $this->policy->removes_site_feed() ) {
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
		}
		if ( $this->policy->filters_site_feed() ) {
			add_filter( 'comment_feed_where', array( $this, 'filter_feed_where' ), 10, 2 );
		}
		add_filter( 'feed_links_extra_show_post_comments_feed', array( $this, 'show_post_feed_link' ) );
		add_action( 'template_redirect', array( $this, 'redirect_feed' ), 1 );
	}

	/**
	 * Hide the "Post title Comments Feed" <link> on disabled post types.
	 *
	 * @param bool $show Whether to show the link.
	 * @return bool
	 */
	public function show_post_feed_link( $show ) {
		return $show && ! Plugin::disabled_for_post( $this->policy, get_queried_object_id() );
	}

	/**
	 * Leave comments on disabled post types out of the site-wide comments feed.
	 *
	 * The comment query of a single post's feed does not join the posts table
	 * and is handled by redirect_feed().
	 *
	 * @param string    $where WHERE clause of the comments query.
	 * @param \WP_Query $query Query the feed belongs to.
	 * @return string
	 */
	public function filter_feed_where( $where, $query ) {
		global $wpdb;

		if ( $query->is_singular ) {
			return $where;
		}

		$disabled = Plugin::disabled_post_types( $this->policy, array_values( get_post_types() ) );
		$clause   = FeedRules::exclude_clause( $wpdb->posts, $disabled );
		if ( '' === $clause ) {
			return $where;
		}

		// The clause holds only the table name and one placeholder per post type.
		return $where . $wpdb->prepare( $clause, $disabled ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Send comment feed requests to the matching HTML page with a 301.
	 *
	 * @return void
	 */
	public function redirect_feed() {
		if ( ! is_comment_feed() ) {
			return;
		}

		$singular = is_singular();
		$post_id  = $singular ? get_queried_object_id() : 0;
		$target   = FeedRules::redirect_target(
			$singular,
			$singular && Plugin::disabled_for_post( $this->policy, $post_id ),
			$this->policy->removes_site_feed(),
			$singular ? (string) get_permalink( $post_id ) : '',
			home_url( '/' )
		);

		if ( null !== $target ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
}
