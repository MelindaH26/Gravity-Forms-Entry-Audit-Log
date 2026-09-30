<?php
defined( 'ABSPATH' ) || exit;

/**
 * Connects the entry view log to WordPress's Export and Erase Personal
 * Data tools (Tools menu).
 */
class GFEVAL_Privacy {

    /**
     * Adds this plugin to the list of personal data exporters.
     */
    public static function register_exporter( $exporters ) {
        $exporters['gf-entry-view-audit-log'] = array(
            'exporter_friendly_name'    => __( 'Gravity Forms Entry View Audit Log', 'gf-entry-view-audit-log' ),
            'callback'                  => array( __CLASS__, 'export' ),
        );
        return $exporters;
    }

    /**
     * Adds this plugin to the list of personal data erasers.
     */
    public static function register_eraser( $erasers ) {
        $erasers['gf-entry-view-audit-log'] = array(
            'eraser_friendly_name'  => __( 'Gravity Forms Entry View Audit Log', 'gf-entry-view-audit-log' ),
            'callback'              => array( __CLASS__, 'erase' ),
        );
        return $erasers;
    }

    /**
     * Returns one page of a user's entry view records for data export.
     */
    public static function export( $email_address, $page = 1 ) {
        global $wpdb;

        $per_page   = 100;
        $user       = get_user_by( 'email', $email_address );

        // Records are matched by user ID, so an email with no current account
        // has nothing to look up.
        if ( ! $user ) {
            return array(
                'data' => array(),
                'done' => true,
            );
        }

        $table  = GFEVAL_Logger::table_name();
        $offset = ( (int) $page - 1 ) * $per_page;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, entry_id, form_id, user_login, display_name, viewed_at FROM {$table} WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d",
                $user->ID,
                $per_page,
                $offset
            ),
            ARRAY_A
        );

        $data = array();

        foreach ( $rows as $row ) {
            $data[] = array(
                'group_id'      => 'gfeval-entry-views',
                'group_label'   => __( 'Form Entry Views', 'gf-entry-view-audit-log' ),
                'item_id'       => 'gfeval-entry-view-' . $row['id'],
                'data'          => array(
                    array(
                        'name'  => __( 'Form ID', 'gf-entry-view-audit-log' ),
                        'value' => $row['form_id'],
                    ),
                    array(
                        'name'  => __( 'Entry ID', 'gf-entry-view-audit-log' ),
                        'value' => $row['entry_id'],
                    ),
                    array(
                        'name'  => __( 'Viewed At', 'gf-entry-view-audit-log' ),
                        'value' => get_date_from_gmt( $row['viewed_at'], 'Y-m-d H:i:s T' ),
                    ),
                    array(
                        'name'  => __( 'Username (When Viewed)', 'gf-entry-view-audit-log' ),
                        'value' => $row['user_login'],
                    ),
                    array(
                        'name'  => __( 'Display Name (When Viewed)', 'gf-entry-view-audit-log' ),
                        'value' => $row['display_name'],
                    ),
                ),
            );
        }

        return array(
            'data' => $data,
            'done' => count( $rows ) < $per_page,
        );
    }

    /**
     * Handles an erasure request by deliberately retaining all records.
     *
     * The log exists to show who accessed form entries. Letting staff erase
     * their own history would defeat it. Records are kept and the admin
     * processing the request is told why.
     */
    public static function erase( $email_address ) {
        global $wpdb;

        $user  = get_user_by( 'email', $email_address );
        $table = GFEVAL_Logger::table_name();

        $has_rows = $user && $wpdb->get_var(
            $wpdb->prepare( "SELECT 1 FROM {$table} WHERE user_id = %d LIMIT 1", $user->ID )
        );

        return array(
            'items_removed'     => false,
            'items_retained'    => $has_rows,
            'messages'          => $has_rows ? array( __( 'Form entry view log records were retained, as they are required for security auditing.', 'gf-entry-view-audit-log' ) ) : array(),
            'done'              => true,
        );
    }

}