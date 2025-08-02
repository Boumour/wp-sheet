<?php
if (!defined('ABSPATH')) {
    exit;
}

$options = $this->get_options();
$available_fields = $this->field_mapper->get_available_fields();
$field_categories = $this->field_mapper->get_field_categories();
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <?php settings_errors('wc_sheets_sync_messages'); ?>
    
    <div id="wc-sheets-sync-admin">
        <div class="nav-tab-wrapper">
            <a href="#general" class="nav-tab nav-tab-active" data-tab="general"><?php _e('General Settings', 'wc-google-sheets-sync'); ?></a>
            <a href="#credentials" class="nav-tab" data-tab="credentials"><?php _e('Credentials', 'wc-google-sheets-sync'); ?></a>
            <a href="#fields" class="nav-tab" data-tab="fields"><?php _e('Field Mapping', 'wc-google-sheets-sync'); ?></a>
            <a href="#products" class="nav-tab" data-tab="products"><?php _e('Product Mapping', 'wc-google-sheets-sync'); ?></a>
            <a href="#sync" class="nav-tab" data-tab="sync"><?php _e('Sync Status', 'wc-google-sheets-sync'); ?></a>
        </div>
        
        <form method="post" action="">
            <?php wp_nonce_field('wc_sheets_sync_settings', 'wc_sheets_sync_nonce'); ?>
            
            <!-- General Settings Tab -->
            <div id="general" class="tab-content active">
                <h2><?php _e('General Settings', 'wc-google-sheets-sync'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="sync_enabled"><?php _e('Enable Sync', 'wc-google-sheets-sync'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" id="sync_enabled" name="sync_enabled" value="1" <?php checked($options['sync_enabled']); ?> />
                            <p class="description"><?php _e('Enable automatic syncing of orders to Google Sheets', 'wc-google-sheets-sync'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="default_sheet_id"><?php _e('Default Sheet ID', 'wc-google-sheets-sync'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="default_sheet_id" name="default_sheet_id" value="<?php echo esc_attr($options['default_sheet_id']); ?>" class="regular-text" />
                            <button type="button" id="test-connection" class="button"><?php _e('Test Connection', 'wc-google-sheets-sync'); ?></button>
                            <p class="description"><?php _e('Default Google Sheet ID for all orders. Get this from the sheet URL.', 'wc-google-sheets-sync'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="header_row"><?php _e('Add Header Row', 'wc-google-sheets-sync'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" id="header_row" name="header_row" value="1" <?php checked($options['header_row']); ?> />
                            <p class="description"><?php _e('Automatically add a header row with field names to new sheets', 'wc-google-sheets-sync'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="sync_order_status"><?php _e('Sync Order Statuses', 'wc-google-sheets-sync'); ?></label>
                        </th>
                        <td>
                            <?php
                            $order_statuses = wc_get_order_statuses();
                            $selected_statuses = $options['sync_order_status'];
                            foreach ($order_statuses as $status => $label) {
                                $status_key = str_replace('wc-', '', $status);
                                $checked = in_array($status_key, $selected_statuses) ? 'checked' : '';
                                echo '<label><input type="checkbox" name="sync_order_status[]" value="' . esc_attr($status_key) . '" ' . $checked . '> ' . esc_html($label) . '</label><br>';
                            }
                            ?>
                            <p class="description"><?php _e('Select which order statuses should trigger sync to Google Sheets', 'wc-google-sheets-sync'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Credentials Tab -->
            <div id="credentials" class="tab-content">
                <?php include WC_SHEETS_SYNC_PLUGIN_PATH . 'admin/partials/credentials-upload.php'; ?>
            </div>
            
            <!-- Field Mapping Tab -->
            <div id="fields" class="tab-content">
                <?php include WC_SHEETS_SYNC_PLUGIN_PATH . 'admin/partials/field-mapping.php'; ?>
            </div>
            
            <!-- Product Mapping Tab -->
            <div id="products" class="tab-content">
                <h2><?php _e('Product-Specific Sheet Mapping', 'wc-google-sheets-sync'); ?></h2>
                <p><?php _e('Map specific products to different Google Sheets. If no mapping is found, the default sheet will be used.', 'wc-google-sheets-sync'); ?></p>
                
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Product', 'wc-google-sheets-sync'); ?></th>
                            <th><?php _e('Sheet ID', 'wc-google-sheets-sync'); ?></th>
                            <th><?php _e('Actions', 'wc-google-sheets-sync'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="product-mappings">
                        <?php
                        $product_mappings = $options['product_mappings'];
                        if (!empty($product_mappings)) {
                            foreach ($product_mappings as $index => $mapping) {
                                echo '<tr>';
                                echo '<td>';
                                wc_sheets_sync_render_product_select('product_mappings[' . $index . '][product_id]', $mapping['product_id']);
                                echo '</td>';
                                echo '<td><input type="text" name="product_mappings[' . $index . '][sheet_id]" value="' . esc_attr($mapping['sheet_id']) . '" class="regular-text" /></td>';
                                echo '<td><button type="button" class="button remove-mapping">' . __('Remove', 'wc-google-sheets-sync') . '</button></td>';
                                echo '</tr>';
                            }
                        }
                        ?>
                    </tbody>
                </table>
                
                <p>
                    <button type="button" id="add-product-mapping" class="button"><?php _e('Add Product Mapping', 'wc-google-sheets-sync'); ?></button>
                </p>
            </div>
            
            <!-- Sync Status Tab -->
            <div id="sync" class="tab-content">
                <h2><?php _e('Sync Status & Statistics', 'wc-google-sheets-sync'); ?></h2>
                
                <?php
                if (class_exists('WC_Sheets_Order_Sync') && isset($this->sheets_api) && isset($this->field_mapper)) {
                    $order_sync = new WC_Sheets_Order_Sync($this->sheets_api, $this->field_mapper);
                    $stats = $order_sync->get_sync_stats();
                } else {
                    $stats = array(
                        'total_orders' => 0,
                        'synced_orders' => 0,
                        'failed_syncs' => 0,
                        'sync_rate' => 0
                    );
                }
                ?>
                
                <div class="sync-stats">
                    <div class="stat-box">
                        <h3><?php echo esc_html($stats['total_orders']); ?></h3>
                        <p><?php _e('Total Orders', 'wc-google-sheets-sync'); ?></p>
                    </div>
                    <div class="stat-box">
                        <h3><?php echo esc_html($stats['synced_orders']); ?></h3>
                        <p><?php _e('Synced Orders', 'wc-google-sheets-sync'); ?></p>
                    </div>
                    <div class="stat-box">
                        <h3><?php echo esc_html($stats['failed_syncs']); ?></h3>
                        <p><?php _e('Failed Syncs', 'wc-google-sheets-sync'); ?></p>
                    </div>
                    <div class="stat-box">
                        <h3><?php echo esc_html($stats['sync_rate']); ?>%</h3>
                        <p><?php _e('Sync Rate', 'wc-google-sheets-sync'); ?></p>
                    </div>
                </div>
                
                <h3><?php _e('Manual Sync', 'wc-google-sheets-sync'); ?></h3>
                <p><?php _e('Manually sync a specific order to Google Sheets.', 'wc-google-sheets-sync'); ?></p>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="manual_sync_order_id"><?php _e('Order ID', 'wc-google-sheets-sync'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="manual_sync_order_id" class="small-text" />
                            <button type="button" id="manual-sync" class="button"><?php _e('Sync Order', 'wc-google-sheets-sync'); ?></button>
                        </td>
                    </tr>
                </table>
            </div>
            
            <?php submit_button(); ?>
        </form>
    </div>
</div>

<script type="text/template" id="product-mapping-template">
    <tr>
        <td><?php wc_sheets_sync_render_product_select('product_mappings[{{INDEX}}][product_id]', ''); ?></td>
        <td><input type="text" name="product_mappings[{{INDEX}}][sheet_id]" value="" class="regular-text" /></td>
        <td><button type="button" class="button remove-mapping"><?php _e('Remove', 'wc-google-sheets-sync'); ?></button></td>
    </tr>
</script>

<?php
// Helper function to render product select (moved outside of class)
function wc_sheets_sync_render_product_select($name, $selected = '') {
    $products = wc_get_products(array(
        'limit' => -1,
        'status' => 'publish'
    ));
    
    echo '<select name="' . esc_attr($name) . '" class="regular-text">';
    echo '<option value="">' . __('Select Product', 'wc-google-sheets-sync') . '</option>';
    
    foreach ($products as $product) {
        echo '<option value="' . esc_attr($product->get_id()) . '" ' . selected($selected, $product->get_id(), false) . '>';
        echo esc_html($product->get_name() . ' (#' . $product->get_id() . ')');
        echo '</option>';
    }
    
    echo '</select>';
}
?>