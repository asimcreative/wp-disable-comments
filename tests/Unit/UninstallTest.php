<?php
/**
 * Checks that uninstall.php removes every option the plugin stores.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Settings;
use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-disable-comments/wp-disable-comments.php' );
		}
		$GLOBALS['wpdc_test_deleted'] = array();
		$GLOBALS['wpdc_test_blog']    = 0;
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdc_test_multisite'], $GLOBALS['wpdc_test_get_sites_args'] );
	}

	public function test_single_site_deletes_the_option() {
		$GLOBALS['wpdc_test_multisite'] = false;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame( array( '0:' . Settings::OPTION ), $GLOBALS['wpdc_test_deleted'] );
	}

	public function test_multisite_deletes_every_site_option_and_the_network_option() {
		$GLOBALS['wpdc_test_multisite'] = true;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame(
			array(
				'1:' . Settings::OPTION,
				'2:' . Settings::OPTION,
				'7:' . Settings::OPTION,
				'network:' . Settings::NETWORK_OPTION,
			),
			$GLOBALS['wpdc_test_deleted']
		);
		$this->assertSame( 0, $GLOBALS['wpdc_test_blog'], 'The original site is restored.' );
		$this->assertSame( 0, $GLOBALS['wpdc_test_get_sites_args']['number'], 'Every site is fetched, not only the first 100.' );
	}

	public function test_uninstall_refuses_to_run_outside_wordpress() {
		$this->assertStringContainsString( "defined( 'WP_UNINSTALL_PLUGIN' ) || exit;", (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' ) );
	}
}
