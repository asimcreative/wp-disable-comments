<?php
/**
 * Keeps the plugin header, readme.txt and changelog in step.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MetadataTest extends TestCase {

	/**
	 * Read a file from the plugin root.
	 *
	 * @param string $name File name.
	 * @return string
	 */
	private function read( $name ) {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $name );
	}

	/**
	 * Value of a "Key: value" header line.
	 *
	 * @param string $contents File contents.
	 * @param string $key      Header name.
	 * @return string
	 */
	private function header( $contents, $key ) {
		$this->assertSame( 1, preg_match( '/^[ \t\/*#@]*' . preg_quote( $key, '/' ) . ':\s*(.+)$/mi', $contents, $match ), $key . ' header is missing.' );
		return trim( $match[1] );
	}

	public function test_versions_match() {
		$plugin = $this->read( 'wp-disable-comments.php' );
		$readme = $this->read( 'readme.txt' );

		$version = $this->header( $plugin, 'Version' );
		$this->assertSame( $version, $this->header( $readme, 'Stable tag' ) );
		$this->assertStringContainsString( "define( 'WPDC_VERSION', '" . $version . "' );", $plugin );
		$this->assertStringContainsString( '## ' . $version . ' - ', $this->read( 'CHANGELOG.md' ) );
	}

	public function test_requirements_match() {
		$plugin = $this->read( 'wp-disable-comments.php' );
		$readme = $this->read( 'readme.txt' );

		foreach ( array( 'Requires at least', 'Tested up to', 'Requires PHP' ) as $key ) {
			$this->assertSame( $this->header( $plugin, $key ), $this->header( $readme, $key ), $key );
		}
		$this->assertSame( '6.6', $this->header( $plugin, 'Requires at least' ) );
		$this->assertSame( '7.4', $this->header( $plugin, 'Requires PHP' ) );
	}

	public function test_text_domain_matches_the_folder() {
		$this->assertSame( 'wp-disable-comments', $this->header( $this->read( 'wp-disable-comments.php' ), 'Text Domain' ) );
	}
}
