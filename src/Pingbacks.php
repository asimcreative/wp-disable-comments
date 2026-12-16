<?php
/**
 * XML-RPC pingbacks and the X-Pingback header.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Switches off pingbacks in both directions when comments are off everywhere.
 */
final class Pingbacks {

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
		if ( ! $this->policy->removes_xmlrpc() ) {
			return;
		}

		add_filter( 'xmlrpc_methods', array( XmlRpcRules::class, 'filter_methods' ) );
		add_filter( 'wp_headers', array( XmlRpcRules::class, 'filter_headers' ) );
		add_filter( 'bloginfo_url', array( $this, 'filter_pingback_url' ), 10, 2 );

		// Outgoing pingbacks to the sites you link to.
		add_action( 'pre_ping', array( $this, 'clear_outgoing' ) );
	}

	/**
	 * Empty the pingback URL that classic themes print in a <link> tag.
	 *
	 * @param string $output URL.
	 * @param string $show   Which bloginfo value was requested.
	 * @return string
	 */
	public function filter_pingback_url( $output, $show = '' ) {
		return 'pingback_url' === $show ? '' : $output;
	}

	/**
	 * Remove every link from the outgoing pingback list.
	 *
	 * @param string[] $links Links found in the post, passed by reference.
	 * @return void
	 */
	public function clear_outgoing( &$links ) {
		$links = array();
	}
}
