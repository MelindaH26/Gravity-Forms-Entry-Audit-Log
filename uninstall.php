<?php
// Only run when WordPress itself is uninstalling this plugin
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Audit data is retained by default: on client sites, deleting the plugin
// must not silently destroy the record of who accessed form entries.
// Removal is opt-in via wp-config.php: define( 'GFEVAL_REMOVE_ALL_DATA', true );
if ( ! defined( 'GFEVAL_REMOVE_ALL_DATA' ) || ! GFEVAL_REMOVE_ALL_DATA ) {
    return;
}

global $wpdb;

// Hardcoded rather than GFEVAL_Logger::table_name(): WordPress doesn't load
// the main plugin file during uninstall, so the plugin's classes don't exist.
// Keep this in sync with table_name() if the table is ever renamed.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}gfeval_entry_views" );

delete_option( 'gfeval_db_version' );