<?php
/**
 * PHPUnit bootstrap. Run tests/bin/install.sh first.
 */

$meta_viewer_root = dirname( __DIR__, 2 );
$meta_viewer_lib  = $meta_viewer_root . '/tests/tmp/develop/tests/phpunit/includes';

if ( ! is_dir( $meta_viewer_lib ) ) {
	echo 'The WordPress test library is missing. Run: bash tests/bin/install.sh' . PHP_EOL;
	exit( 1 );
}

define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );

require_once $meta_viewer_root . '/vendor/autoload.php';
require_once $meta_viewer_lib . '/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function () use ( $meta_viewer_root ) {
		require_once WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
		require_once $meta_viewer_root . '/meta-viewer.php';
	}
);

// Create the WooCommerce tables before its init hooks query them. The HPOS option comes
// first, because WooCommerce creates the order tables only when HPOS is on.
tests_add_filter(
	'setup_theme',
	function () {
		update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
		WC_Install::install();
	}
);

require_once $meta_viewer_lib . '/bootstrap.php';
