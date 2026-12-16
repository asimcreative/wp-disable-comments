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
