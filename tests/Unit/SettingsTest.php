<?php
/**
 * Settings sanitizer tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_non_array_input_returns_defaults() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( null ) );
		$this->assertSame( Settings::defaults(), Settings::from_storage( 'x' ) );
		$this->assertSame( Settings::network_defaults(), Settings::sanitize_network( false ) );
		$this->assertSame( Settings::network_defaults(), Settings::network_from_storage( 42 ) );
	}

	public function test_nothing_is_disabled_by_default() {
		$this->assertSame( Settings::MODE_OFF, Settings::defaults()['mode'] );
		$this->assertSame( array(), Settings::defaults()['post_types'] );
		$this->assertFalse( Settings::network_defaults()['force'] );
	}

	public function test_unknown_mode_falls_back_to_off() {
		$this->assertSame( Settings::MODE_OFF, Settings::sanitize( array( 'mode' => 'sometimes' ) )['mode'] );
		$this->assertSame( Settings::MODE_OFF, Settings::sanitize( array( 'mode' => array( 'everywhere' ) ) )['mode'] );
		$this->assertSame( Settings::MODE_EVERYWHERE, Settings::sanitize( array( 'mode' => 'everywhere' ) )['mode'] );
		$this->assertSame( Settings::MODE_POST_TYPES, Settings::sanitize( array( 'mode' => 'post_types' ) )['mode'] );
	}

	public function test_missing_checkboxes_are_false_on_submit() {
		$clean = Settings::sanitize( array( 'mode' => 'everywhere' ) );
		$this->assertFalse( $clean['hide_existing'] );
		$this->assertFalse( $clean['remove_rest'] );
		$this->assertFalse( $clean['remove_feeds'] );
		$this->assertFalse( $clean['remove_xmlrpc'] );
	}

	public function test_missing_keys_keep_defaults_when_read_from_storage() {
		$stored = Settings::from_storage( array( 'mode' => 'everywhere' ) );
		$this->assertTrue( $stored['hide_existing'] );
		$this->assertTrue( $stored['remove_rest'] );
		$this->assertSame( Settings::MODE_EVERYWHERE, $stored['mode'] );
	}

	public function test_post_types_are_cleaned_and_deduplicated() {
		$clean = Settings::sanitize_post_types( array( 'Post', 'page', 'post', 'my-cpt', 'bad key!', '', 7, 'a_really_long_post_type_name' ) );
		$this->assertSame( array( 'post', 'page', 'my-cpt', 'badkey' ), $clean );
	}

	public function test_post_types_accept_a_comma_separated_string() {
		$this->assertSame( array( 'post', 'product' ), Settings::sanitize_post_types( 'post, product' ) );
		$this->assertSame( array(), Settings::sanitize_post_types( 5 ) );
	}

	public function test_post_types_are_limited_to_available_ones() {
		$clean = Settings::sanitize(
			array(
				'mode'       => 'post_types',
				'post_types' => array( 'post', 'attachment', 'ghost' ),
			),
			array( 'post', 'page', 'attachment' )
		);
		$this->assertSame( array( 'post', 'attachment' ), $clean['post_types'] );
	}

	public function test_network_sanitizer_keeps_force_flag() {
		$clean = Settings::sanitize_network(
			array(
				'mode'  => 'everywhere',
				'force' => '1',
			)
		);
		$this->assertTrue( $clean['force'] );
		$this->assertSame( Settings::MODE_EVERYWHERE, $clean['mode'] );
		$this->assertFalse( Settings::sanitize_network( array() )['force'] );
	}

	public function test_resolve_uses_site_settings_on_single_site() {
		$site    = array( 'mode' => 'post_types', 'post_types' => array( 'post' ) );
		$network = array( 'mode' => 'everywhere', 'force' => true );

		$effective = Settings::resolve( $site, $network, false );
		$this->assertSame( Settings::MODE_POST_TYPES, $effective['mode'] );
		$this->assertSame( array( 'post' ), $effective['post_types'] );
	}

	public function test_resolve_uses_network_settings_when_forced() {
		$site    = array( 'mode' => 'off' );
		$network = array(
			'mode'         => 'everywhere',
			'force'        => true,
			'remove_feeds' => false,
		);

		$effective = Settings::resolve( $site, $network, true );
		$this->assertSame( Settings::MODE_EVERYWHERE, $effective['mode'] );
		$this->assertFalse( $effective['remove_feeds'] );
		$this->assertArrayNotHasKey( 'force', $effective );
		$this->assertSame( array_keys( Settings::defaults() ), array_keys( $effective ) );
	}

	public function test_resolve_ignores_network_settings_that_are_not_forced() {
		$effective = Settings::resolve( array( 'mode' => 'off' ), array( 'mode' => 'everywhere' ), true );
		$this->assertSame( Settings::MODE_OFF, $effective['mode'] );
		$this->assertFalse( Settings::is_forced( null ) );
	}
}
