<?php
/**
 * Plugin Name: WooCommerce Google Sheets Sync
 * Description: Sync WooCommerce orders to Google Sheets with customizable field mapping and product-specific sheet routing
 * Version: 1.2.69
 * Author: Mohmaed BOUMOUR
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-google-sheets-sync
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WC_SHEETS_SYNC_VERSION', '1.0.0');
define('WC_SHEETS_SYNC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WC_SHEETS_SYNC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WC_SHEETS_SYNC_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Check if WooCommerce is active
 */
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', 'wc_sheets_sync_woocommerce_missing_notice');
    return;
}

function wc_sheets_sync_woocommerce_missing_notice() {
    echo '<div class="error"><p><strong>' . sprintf(
        esc_html__('WooCommerce Google Sheets Sync requires WooCommerce to be installed and active. You can download %s here.', 'wc-google-sheets-sync'),
        '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>'
    ) . '</strong></p></div>';
}

/**
 * Load plugin textdomain
 */
function wc_sheets_sync_load_textdomain() {
    load_plugin_textdomain('wc-google-sheets-sync', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'wc_sheets_sync_load_textdomain');

/**
 * Include required files
 */
function wc_sheets_sync_includes() {
    require_once WC_SHEETS_SYNC_PLUGIN_PATH . 'includes/class-wc-sheets-sync.php';
    require_once WC_SHEETS_SYNC_PLUGIN_PATH . 'includes/class-google-sheets-api.php';
    require_once WC_SHEETS_SYNC_PLUGIN_PATH . 'includes/class-admin-settings.php';
    require_once WC_SHEETS_SYNC_PLUGIN_PATH . 'includes/class-order-sync.php';
    require_once WC_SHEETS_SYNC_PLUGIN_PATH . 'includes/class-field-mapper.php';
}

/**
 * Initialize the plugin
 */
function wc_sheets_sync_init() {
    wc_sheets_sync_includes();
    new WC_Sheets_Sync();
}
add_action('plugins_loaded', 'wc_sheets_sync_init');

/**
 * Activation hook
 */
function wc_sheets_sync_activate() {
    // Create default options
    add_option('wc_sheets_sync_version', WC_SHEETS_SYNC_VERSION);
    add_option('wc_sheets_default_id', '');
    add_option('wc_sheets_fields', array(
        'order_id',
        'order_date',
        'customer_name',
        'customer_email',
        'order_total'
    ));
    add_option('wc_sheets_product_mapping', array());
    add_option('wc_sheets_credentials_uploaded', false);
    
    // Create credentials directory
    $upload_dir = wp_upload_dir();
    $credentials_dir = $upload_dir['basedir'] . '/wc-sheets-credentials/';
    
    if (!file_exists($credentials_dir)) {
        wp_mkdir_p($credentials_dir);
        // Add .htaccess to prevent direct access
        file_put_contents($credentials_dir . '.htaccess', 'Deny from all');
        file_put_contents($credentials_dir . 'index.php', '<?php // Silence is golden');
    }
}
register_activation_hook(__FILE__, 'wc_sheets_sync_activate');

/**
 * Deactivation hook
 */
function wc_sheets_sync_deactivate() {
    // Clear any scheduled events
    wp_clear_scheduled_hook('wc_sheets_sync_retry_failed');
}
register_deactivation_hook(__FILE__, 'wc_sheets_sync_deactivate');

/**
 * Add settings link on plugin page
 */
function wc_sheets_sync_settings_link($links) {
    $settings_link = '<a href="admin.php?page=wc-sheets-sync">' . __('Settings', 'wc-google-sheets-sync') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . WC_SHEETS_SYNC_PLUGIN_BASENAME, 'wc_sheets_sync_settings_link');



//debuug
/**
 * Debug function to log errors
 */
function wc_sheets_sync_log_error($message, $data = null) {
    if (WP_DEBUG && WP_DEBUG_LOG) {
        $log_message = '[WC Sheets Sync] ' . $message;
        if ($data) {
            $log_message .= ' - Data: ' . print_r($data, true);
        }
        error_log($log_message);
    }
}

/**
 * Check for PHP errors
 */
function wc_sheets_sync_check_requirements() {
    $errors = array();
    
    // Check PHP version
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        $errors[] = 'PHP 7.4 or higher is required.';
    }
    
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        $errors[] = 'WooCommerce must be installed and active.';
    }
    
    // Check if composer autoload exists
    if (!file_exists(WC_SHEETS_SYNC_PLUGIN_PATH . 'vendor/autoload.php')) {
        $errors[] = 'Composer dependencies not installed. Run "composer install" in the plugin directory.';
    }
    
    if (!empty($errors)) {
        add_action('admin_notices', function() use ($errors) {
            echo '<div class="notice notice-error"><p><strong>WC Sheets Sync:</strong><br>';
            foreach ($errors as $error) {
                echo '• ' . esc_html($error) . '<br>';
            }
            echo '</p></div>';
        });
        return false;
    }
    
    return true;
}

// Run requirement check
add_action('admin_init', 'wc_sheets_sync_check_requirements');