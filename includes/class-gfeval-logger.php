<?php
defined( 'ABSPATH' ) || exit;

/**
 * Creates the entry-view log table and records a row each time a
 * Gravity Forms entry detail page is viewed in wp-admin.
 */
class GFEVAL_Logger {

	/**
	 * Full, prefixed name of the log table.
	 *
	 * Built from $wpdb->prefix rather than hardcoded, so this works
	 * correctly on installs using a non-default table prefix.
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'gfeval_entry_views';
	}

	/**
	 * Creates or updates the log table whenever the stored schema version
	 * differs from the plugin version: on the first request after activation
	 * and after every plugin update.
	 */
	public static function maybe_upgrade() {
		global $wpdb;

		if ( get_option( 'gfeval_db_version' ) === GFEVAL_VERSION ) {
			return;
		}

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		// dbDelta() parses this SQL with a regex and is picky about its
		// exact formatting (e.g. the two spaces before "(id)" below) —
		// don't reformat this to your own style.
		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			user_login VARCHAR(60) NOT NULL DEFAULT '',
			display_name VARCHAR(250) NOT NULL DEFAULT '',
			entry_id BIGINT UNSIGNED NOT NULL,
			form_id BIGINT UNSIGNED NOT NULL,
			viewed_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY entry_id (entry_id),
			KEY form_id (form_id),
			KEY user_id (user_id),
			KEY viewed_at (viewed_at)
		) {$charset_collate};";

		// dbDelta() isn't autoloaded outside the WP upgrade process, so it
		// has to be required manually before every call.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'gfeval_db_version', GFEVAL_VERSION );
	}

	/**
	 * Records one row: who viewed which entry, on which form, and when.
	 *
	 * Runs each time the entry detail screen renders in wp-admin, including
	 * reloads such as after adding a note. List views and REST API reads
	 * aren't logged.
	 */
	public static function log_view( $form, $entry ) {
		global $wpdb;

		$user = wp_get_current_user();

		// Logged-out requests have no user; shouldn't happen behind GF's own
		// capability checks, but guards against ever writing an anonymous row.
		if ( ! $user->exists() ) {
			return;
		}

		$wpdb->insert(
			self::table_name(),
			array(
				'user_id'   	=> $user->ID,
				// Snapshot of who the user was at view time, so the log stays
				// accurate even if the account is later changed or deleted.
				'user_login' 	=> $user->user_login,
				'display_name'	=> $user->display_name,
				'entry_id'  	=> $entry['id'],
				'form_id'   	=> $form['id'],
				// Stored in UTC so the record stays unambiguous if the site's
				// timezone changes or clocks go back for daylight saving. The
				// log page converts it to the site's timezone for display.
				'viewed_at'		=> current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%d', '%d', '%s' )
		);
	}
}
