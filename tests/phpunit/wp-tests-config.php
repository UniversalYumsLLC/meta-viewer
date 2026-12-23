<?php
/**
 * WordPress test configuration. The test run deletes every table in this database.
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/tmp/wordpress/' );

define( 'DB_NAME', getenv( 'WP_TESTS_DB_NAME' ) ?: 'meta_viewer_test' );
define( 'DB_USER', getenv( 'WP_TESTS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WP_TESTS_DB_PASSWORD' ) ?: '' );
define( 'DB_HOST', getenv( 'WP_TESTS_DB_HOST' ) ?: 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_';

define( 'WP_DEBUG', true );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Meta Viewer Tests' );
// The test library puts this in a shell command, so quote a path that has spaces.
define( 'WP_PHP_BINARY', escapeshellarg( PHP_BINARY ) );
