<?php
/**
 * Policy tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Policy;
use AsimSaleem\DisableComments\Settings;
use PHPUnit\Framework\TestCase;

final class PolicyTest extends TestCase {

	/**
	 * Build a policy from partial stored settings.
	 *
	 * @param array $settings Partial settings.
	 * @return Policy
	 */
	private function policy( array $settings ) {
		return new Policy( Settings::from_storage( $settings ) );
	}

	public function test_off_disables_nothing() {
		$policy = $this->policy( array( 'mode' => 'off' ) );

		$this->assertFalse( $policy->is_active() );
		$this->assertFalse( $policy->is_disabled_for( 'post' ) );
		$this->assertFalse( $policy->hides_existing() );
		$this->assertFalse( $policy->removes_feeds() );
		$this->assertFalse( $policy->removes_rest_routes() );
		$this->assertFalse( $policy->removes_xmlrpc() );
		$this->assertFalse( $policy->removes_admin_ui() );
	}

	public function test_off_ignores_saved_post_types() {
		$policy = $this->policy(
			array(
				'mode'       => 'off',
				'post_types' => array( 'post' ),
			)
		);
		$this->assertFalse( $policy->is_disabled_for( 'post' ) );
	}

	public function test_everywhere_disables_every_post_type_including_unknown_ones() {
		$policy = $this->policy( array( 'mode' => 'everywhere' ) );

		$this->assertTrue( $policy->is_active() );
		$this->assertTrue( $policy->is_everywhere() );
		$this->assertTrue( $policy->is_disabled_for( 'post' ) );
		$this->assertTrue( $policy->is_disabled_for( 'registered_later' ) );
		$this->assertTrue( $policy->is_disabled_for( null ) );
		$this->assertSame( array( 'post', 'page' ), $policy->disabled_post_types( array( 'post', 'page' ) ) );
	}

	public function test_everywhere_removes_site_wide_features() {
		$policy = $this->policy( array( 'mode' => 'everywhere' ) );

		$this->assertTrue( $policy->removes_admin_ui() );
		$this->assertTrue( $policy->removes_rest_routes() );
		$this->assertFalse( $policy->filters_rest_queries() );
		$this->assertTrue( $policy->removes_site_feed() );
		$this->assertTrue( $policy->removes_xmlrpc() );
	}

	public function test_everywhere_respects_opt_outs() {
		$policy = new Policy(
			Settings::sanitize(
				array(
					'mode'          => 'everywhere',
					'hide_existing' => '1',
				)
			)
		);

		$this->assertTrue( $policy->hides_existing() );
		$this->assertFalse( $policy->removes_rest_routes() );
		$this->assertFalse( $policy->removes_feeds() );
		$this->assertFalse( $policy->removes_xmlrpc() );
	}

	public function test_post_types_mode_only_disables_chosen_types() {
		$policy = $this->policy(
			array(
				'mode'       => 'post_types',
				'post_types' => array( 'page', 'attachment' ),
			)
		);

		$this->assertTrue( $policy->is_active() );
		$this->assertFalse( $policy->is_everywhere() );
		$this->assertTrue( $policy->is_disabled_for( 'page' ) );
		$this->assertFalse( $policy->is_disabled_for( 'post' ) );
		$this->assertFalse( $policy->is_disabled_for( '' ) );
		$this->assertFalse( $policy->is_disabled_for( null ) );
		$this->assertSame( array( 'page', 'attachment' ), $policy->disabled_post_types( array( 'post', 'page', 'attachment' ) ) );
	}

	public function test_post_types_mode_keeps_site_wide_ui() {
		$policy = $this->policy(
			array(
				'mode'       => 'post_types',
				'post_types' => array( 'page' ),
			)
		);

		$this->assertFalse( $policy->removes_admin_ui() );
		$this->assertFalse( $policy->removes_rest_routes() );
		$this->assertTrue( $policy->filters_rest_queries() );
		$this->assertTrue( $policy->removes_feeds() );
		$this->assertFalse( $policy->removes_site_feed() );
		$this->assertTrue( $policy->filters_site_feed() );
		$this->assertFalse( $policy->removes_xmlrpc() );
	}

	public function test_site_feed_is_not_filtered_when_it_is_removed_or_feeds_are_kept() {
		$this->assertFalse( $this->policy( array( 'mode' => 'off' ) )->filters_site_feed() );
		$this->assertFalse( $this->policy( array( 'mode' => 'everywhere' ) )->filters_site_feed() );
		$this->assertFalse(
			$this->policy(
				array(
					'mode'         => 'post_types',
					'post_types'   => array( 'page' ),
					'remove_feeds' => false,
				)
			)->filters_site_feed()
		);
	}

	public function test_post_types_mode_without_types_is_inactive() {
		$policy = $this->policy( array( 'mode' => 'post_types' ) );

		$this->assertFalse( $policy->is_active() );
		$this->assertFalse( $policy->hides_existing() );
		$this->assertFalse( $policy->filters_rest_queries() );
		$this->assertSame( array(), $policy->disabled_post_types( array( 'post' ) ) );
	}

	public function test_partial_settings_are_completed_with_defaults() {
		$policy = new Policy( array( 'mode' => 'everywhere' ) );
		$this->assertTrue( $policy->hides_existing() );
		$this->assertSame( array(), $policy->settings()['post_types'] );
	}
}
