<?php
defined( 'ABSPATH' ) || exit;

/**
 * Renders the searchable, sortable admin table of logged entry views.
 */
class GFEVAL_List_Table extends WP_List_Table {

    /**
     * Column slugs and labels. A slug of "foo" here means WP_List_Table
     * will look for a column_foo() method to render that cell, falling
     * back to column_default() if none exists.
     */
    public function get_columns() {
        return array(
            'viewed_at' => __( 'Viewed At', 'gf-entry-view-audit-log' ),
            'user'      => __( 'User', 'gf-entry-view-audit-log' ),
            'form_id'   => __( 'Form ID', 'gf-entry-view-audit-log' ),
            'entry_id'  => __( 'Entry ID', 'gf-entry-view-audit-log' ),
        );
    }

    /**
     * Declares which columns get clickable sort links, and doubles as the
     * whitelist prepare_items() checks ?orderby= against. Each key must be
     * the column's real database name.
     */
    protected function get_sortable_columns() {
        return array(
            // true = sorted descending (newest first) by default.
            'viewed_at' => array( 'viewed_at', true ),
            'form_id'   => array( 'form_id', false ),
            'entry_id'  => array( 'entry_id', false ),
        );
    }

    /**
     * Reads pagination/search/sort state from the request, queries the
     * log table, and populates $this->items for display().
     */
    public function prepare_items() {
        global $wpdb;

        $table_name = GFEVAL_Logger::table_name();
        $per_page   = 25;

        // Unslash before sanitizing — WP "magic quotes" every superglobal,
        // so sanitizing first would double-escape.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search
        $search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';

        $where  = '';
        $params = array();

        if ( '' !== $search ) {
            $where = 'WHERE display_name LIKE %s OR user_login LIKE %s OR entry_id = %d OR form_id = %d';

            // esc_like() escapes literal % / _ characters in the search
            // term itself so they aren't treated as SQL wildcards — a
            // separate step from prepare()'s own escaping below.
            $like   = '%' . $wpdb->esc_like( $search ) . '%';
            // Only treat the search term as an ID match if it's actually numeric.
            $id     = is_numeric( $search ) ? (int) $search : 0;
            $params = array( $like, $like, $id, $id );
        }

        // prepare() can't parameterise column names ("ORDER BY %s" isn't
        // possible), so $orderby goes into the SQL as-is and MUST match a
        // sortable column, or a crafted ?orderby= could inject SQL.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort param; checked against sortable columns below.
        $orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : '';
        if ( ! array_key_exists( $orderby, $this->get_sortable_columns() ) ) {
            $orderby = 'viewed_at';
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort direction; only ASC or DESC is ever used.
        $order = ( isset( $_REQUEST['order'] ) && 'asc' === sanitize_key( $_REQUEST['order'] ) ) ? 'ASC' : 'DESC';

        $base_sql = "FROM {$table_name} {$where}";

        $total_sql = "SELECT COUNT(*) {$base_sql}";
        // Only prepare() when searching: without placeholders it triggers a
        // WordPress notice.
        $total_items = (int) $wpdb->get_var( $params ? $wpdb->prepare( $total_sql, $params ) : $total_sql );

        // get_pagenum() is inherited from WP_List_Table — reads the
        // current page from the "paged" URL param.
        $offset = ( $this->get_pagenum() - 1 ) * $per_page;

        $data_sql = "SELECT * {$base_sql} ORDER BY {$orderby} {$order}, id {$order} LIMIT %d OFFSET %d";
        // per_page/offset appended last — must match the left-to-right
        // order of %s/%d placeholders in $data_sql above.
        $data_params = array_merge( $params, array( $per_page, $offset ) );

        // ARRAY_A: plain associative arrays, matching how the column_*()
        // methods below access $item.
        $this->items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );

        $this->set_pagination_args(
            array(
                'total_items'   => $total_items,
                'per_page'      => $per_page,
            )
        );

        // Must be set by hand: WordPress looks up this screen's columns while
        // drawing the admin header, before this table exists, and caches the
        // empty result. The slots are [ columns, hidden columns, sortable columns ].
        $this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
    }

    /**
     * Prints the stored value for any column without its own column_*() method.
     */
    public function column_default( $item, $column_name ) {
        return esc_html( $item[ $column_name ] );
    }

    public function column_viewed_at( $item ) {
        // Stored in UTC, shown in the site's timezone. "T" adds the zone
        // abbreviation (e.g. AEST/AEDT) so times either side of a daylight
        // saving change can't be confused.
        return esc_html( get_date_from_gmt( $item['viewed_at'], 'Y-m-d H:i:s T' ) );
    }

    public function column_user( $item ) {
        return esc_html( $item['display_name'] ) . ' (' . esc_html( $item['user_login'] ) . ')';
    }

    public function column_entry_id( $item ) {
        // Gravity Forms' URL uses id for the form and lid ("lead ID") for the entry.
        $url = admin_url( 'admin.php?page=gf_entries&view=entry&id=' . $item['form_id'] . '&lid=' . $item['entry_id'] );
        return sprintf( '<a href="%s">%d</a>', esc_url( $url ), $item['entry_id'] );
    }

}
