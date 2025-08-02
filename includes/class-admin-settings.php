<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Sheets_Admin_Settings {
    
    private $sheets_api;
    private $field_mapper;
    
    public function __construct($sheets_api, $field_mapper) {
        $this->sheets_api = $sheets_api;
        $this->field_mapper = $field_mapper;
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'settings_init'));
        add_action('wp_ajax_wc_sheets_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_wc_sheets_upload_credentials', array($this, 'ajax_upload_credentials'));
        add_action('wp_ajax_wc_sheets_get_sheet_info', array($this, 'ajax_get_sheet_info'));
        add_action('wp_ajax_wc_sheets_test_sheet_write', array($this, 'ajax_test_sheet_write'));
        add_action('wp_ajax_wc_sheets_manual_sync', array($this, 'ajax_manual_sync'));
        add_action('wp_ajax_wc_sheets_get_sync_stats', array($this, 'ajax_get_sync_stats'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Google Sheets Sync', 'wc-google-sheets-sync'),
            __('Sheets Sync', 'wc-google-sheets-sync'),
            'manage_options',
            'wc-sheets-sync',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Initialize settings
     */
    public function settings_init() {
        register_setting(
            'wc_sheets_sync_settings',
            'wc_sheets_sync_options',
            array($this, 'sanitize_settings')
        );
        
        // General settings section
        add_settings_section(
            'wc_sheets_general',
            __('General Settings', 'wc-google-sheets-sync'),
            array($this, 'general_section_callback'),
            'wc_sheets_sync_settings'
        );
        
        // Field mapping section
        add_settings_section(
            'wc_sheets_fields',
            __('Field Mapping', 'wc-google-sheets-sync'),
            array($this, 'fields_section_callback'),
            'wc_sheets_sync_settings'
        );
        
        // Product mapping section
        add_settings_section(
            'wc_sheets_products',
            __('Product-Specific Sheets', 'wc-google-sheets-sync'),
            array($this, 'products_section_callback'),
            'wc_sheets_sync_settings'
        );
    }
    
    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        if (isset($input['default_sheet_id'])) {
            $sanitized['default_sheet_id'] = sanitize_text_field($input['default_sheet_id']);
        }
        
        if (isset($input['sync_enabled'])) {
            $sanitized['sync_enabled'] = (bool) $input['sync_enabled'];
        }
        
        if (isset($input['selected_fields']) && is_array($input['selected_fields'])) {
            $sanitized['selected_fields'] = array_map('sanitize_text_field', $input['selected_fields']);
        }
        
        // Handle column mapping
        if (isset($input['column_mapping']) && is_array($input['column_mapping'])) {
            $sanitized['column_mapping'] = array();
            foreach ($input['column_mapping'] as $field => $column) {
                $clean_field = sanitize_text_field($field);
                $clean_column = sanitize_text_field($column);
                if (!empty($clean_field)) {
                    $sanitized['column_mapping'][$clean_field] = $clean_column;
                }
            }
        }
        
        if (isset($input['product_mappings']) && is_array($input['product_mappings'])) {
            $sanitized['product_mappings'] = array();
            foreach ($input['product_mappings'] as $mapping) {
                if (!empty($mapping['product_id']) && !empty($mapping['sheet_id'])) {
                    $sanitized['product_mappings'][] = array(
                        'product_id' => absint($mapping['product_id']),
                        'sheet_id' => sanitize_text_field($mapping['sheet_id'])
                    );
                }
            }
        }
        
        if (isset($input['header_row'])) {
            $sanitized['header_row'] = (bool) $input['header_row'];
        }
        
        if (isset($input['sync_order_status']) && is_array($input['sync_order_status'])) {
            $sanitized['sync_order_status'] = array_map('sanitize_text_field', $input['sync_order_status']);
        }
        
        return $sanitized;
    }
    
    /**
     * Admin page display
     */
    public function admin_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        
        include WC_SHEETS_SYNC_PLUGIN_PATH . 'admin/partials/admin-display.php';
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        check_admin_referer('wc_sheets_sync_settings', 'wc_sheets_sync_nonce');
        
        $options = array();
        
        // Basic settings
        if (isset($_POST['default_sheet_id'])) {
            $options['default_sheet_id'] = sanitize_text_field($_POST['default_sheet_id']);
        }
        
        if (isset($_POST['sync_enabled'])) {
            $options['sync_enabled'] = true;
        } else {
            $options['sync_enabled'] = false;
        }
        
        if (isset($_POST['header_row'])) {
            $options['header_row'] = true;
        } else {
            $options['header_row'] = false;
        }
        
        // Selected fields
        if (isset($_POST['selected_fields']) && is_array($_POST['selected_fields'])) {
            $options['selected_fields'] = array_map('sanitize_text_field', $_POST['selected_fields']);
        } else {
            $options['selected_fields'] = array();
        }
        
        // Column mapping - this is the crucial part
        if (isset($_POST['column_mapping']) && is_array($_POST['column_mapping'])) {
            $options['column_mapping'] = array();
            foreach ($_POST['column_mapping'] as $field => $column) {
                $clean_field = sanitize_text_field($field);
                $clean_column = sanitize_text_field($column);
                if (!empty($clean_field)) {
                    $options['column_mapping'][$clean_field] = $clean_column;
                }
            }
        } else {
            $options['column_mapping'] = array();
        }
        
        // Order statuses
        if (isset($_POST['sync_order_status']) && is_array($_POST['sync_order_status'])) {
            $options['sync_order_status'] = array_map('sanitize_text_field', $_POST['sync_order_status']);
        } else {
            $options['sync_order_status'] = array('processing', 'completed');
        }
        
        // Product mappings
        if (isset($_POST['product_mappings']) && is_array($_POST['product_mappings'])) {
            $options['product_mappings'] = array();
            foreach ($_POST['product_mappings'] as $mapping) {
                if (!empty($mapping['product_id']) && !empty($mapping['sheet_id'])) {
                    $options['product_mappings'][] = array(
                        'product_id' => absint($mapping['product_id']),
                        'sheet_id' => sanitize_text_field($mapping['sheet_id'])
                    );
                }
            }
        } else {
            $options['product_mappings'] = array();
        }
        
        // Save options
        $result = update_option('wc_sheets_sync_options', $options);
        
        if ($result) {
            add_settings_error(
                'wc_sheets_sync_messages',
                'wc_sheets_sync_message',
                __('Settings saved successfully!', 'wc-google-sheets-sync'),
                'updated'
            );
        } else {
            add_settings_error(
                'wc_sheets_sync_messages',
                'wc_sheets_sync_message',
                __('No changes were made to the settings.', 'wc-google-sheets-sync'),
                'updated'
            );
        }
        
        // Debug: Log what was saved
        if (WP_DEBUG) {
            error_log('WC Sheets Sync - Settings saved: ' . print_r($options, true));
        }
    }
    
    /**
     * General section callback
     */
    public function general_section_callback() {
        echo '<p>' . __('Configure your Google Sheets integration settings.', 'wc-google-sheets-sync') . '</p>';
    }
    
    /**
     * Fields section callback
     */
    public function fields_section_callback() {
        echo '<p>' . __('Select which order fields to sync to Google Sheets.', 'wc-google-sheets-sync') . '</p>';
    }
    
    /**
     * Products section callback
     */
    public function products_section_callback() {
        echo '<p>' . __('Map specific products to different Google Sheets.', 'wc-google-sheets-sync') . '</p>';
    }
    
    /**
     * Get current options
     */
    public function get_options() {
        $defaults = array(
            'default_sheet_id' => '',
            'sync_enabled' => false,
            'selected_fields' => array('order_id', 'order_date', 'customer_name', 'customer_email', 'order_total'),
            'column_mapping' => array(), // This was missing!
            'product_mappings' => array(),
            'header_row' => true,
            'sync_order_status' => array('processing', 'completed')
        );
        
        $saved_options = get_option('wc_sheets_sync_options', array());
        $options = wp_parse_args($saved_options, $defaults);
        
        // Debug: Log what options are being returned
        if (WP_DEBUG) {
            error_log('WC Sheets Sync - Options retrieved: ' . print_r($options, true));
        }
        
        return $options;
    }
    
    /**
     * AJAX test connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $sheet_id = sanitize_text_field($_POST['sheet_id']);
        
        if (empty($sheet_id)) {
            $result = $this->sheets_api->test_connection();
        } else {
            $result = $this->sheets_api->test_connection($sheet_id);
        }
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * AJAX upload credentials
     */
    public function ajax_upload_credentials() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        if (!isset($_FILES['credentials_file'])) {
            wp_send_json_error(__('No file uploaded.', 'wc-google-sheets-sync'));
        }
        
        $file = $_FILES['credentials_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(__('File upload error.', 'wc-google-sheets-sync'));
        }
        
        $file_content = file_get_contents($file['tmp_name']);
        $result = $this->sheets_api->save_credentials($file_content);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(__('Credentials uploaded successfully!', 'wc-google-sheets-sync'));
        }
    }
    
    /**
     * AJAX get sheet info
     */
    public function ajax_get_sheet_info() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $sheet_id = sanitize_text_field($_POST['sheet_id']);
        
        if (empty($sheet_id)) {
            wp_send_json_error(__('Sheet ID is required.', 'wc-google-sheets-sync'));
        }
        
        $result = $this->sheets_api->get_sheet_info($sheet_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * AJAX test sheet write access
     */
    public function ajax_test_sheet_write() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $sheet_id = sanitize_text_field($_POST['sheet_id']);
        $sheet_title = sanitize_text_field($_POST['sheet_title']);
        
        if (empty($sheet_id)) {
            wp_send_json_error(__('Sheet ID is required.', 'wc-google-sheets-sync'));
        }
        
        $result = $this->sheets_api->test_sheet_write($sheet_id, $sheet_title);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success($result['message']);
        }
    }
    
    /**
     * AJAX manual sync
     */
    public function ajax_manual_sync() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $order_id = absint($_POST['order_id']);
        
        if (empty($order_id)) {
            wp_send_json_error(__('Order ID is required.', 'wc-google-sheets-sync'));
        }
        
        $order_sync = new WC_Sheets_Order_Sync($this->sheets_api, $this->field_mapper);
        $result = $order_sync->sync_order($order_id, true);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(__('Order synced successfully!', 'wc-google-sheets-sync'));
        }
    }
    
    /**
     * AJAX get sync statistics
     */
    public function ajax_get_sync_stats() {
        check_ajax_referer('wc_sheets_sync_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $order_sync = new WC_Sheets_Order_Sync($this->sheets_api, $this->field_mapper);
        $stats = $order_sync->get_sync_stats();
        
        wp_send_json_success($stats);
    }
}