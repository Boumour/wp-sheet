<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Sheets_Order_Sync {
    
    private $sheets_api;
    private $field_mapper;
    
    public function __construct($sheets_api, $field_mapper) {
        $this->sheets_api = $sheets_api;
        $this->field_mapper = $field_mapper;
        
        add_action('woocommerce_new_order', array($this, 'handle_new_order'), 10, 1);
        add_action('woocommerce_order_status_changed', array($this, 'handle_status_change'), 10, 4);
        add_action('wc_sheets_sync_retry_failed', array($this, 'retry_failed_syncs'));
    }
    
    /**
     * Handle new order
     */
    public function handle_new_order($order_id) {
        $options = get_option('wc_sheets_sync_options', array());
        
        if (empty($options['sync_enabled'])) {
            return;
        }
        
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        // Check if we should sync based on order status
        $sync_statuses = isset($options['sync_order_status']) ? $options['sync_order_status'] : array('processing', 'completed');
        
        if (in_array($order->get_status(), $sync_statuses)) {
            $this->sync_order($order_id);
        }
    }
    
    /**
     * Handle order status change
     */
    public function handle_status_change($order_id, $old_status, $new_status, $order) {
        $options = get_option('wc_sheets_sync_options', array());
        
        if (empty($options['sync_enabled'])) {
            return;
        }
        
        $sync_statuses = isset($options['sync_order_status']) ? $options['sync_order_status'] : array('processing', 'completed');
        
        // Sync if the new status is in our sync list and it wasn't synced before
        if (in_array($new_status, $sync_statuses) && !$this->is_order_synced($order_id)) {
            $this->sync_order($order_id);
        }
    }
    
    /**
 * Sync order to Google Sheets
 */
public function sync_order($order_id, $force = false) {
    $order = wc_get_order($order_id);
    if (!$order) {
        return new WP_Error('invalid_order', 'Invalid order ID');
    }
    
    // Check if already synced (unless forced)
    if (!$force && $this->is_order_synced($order_id)) {
        return new WP_Error('already_synced', 'Order already synced');
    }
    
    // Get sheet ID for this order
    $sheet_id = $this->get_sheet_id_for_order($order);
    if (!$sheet_id) {
        return new WP_Error('no_sheet_id', 'No sheet ID configured for this order');
    }
    
    // Get options
    $options = get_option('wc_sheets_sync_options', array());
    $selected_fields = isset($options['selected_fields']) ? $options['selected_fields'] : array();
    $column_mapping = isset($options['column_mapping']) ? $options['column_mapping'] : array();
    
    if (empty($selected_fields)) {
        return new WP_Error('no_fields', 'No fields selected for sync');
    }
    
    // Create header row if needed
    if (!empty($options['header_row']) && !$this->sheet_has_header($sheet_id)) {
        $headers = $this->field_mapper->get_field_headers($selected_fields, $column_mapping);
        $this->sheets_api->create_header_row($sheet_id, $headers);
        update_option('wc_sheets_header_created_' . md5($sheet_id), true);
    }
    
    // Prepare data row with column mapping
    $row_data = $this->field_mapper->get_order_row_data($order, $selected_fields, $column_mapping);
    
    // Sync to Google Sheets
    $result = $this->sheets_api->append_to_sheet($sheet_id, 'A:Z', array($row_data));
    
    if (is_wp_error($result)) {
        // Log failed sync for retry
        $this->log_failed_sync($order_id, $sheet_id, $row_data, $result->get_error_message());
        $order->add_order_note(
            sprintf(__('Failed to sync to Google Sheets: %s', 'wc-google-sheets-sync'), $result->get_error_message())
        );
        return $result;
    } else {
        // Mark as synced
        $this->mark_order_synced($order_id, $sheet_id);
        $order->add_order_note(__('Order successfully synced to Google Sheets with custom column mapping.', 'wc-google-sheets-sync'));
        
        // Remove from failed log if it was there
        $this->remove_failed_sync($order_id);
        
        return $result;
    }
}
    
    /**
     * Get sheet ID for order
     */
    private function get_sheet_id_for_order($order) {
        $options = get_option('wc_sheets_sync_options', array());
        $product_mappings = isset($options['product_mappings']) ? $options['product_mappings'] : array();
        
        // Check for product-specific mapping
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            
            foreach ($product_mappings as $mapping) {
                if ($mapping['product_id'] == $product_id) {
                    return $mapping['sheet_id'];
                }
            }
        }
        
        // Return default sheet ID
        return isset($options['default_sheet_id']) ? $options['default_sheet_id'] : '';
    }
    
    /**
     * Check if order is already synced
     */
    private function is_order_synced($order_id) {
        return get_post_meta($order_id, '_wc_sheets_synced', true) === 'yes';
    }
    
    /**
     * Mark order as synced
     */
    private function mark_order_synced($order_id, $sheet_id) {
        update_post_meta($order_id, '_wc_sheets_synced', 'yes');
        update_post_meta($order_id, '_wc_sheets_sheet_id', $sheet_id);
        update_post_meta($order_id, '_wc_sheets_sync_time', current_time('mysql'));
    }
    
    /**
     * Check if sheet has header row
     */
    private function sheet_has_header($sheet_id) {
        $header_check = get_transient('wc_sheets_header_' . md5($sheet_id));
        
        if ($header_check !== false) {
            return $header_check === 'yes';
        }
        
        // This is a simplified check - you might want to implement actual header detection
        $has_header = get_option('wc_sheets_header_created_' . md5($sheet_id), false);
        
        set_transient('wc_sheets_header_' . md5($sheet_id), $has_header ? 'yes' : 'no', HOUR_IN_SECONDS);
        
        return $has_header;
    }
    
    /**
     * Log failed sync for retry
     */
    private function log_failed_sync($order_id, $sheet_id, $data, $error) {
        $failed_syncs = get_option('wc_sheets_failed_syncs', array());
        
        $failed_syncs[$order_id] = array(
            'order_id' => $order_id,
            'sheet_id' => $sheet_id,
            'data' => $data,
            'error' => $error,
            'timestamp' => current_time('timestamp'),
            'retry_count' => isset($failed_syncs[$order_id]['retry_count']) ? $failed_syncs[$order_id]['retry_count'] + 1 : 1
        );
        
        update_option('wc_sheets_failed_syncs', $failed_syncs);
        
        // Schedule retry
        if (!wp_next_scheduled('wc_sheets_sync_retry_failed')) {
            wp_schedule_event(time() + 300, 'hourly', 'wc_sheets_sync_retry_failed'); // Retry in 5 minutes, then hourly
        }
    }
    
    /**
     * Remove failed sync log
     */
    private function remove_failed_sync($order_id) {
        $failed_syncs = get_option('wc_sheets_failed_syncs', array());
        
        if (isset($failed_syncs[$order_id])) {
            unset($failed_syncs[$order_id]);
            update_option('wc_sheets_failed_syncs', $failed_syncs);
        }
    }
    
    /**
     * Retry failed syncs
     */
    public function retry_failed_syncs() {
        $failed_syncs = get_option('wc_sheets_failed_syncs', array());
        
        if (empty($failed_syncs)) {
            return;
        }
        
        foreach ($failed_syncs as $order_id => $sync_data) {
            // Skip if too many retries
            if ($sync_data['retry_count'] >= 5) {
                continue;
            }
            
            // Skip if too recent
            if ((current_time('timestamp') - $sync_data['timestamp']) < 300) {
                continue;
            }
            
            // Retry sync
            $result = $this->sync_order($order_id, true);
            
            if (!is_wp_error($result)) {
                WC_Sheets_Sync::instance()->log("Successfully retried sync for order {$order_id}");
            }
        }
    }
    
    /**
     * Get sync statistics
     */
    public function get_sync_stats() {
        global $wpdb;
        
        $total_orders = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'shop_order' AND post_status != 'trash'"
        );
        
        $synced_orders = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_wc_sheets_synced' AND meta_value = 'yes'"
        );
        
        $failed_syncs = get_option('wc_sheets_failed_syncs', array());
        
        return array(
            'total_orders' => $total_orders,
            'synced_orders' => $synced_orders,
            'failed_syncs' => count($failed_syncs),
            'sync_rate' => $total_orders > 0 ? round(($synced_orders / $total_orders) * 100, 2) : 0
        );
    }
}