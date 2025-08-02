<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Sheets_Field_Mapper {
    
    /**
     * Get available fields for mapping
     */
    public function get_available_fields() {
        return array(
            'order_id' => __('Order ID', 'wc-google-sheets-sync'),
            'order_number' => __('Order Number', 'wc-google-sheets-sync'),
            'order_date' => __('Order Date', 'wc-google-sheets-sync'),
            'order_time' => __('Order Time', 'wc-google-sheets-sync'),
            'order_status' => __('Order Status', 'wc-google-sheets-sync'),
            'customer_id' => __('Customer ID', 'wc-google-sheets-sync'),
            'customer_name' => __('Customer Name', 'wc-google-sheets-sync'),
            'customer_first_name' => __('Customer First Name', 'wc-google-sheets-sync'),
            'customer_last_name' => __('Customer Last Name', 'wc-google-sheets-sync'),
            'customer_email' => __('Customer Email', 'wc-google-sheets-sync'),
            'customer_phone' => __('Customer Phone', 'wc-google-sheets-sync'),
            'customer_company' => __('Customer Company', 'wc-google-sheets-sync'),
            'billing_address_1' => __('Billing Address 1', 'wc-google-sheets-sync'),
            'billing_address_2' => __('Billing Address 2', 'wc-google-sheets-sync'),
            'billing_city' => __('Billing City', 'wc-google-sheets-sync'),
            'billing_state' => __('Billing State', 'wc-google-sheets-sync'),
            'billing_postcode' => __('Billing Postcode', 'wc-google-sheets-sync'),
            'billing_country' => __('Billing Country', 'wc-google-sheets-sync'),
            'billing_full_address' => __('Billing Full Address', 'wc-google-sheets-sync'),
            'shipping_address_1' => __('Shipping Address 1', 'wc-google-sheets-sync'),
            'shipping_address_2' => __('Shipping Address 2', 'wc-google-sheets-sync'),
            'shipping_city' => __('Shipping City', 'wc-google-sheets-sync'),
            'shipping_state' => __('Shipping State', 'wc-google-sheets-sync'),
            'shipping_postcode' => __('Shipping Postcode', 'wc-google-sheets-sync'),
            'shipping_country' => __('Shipping Country', 'wc-google-sheets-sync'),
            'shipping_full_address' => __('Shipping Full Address', 'wc-google-sheets-sync'),
            'order_subtotal' => __('Order Subtotal', 'wc-google-sheets-sync'),
            'order_tax' => __('Order Tax', 'wc-google-sheets-sync'),
            'order_shipping' => __('Order Shipping', 'wc-google-sheets-sync'),
            'order_discount' => __('Order Discount', 'wc-google-sheets-sync'),
            'order_total' => __('Order Total', 'wc-google-sheets-sync'),
            'order_currency' => __('Order Currency', 'wc-google-sheets-sync'),
            'payment_method' => __('Payment Method', 'wc-google-sheets-sync'),
            'payment_method_title' => __('Payment Method Title', 'wc-google-sheets-sync'),
            'transaction_id' => __('Transaction ID', 'wc-google-sheets-sync'),
            'shipping_method' => __('Shipping Method', 'wc-google-sheets-sync'),
            'coupon_codes' => __('Coupon Codes', 'wc-google-sheets-sync'),
            'product_names' => __('Product Names', 'wc-google-sheets-sync'),
            'product_skus' => __('Product SKUs', 'wc-google-sheets-sync'),
            'product_categories' => __('Product Categories', 'wc-google-sheets-sync'),
            'product_details' => __('Product Details (Name x Qty)', 'wc-google-sheets-sync'),
            'order_notes' => __('Order Notes', 'wc-google-sheets-sync'),
            'customer_notes' => __('Customer Notes', 'wc-google-sheets-sync'),
            'user_agent' => __('User Agent', 'wc-google-sheets-sync'),
            'customer_ip' => __('Customer IP Address', 'wc-google-sheets-sync'),
            'order_source' => __('Order Source', 'wc-google-sheets-sync'),
            'order_created_via' => __('Order Created Via', 'wc-google-sheets-sync'),
            'date_completed' => __('Date Completed', 'wc-google-sheets-sync'),
            'date_paid' => __('Date Paid', 'wc-google-sheets-sync'),
        );
    }
    
    /**
     * Get field headers for selected fields with column mapping
     */
    public function get_field_headers($selected_fields, $column_mapping = array()) {
        $available_fields = $this->get_available_fields();
        $headers = array();
        
        if (!empty($column_mapping)) {
            // Use column mapping to create headers array
            $max_column = $this->get_max_column($column_mapping);
            
            // Initialize headers array with empty values
            for ($i = 0; $i < $max_column; $i++) {
                $headers[$i] = '';
            }
            
            // Fill headers based on column mapping
            foreach ($selected_fields as $field) {
                if (isset($column_mapping[$field])) {
                    $column_index = ord($column_mapping[$field]) - ord('A');
                    $field_label = isset($available_fields[$field]) ? $available_fields[$field] : $field;
                    $headers[$column_index] = $field_label;
                }
            }
            
            // Remove trailing empty headers
            while (end($headers) === '' && count($headers) > 0) {
                array_pop($headers);
            }
        } else {
            // Default behavior - headers in selection order
            foreach ($selected_fields as $field) {
                $headers[] = isset($available_fields[$field]) ? $available_fields[$field] : $field;
            }
        }
        
        return $headers;
    }
    
    /**
     * Get data row for order with column mapping
     */
    public function get_order_row_data($order, $selected_fields, $column_mapping = array()) {
        $row_data = array();
        
        if (!empty($column_mapping)) {
            // Use column mapping to create row data array
            $max_column = $this->get_max_column($column_mapping);
            
            // Initialize row data array with empty values
            for ($i = 0; $i < $max_column; $i++) {
                $row_data[$i] = '';
            }
            
            // Fill data based on column mapping
            foreach ($selected_fields as $field) {
                if (isset($column_mapping[$field])) {
                    $column_index = ord($column_mapping[$field]) - ord('A');
                    $row_data[$column_index] = $this->get_field_value($order, $field);
                }
            }
            
            // Remove trailing empty cells
            while (end($row_data) === '' && count($row_data) > 0) {
                array_pop($row_data);
            }
        } else {
            // Default behavior - data in selection order
            foreach ($selected_fields as $field) {
                $row_data[] = $this->get_field_value($order, $field);
            }
        }
        
        return $row_data;
    }
    
    /**
     * Get maximum column index from column mapping
     */
    private function get_max_column($column_mapping) {
        $max_column = 0;
        
        foreach ($column_mapping as $field => $column) {
            if (!empty($column)) {
                $column_index = ord($column) - ord('A') + 1;
                $max_column = max($max_column, $column_index);
            }
        }
        
        return $max_column;
    }
    
    /**
     * Validate column mapping
     */
    public function validate_column_mapping($selected_fields, $column_mapping) {
        $conflicts = array();
        $column_usage = array();
        
        foreach ($selected_fields as $field) {
            if (isset($column_mapping[$field]) && !empty($column_mapping[$field])) {
                $column = $column_mapping[$field];
                
                if (!isset($column_usage[$column])) {
                    $column_usage[$column] = array();
                }
                $column_usage[$column][] = $field;
            }
        }
        
        // Find conflicts (multiple fields assigned to same column)
        foreach ($column_usage as $column => $fields) {
            if (count($fields) > 1) {
                $conflicts[] = array(
                    'column' => $column,
                    'fields' => $fields
                );
            }
        }
        
        return array(
            'valid' => empty($conflicts),
            'conflicts' => $conflicts
        );
    }
    
    /**
     * Auto-resolve column mapping conflicts
     */
    public function auto_resolve_column_mapping($selected_fields, $column_mapping) {
        $resolved_mapping = array();
        $column_index = 0;
        
        foreach ($selected_fields as $field) {
            $column_letter = chr(ord('A') + $column_index);
            $resolved_mapping[$field] = $column_letter;
            $column_index++;
        }
        
        return $resolved_mapping;
    }
    
    /**
     * Get field value from order
     */
    public function get_field_value($order, $field) {
        if (!$order || !is_a($order, 'WC_Order')) {
            return '';
        }
        
        switch ($field) {
            case 'order_id':
                return $order->get_id();
                
            case 'order_number':
                return $order->get_order_number();
                
            case 'order_date':
                $date = $order->get_date_created();
                return $date ? $date->format('Y-m-d') : '';
                
            case 'order_time':
                $date = $order->get_date_created();
                return $date ? $date->format('H:i:s') : '';
                
            case 'order_status':
                return $order->get_status();
                
            case 'customer_id':
                return $order->get_customer_id();
                
            case 'customer_name':
                return trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
                
            case 'customer_first_name':
                return $order->get_billing_first_name();
                
            case 'customer_last_name':
                return $order->get_billing_last_name();
                
            case 'customer_email':
                return $order->get_billing_email();
                
            case 'customer_phone':
                return $order->get_billing_phone();
                
            case 'customer_company':
                return $order->get_billing_company();
                
            case 'billing_address_1':
                return $order->get_billing_address_1();
                
            case 'billing_address_2':
                return $order->get_billing_address_2();
                
            case 'billing_city':
                return $order->get_billing_city();
                
            case 'billing_state':
                return $order->get_billing_state();
                
            case 'billing_postcode':
                return $order->get_billing_postcode();
                
            case 'billing_country':
                return $order->get_billing_country();
                
            case 'billing_full_address':
                return $order->get_formatted_billing_address();
                
            case 'shipping_address_1':
                return $order->get_shipping_address_1();
                
            case 'shipping_address_2':
                return $order->get_shipping_address_2();
                
            case 'shipping_city':
                return $order->get_shipping_city();
                
            case 'shipping_state':
                return $order->get_shipping_state();
                
            case 'shipping_postcode':
                return $order->get_shipping_postcode();
                
            case 'shipping_country':
                return $order->get_shipping_country();
                
            case 'shipping_full_address':
                return $order->get_formatted_shipping_address();
                
            case 'order_subtotal':
                return $order->get_subtotal();
                
            case 'order_tax':
                return $order->get_total_tax();
                
            case 'order_shipping':
                return $order->get_shipping_total();
                
            case 'order_discount':
                return $order->get_total_discount();
                
            case 'order_total':
                return $order->get_total();
                
            case 'order_currency':
                return $order->get_currency();
                
            case 'payment_method':
                return $order->get_payment_method();
                
            case 'payment_method_title':
                return $order->get_payment_method_title();
                
            case 'transaction_id':
                return $order->get_transaction_id();
                
            case 'shipping_method':
                $shipping_methods = array();
                foreach ($order->get_shipping_methods() as $shipping_method) {
                    $shipping_methods[] = $shipping_method->get_method_title();
                }
                return implode(', ', $shipping_methods);
                
            case 'coupon_codes':
                return implode(', ', $order->get_coupon_codes());
                
            case 'product_names':
                $product_names = array();
                foreach ($order->get_items() as $item) {
                    $product_names[] = $item->get_name();
                }
                return implode(', ', $product_names);
                
            case 'product_skus':
                $product_skus = array();
                foreach ($order->get_items() as $item) {
                    $product = $item->get_product();
                    if ($product && $product->get_sku()) {
                        $product_skus[] = $product->get_sku();
                    }
                }
                return implode(', ', $product_skus);
                
            case 'product_categories':
                $categories = array();
                foreach ($order->get_items() as $item) {
                    $product = $item->get_product();
                    if ($product) {
                        $product_categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'names'));
                        $categories = array_merge($categories, $product_categories);
                    }
                }
                return implode(', ', array_unique($categories));
                
            case 'product_details':
                $product_details = array();
                foreach ($order->get_items() as $item) {
                    $product_details[] = $item->get_name() . ' x ' . $item->get_quantity();
                }
                return implode(', ', $product_details);
                
            case 'order_notes':
                $notes = wc_get_order_notes(array('order_id' => $order->get_id(), 'type' => 'internal'));
                $note_texts = array();
                foreach ($notes as $note) {
                    $note_texts[] = strip_tags($note->content);
                }
                return implode(' | ', $note_texts);
                
            case 'customer_notes':
                return $order->get_customer_note();
                
            case 'user_agent':
                return $order->get_meta('_customer_user_agent');
                
            case 'customer_ip':
                return $order->get_customer_ip_address();
                
            case 'order_source':
                return $order->get_meta('_order_source');
                
            case 'order_created_via':
                return $order->get_created_via();
                
            case 'date_completed':
                $date = $order->get_date_completed();
                return $date ? $date->format('Y-m-d H:i:s') : '';
                
            case 'date_paid':
                $date = $order->get_date_paid();
                return $date ? $date->format('Y-m-d H:i:s') : '';
                
            default:
                // Allow custom fields
                $custom_value = apply_filters('wc_sheets_sync_custom_field_value', '', $order, $field);
                if ($custom_value !== '') {
                    return $custom_value;
                }
                
                // Try to get as meta field
                return $order->get_meta($field);
        }
    }
    
    /**
     * Get field categories for organization
     */
    public function get_field_categories() {
        return array(
            'order_info' => array(
                'label' => __('Order Information', 'wc-google-sheets-sync'),
                'fields' => array('order_id', 'order_number', 'order_date', 'order_time', 'order_status', 'order_created_via', 'date_completed', 'date_paid')
            ),
            'customer_info' => array(
                'label' => __('Customer Information', 'wc-google-sheets-sync'),
                'fields' => array('customer_id', 'customer_name', 'customer_first_name', 'customer_last_name', 'customer_email', 'customer_phone', 'customer_company')
            ),
            'billing_info' => array(
                'label' => __('Billing Information', 'wc-google-sheets-sync'),
                'fields' => array('billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode', 'billing_country', 'billing_full_address')
            ),
            'shipping_info' => array(
                'label' => __('Shipping Information', 'wc-google-sheets-sync'),
                'fields' => array('shipping_address_1', 'shipping_address_2', 'shipping_city', 'shipping_state', 'shipping_postcode', 'shipping_country', 'shipping_full_address', 'shipping_method')
            ),
            'financial_info' => array(
                'label' => __('Financial Information', 'wc-google-sheets-sync'),
                'fields' => array('order_subtotal', 'order_tax', 'order_shipping', 'order_discount', 'order_total', 'order_currency', 'payment_method', 'payment_method_title', 'transaction_id')
            ),
            'product_info' => array(
                'label' => __('Product Information', 'wc-google-sheets-sync'),
                'fields' => array('product_names', 'product_skus', 'product_categories', 'product_details', 'coupon_codes')
            ),
            'additional_info' => array(
                'label' => __('Additional Information', 'wc-google-sheets-sync'),
                'fields' => array('order_notes', 'customer_notes', 'user_agent', 'customer_ip', 'order_source')
            )
        );
    }
}