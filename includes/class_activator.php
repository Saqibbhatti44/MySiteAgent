<?php
defined( 'ABSPATH' ) || exit;

class SW_Activator {

    public static function activate() {
        global $wpdb;

        $table      = $wpdb->prefix . 'sw_chat_logs';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id         BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id VARCHAR(100)        NOT NULL,
            message    TEXT               NOT NULL,
            response   TEXT               NOT NULL,
            created_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id (session_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'sw_version', SW_VERSION );
    }

}
