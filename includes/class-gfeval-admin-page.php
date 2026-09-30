<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers the admin menu item and renders the entry-view log page.
 */
class GFEVAL_Admin_Page {

    const CAPABILITY = 'gfeval_view_audit_log';

    /**
     * Adds the top-level "Entry Audit Log" menu item to wp-admin.
     *
     * Gated on its own capability rather than Gravity Forms' view-entries
     * one, so staff who can read entries can't also read the record of
     * their own activity. WordPress enforces this for direct visits to the
     * page URL too.
     */
    public static function register_menu() {
        add_menu_page(
            __( 'Entry Audit Log', 'gf-entry-view-audit-log' ),
            __( 'Entry Audit Log', 'gf-entry-view-audit-log' ),
            self::CAPABILITY,
            'gfeval-audit-log',
            array( __CLASS__, 'render_page' ),
            'dashicons-visibility',
            26
        );
    }

    /**
     * Gives the audit log capability to anyone who can manage the site
     * (administrators), so it never has to be assigned to them by hand.
     *
     * Granted when checked rather than saved to the role: an administrator
     * could always grant it to themselves anyway, so there's nothing to gain
     * from making it removable.
     */
    public static function grant_to_admins( $allcaps ) {
        if ( ! empty( $allcaps['manage_options'] ) ) {
            $allcaps[ self::CAPABILITY ] = true;
        }
        return $allcaps;
    }

    /**
     * Renders the audit log admin page.
     */
    public static function render_page() {
        // Loaded here rather than in the main plugin file: the list table is
        // only needed on this page, and WP_List_Table only exists in wp-admin.
        require_once __DIR__ . '/class-gfeval-list-table.php';

        $list_table = new GFEVAL_List_Table();
        $list_table->prepare_items();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Gravity Forms Entry Audit Log', 'gf-entry-view-audit-log' ); ?></h1>
            <form method="get">
                <?php // Hidden page field keeps search/sort submissions on this screen, not the dashboard. ?>
                <input type="hidden" name="page" value="gfeval-audit-log" />
                <?php $list_table->search_box( __( 'Search', 'gf-entry-view-audit-log' ), 'gfeval-search' ); ?>
                <?php $list_table->display(); ?>
            </form>
        </div>

        <?php
    }

}