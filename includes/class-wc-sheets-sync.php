<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Sheets_Sync {
    
    /**
     * Single instance of the class
     */
    protected static $_instance = null;
    
    /**
     * Admin settings instance
     */
    public $admin_settings;
    
    /**
     * Order sync instance
     */
    public $order_sync;
    
    /**
     * Field mapper instance
     */
    public $field_mapper;
    
    /**
     * Google Sheets API instance
     */
    public $sheets_api;
    
    /**
     * Main WC_Sheets_Sync Instance
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
        $this->init_classes();
    }
    
    /**
     * Hook into actions and filters
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_scripts'));
    }
    
    /**
     * Initialize classes
     */
    private function init_classes() {
        $this->field_mapper = new WC_Sheets_Field_Mapper();
        $this->sheets_api = new WC_Google_Sheets_API();
        $this->order_sync = new WC_Sheets_Order_Sync($this->sheets_api, $this->field_mapper);
        $this->admin_settings = new WC_Sheets_Admin_Settings($this->sheets_api, $this->field_mapper);
    }
    
    /**
     * Init WC_Sheets_Sync when WordPress Initializes
     */
    public function init() {
        // Before init action
        do_action('before_wc_sheets_sync_init');
        
        // Set up localization
        $this->load_plugin_textdomain();
        
        // After init action
        do_action('wc_sheets_sync_init');
    }
    
    /**
     * Load Localisation files
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain('wc-google-sheets-sync', false, plugin_basename(dirname(WC_SHEETS_SYNC_PLUGIN_PATH)) . '/languages');
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    /**
 * Enqueue admin scripts and styles
 */
public function admin_scripts($hook) {
    // Only load on our admin page
    if ('woocommerce_page_wc-sheets-sync' !== $hook) {
        return;
    }
    
    wp_enqueue_style(
        'wc-sheets-sync-admin',
        WC_SHEETS_SYNC_PLUGIN_URL . 'admin/css/admin-styles.css',
        array(),
        WC_SHEETS_SYNC_VERSION
    );
    
    wp_enqueue_script(
        'wc-sheets-sync-admin',
        WC_SHEETS_SYNC_PLUGIN_URL . 'admin/js/admin-scripts.js',
        array('jquery'),
        WC_SHEETS_SYNC_VERSION,
        true
    );
    
    wp_localize_script('wc-sheets-sync-admin', 'wc_sheets_sync', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wc_sheets_sync_nonce'),
        'strings' => array(
            'confirm_delete' => __('Are you sure you want to delete this mapping?', 'wc-google-sheets-sync'),
            'test_connection' => __('Testing connection...', 'wc-google-sheets-sync'),
            'connection_success' => __('Connection successful!', 'wc-google-sheets-sync'),
            'connection_failed' => __('Connection failed!', 'wc-google-sheets-sync'),
        )
    ));
}
    /**
     * Enqueue frontend scripts and styles
     */
    public function frontend_scripts() {
        wp_enqueue_style(
            'wc-sheets-sync-frontend',
            WC_SHEETS_SYNC_PLUGIN_URL . 'assets/css/frontend-styles.css',
            array(),
            WC_SHEETS_SYNC_VERSION
        );
        
        wp_enqueue_script(
            'wc-sheets-sync-frontend',
            WC_SHEETS_SYNC_PLUGIN_URL . 'assets/js/frontend-scripts.js',
            array('jquery'),
            WC_SHEETS_SYNC_VERSION,
            true
        );
    }
    
    /**
     * Get the plugin url
     */
    public function plugin_url() {
        return untrailingslashit(plugins_url('/', WC_SHEETS_SYNC_PLUGIN_PATH));
    }
    
    /**
     * Get the plugin path
     */
    public function plugin_path() {
        return untrailingslashit(plugin_dir_path(WC_SHEETS_SYNC_PLUGIN_PATH));
    }
    
    /**
     * Get Ajax URL
     */
    public function ajax_url() {
        return admin_url('admin-ajax.php', 'relative');
    }
    
    /**
     * Log messages
     */
    public function log($message, $level = 'info') {
        if (function_exists('wc_get_logger')) {
            $logger = wc_get_logger();
            $logger->log($level, $message, array('source' => 'wc-sheets-sync'));
        }
    }
}