<?php
/**
 * PHPUnit bootstrap.
 *
 * The decision logic lives in classes that do not call WordPress, so the
 * WordPress test suite is not needed. ABSPATH is defined so the
 * "defined( 'ABSPATH' ) || exit;" guard at the top of each class passes.
 *
 * @package AsimSaleem\DisableComments
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
