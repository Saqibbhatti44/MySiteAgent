<?php
defined( 'ABSPATH' ) || exit;

class SW_Deactivator {

    // Plugin paused — all data is preserved
    public static function deactivate() {
        // Nothing to clean up on deactivation
        // Table and options stay untouched
    }

}
