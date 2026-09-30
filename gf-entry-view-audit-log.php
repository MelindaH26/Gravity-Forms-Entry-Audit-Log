<?php
/**
 * Plugin Name: GF Entry View Audit Log
 * Plugin URI: https://github.com/MelindaH26/Gravity-Forms-Entry-Audit-Log
 * Description: Logs which user viewed which Gravity Forms entry and when, with a searchable admin log.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Melinda H
 * License: GPL-2.0-or-later
 * Text Domain: gf-entry-view-audit-log
 * Requires Plugins: gravityforms
 * Update URI: https://github.com/MelindaH26/Gravity-Forms-Entry-Audit-Log
 */

// Block direct access to this file.
defined( 'ABSPATH' ) || exit;

define( 'GFEVAL_VERSION', '1.0.0' );

require_once __DIR__ . '/includes/class-gfeval-logger.php';
require_once __DIR__ . '/includes/class-gfeval-admin-page.php';
require_once __DIR__ . '/includes/class-gfeval-privacy.php';

add_action( 'plugins_loaded', array( 'GFEVAL_Logger', 'maybe_upgrade' ) );

// Priority 10, 2 args: gform_entry_detail passes ($form, $entry), and
// WordPress only passes 1 argument to callbacks unless told otherwise.
add_action( 'gform_entry_detail', array( 'GFEVAL_Logger', 'log_view' ), 10, 2 );

add_action( 'admin_menu', array( 'GFEVAL_Admin_Page', 'register_menu' ) );
add_filter( 'user_has_cap', array( 'GFEVAL_Admin_Page', 'grant_to_admins' ) );
add_filter( 'wp_privacy_personal_data_exporters', array( 'GFEVAL_Privacy', 'register_exporter' ) );
add_filter( 'wp_privacy_personal_data_erasers', array( 'GFEVAL_Privacy', 'register_eraser' ) );