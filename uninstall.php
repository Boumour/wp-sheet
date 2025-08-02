<?php
/**
 * Uninstall WooCommerce Google Sheets Sync
 * 
 * This file is executed when the plugin is deleted from the WordPress admin.
 * It cleans up all plugin data including options, metadata, and files.
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Remove plugin options
 */
function wc_sheets_sync_remove_options() {
    $options_to_remove = array(
        'wc_sheets_sync_version',
        'wc_sheets_sync_options',
        'wc_sheets_failed_syncs',
    );
    
    foreach ($options_to_remove as $option) {
        delete_option($option);
        // Also remove from multisite
        delete_site_option($option);
    }
}

/**
 * Remove order metadata
 */
function wc_sheets_sync_remove_order_meta() {
    global $wpdb;
    
    $meta_keys = array(
        '_wc_sheets_synced',
        '_wc_sheets_sheet_id',
        '_wc_sheets_sync_time'
    );
    
    foreach ($meta_keys as $meta_key) {
        $wpdb->delete(
            $wpdb->postmeta,
            array('meta_key' => $meta_key),
            array('%s')
        );
    }
}

/**
 * Remove scheduled events
 */
function wc_sheets_sync_remove_scheduled_events() {
    // Clear scheduled retry events
    wp_clear_scheduled_hook('wc_sheets_sync_retry_failed');
    
    // Remove any other scheduled events
    $scheduled_hooks = array(
        'wc_sheets_sync_cleanup',
        'wc_sheets_sync_maintenance'
    );
    
    foreach ($scheduled_hooks as $hook) {
        wp_clear_scheduled_hook($hook);
    }
}

/**
 * Remove credentials and secure files
 */
function wc_sheets_sync_remove_files() {
    $upload_dir = wp_upload_dir();
    $credentials_dir = $upload_dir['basedir'] . '/wc-sheets-credentials/';
    
    if (is_dir($credentials_dir)) {
        // Remove all files in the credentials directory
        $files = glob($credentials_dir . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        // Remove the directory
        rmdir($credentials_dir);
    }
}

/**
 * Remove transients
 */
function wc_sheets_sync_remove_transients() {
    global $wpdb;
    
    // Remove all transients related to the plugin
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_wc_sheets_%' 
         OR option_name LIKE '_transient_timeout_wc_sheets_%'"
    );
    
    // For multisite
    $wpdb->query(
        "DELETE FROM {$wpdb->sitemeta} 
         WHERE meta_key LIKE '_site_transient_wc_sheets_%' 
         OR meta_key LIKE '_site_transient_timeout_wc_sheets_%'"
    );
}

/**
 * Remove custom database tables (if any were created)
 */
function wc_sheets_sync_remove_tables() {
    global $wpdb;
    
    // If you created any custom tables, remove them here
    // Example:
    // $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}wc_sheets_sync_log");
    
    // Currently, this plugin doesn't create custom tables,
    // but this function is here for future extensibility
}

/**
 * Remove user metadata
 */
function wc_sheets_sync_remove_user_meta() {
    global $wpdb;
    
    // Remove any user metadata related to the plugin
    $user_meta_keys = array(
        'wc_sheets_sync_dismissed_notices',
        'wc_sheets_sync_preferences'
    );
    
    foreach ($user_meta_keys as $meta_key) {
        $wpdb->delete(
            $wpdb->usermeta,
            array('meta_key' => $meta_key),
            array('%s')
        );
    }
}

/**
 * Clean up logs
 */
function wc_sheets_sync_remove_logs() {
    // Remove WooCommerce logs created by the plugin
    if (function_exists('wc_get_logger')) {
        $logger = wc_get_logger();
        
        // WooCommerce doesn't provide a direct way to delete logs by source,
        // but we can try to clean up our log files
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/wc-logs/';
        
        if (is_dir($log_dir)) {
            $log_files = glob($log_dir . '*wc-sheets-sync*');
            foreach ($log_files as $log_file) {
                if (is_file($log_file)) {
                    unlink($log_file);
                }
            }
        }
    }
}

/**
 * Main uninstall function
 */
function wc_sheets_sync_uninstall() {
    // Only run uninstall if user has proper permissions
    if (!current_user_can('activate_plugins')) {
        return;
    }
    
    // Check if WooCommerce is active before cleaning order metadata
    if (class_exists('WooCommerce')) {
        wc_sheets_sync_remove_order_meta();
    }
    
    // Remove all plugin data
    wc_sheets_sync_remove_options();
    wc_sheets_sync_remove_scheduled_events();
    wc_sheets_sync_remove_files();
    wc_sheets_sync_remove_transients();
    wc_sheets_sync_remove_tables();
    wc_sheets_sync_remove_user_meta();
    wc_sheets_sync_remove_logs();
    
    // Clear any cached data
    wp_cache_flush();
}

// Run the uninstall
wc_sheets_sync_uninstall();