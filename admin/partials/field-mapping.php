<?php
if (!defined('ABSPATH')) {
    exit;
}

$field_categories = $this->field_mapper->get_field_categories();
$selected_fields = $options['selected_fields'];
$column_mapping = isset($options['column_mapping']) ? $options['column_mapping'] : array();

// Debug output
if (WP_DEBUG) {
    error_log('Field Mapping Debug - Selected Fields: ' . print_r($selected_fields, true));
    error_log('Field Mapping Debug - Column Mapping: ' . print_r($column_mapping, true));
}
?>

<h2><?php _e('Field Mapping & Column Assignment', 'wc-google-sheets-sync'); ?></h2>
<p><?php _e('Select which order fields to include in your Google Sheets and assign them to specific columns.', 'wc-google-sheets-sync'); ?></p>

<div class="field-mapping-container">
    <div class="field-selection-tools">
        <button type="button" id="select-all-fields" class="button"><?php _e('Select All', 'wc-google-sheets-sync'); ?></button>
        <button type="button" id="deselect-all-fields" class="button"><?php _e('Deselect All', 'wc-google-sheets-sync'); ?></button>
        <button type="button" id="toggle-categories" class="button"><?php _e('Expand/Collapse All', 'wc-google-sheets-sync'); ?></button>
        <button type="button" id="auto-assign-columns" class="button button-primary"><?php _e('Auto-Assign Columns', 'wc-google-sheets-sync'); ?></button>
        <button type="button" id="clear-column-assignments" class="button"><?php _e('Clear Column Assignments', 'wc-google-sheets-sync'); ?></button>
    </div>
    
    <div class="column-mapping-info">
        <h4><?php _e('📊 Column Mapping Overview', 'wc-google-sheets-sync'); ?></h4>
        <p><?php _e('Assign each field to a specific column in your Google Sheet. You can leave columns empty if needed.', 'wc-google-sheets-sync'); ?></p>
        <div id="column-preview">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>
    
    <div class="selected-fields-preview">
        <h4><?php _e('Selected Fields with Column Assignments', 'wc-google-sheets-sync'); ?></h4>
        <div id="selected-fields-list">
            <?php if (!empty($selected_fields)) : ?>
                <?php foreach ($selected_fields as $field) : ?>
                    <?php 
                    $field_label = isset($available_fields[$field]) ? $available_fields[$field] : $field;
                    $assigned_column = isset($column_mapping[$field]) ? $column_mapping[$field] : '';
                    ?>
                    <span class="selected-field-tag" data-field="<?php echo esc_attr($field); ?>" data-column="<?php echo esc_attr($assigned_column); ?>">
                        <span class="field-name"><?php echo esc_html($field_label); ?></span>
                        <span class="column-indicator"><?php echo $assigned_column ? 'Col ' . esc_html($assigned_column) : 'Auto'; ?></span>
                        <span class="remove-field" title="<?php _e('Remove field', 'wc-google-sheets-sync'); ?>">×</span>
                    </span>
                <?php endforeach; ?>
            <?php else : ?>
                <p class="no-fields-selected"><?php _e('No fields selected', 'wc-google-sheets-sync'); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="field-categories">
        <?php foreach ($field_categories as $category_key => $category) : ?>
            <div class="field-category" data-category="<?php echo esc_attr($category_key); ?>">
                <h4 class="category-header">
                    <span class="category-toggle" data-target="<?php echo esc_attr($category_key); ?>">▼</span>
                    <?php echo esc_html($category['label']); ?>
                    <span class="category-actions">
                        <button type="button" class="button-link select-category" data-category="<?php echo esc_attr($category_key); ?>"><?php _e('Select All', 'wc-google-sheets-sync'); ?></button> |
                        <button type="button" class="button-link deselect-category" data-category="<?php echo esc_attr($category_key); ?>"><?php _e('Deselect All', 'wc-google-sheets-sync'); ?></button>
                    </span>
                </h4>
                
                <div class="category-fields" id="category-<?php echo esc_attr($category_key); ?>">
                    <?php foreach ($category['fields'] as $field_key) : ?>
                        <?php if (isset($available_fields[$field_key])) : ?>
                            <div class="field-checkbox-container">
                                <label class="field-checkbox">
                                    <input 
                                        type="checkbox" 
                                        name="selected_fields[]" 
                                        value="<?php echo esc_attr($field_key); ?>"
                                        <?php checked(in_array($field_key, $selected_fields)); ?>
                                        data-field="<?php echo esc_attr($field_key); ?>"
                                        data-label="<?php echo esc_attr($available_fields[$field_key]); ?>"
                                    />
                                    <span class="field-label"><?php echo esc_html($available_fields[$field_key]); ?></span>
                                    <span class="field-key">(<?php echo esc_html($field_key); ?>)</span>
                                </label>
                                <div class="column-assignment" <?php echo in_array($field_key, $selected_fields) ? 'style="display: flex;"' : 'style="display: none;"'; ?>>
                                    <label><?php _e('Column:', 'wc-google-sheets-sync'); ?></label>
                                    <select name="column_mapping[<?php echo esc_attr($field_key); ?>]" class="column-select" data-field="<?php echo esc_attr($field_key); ?>">
                                        <option value=""><?php _e('Auto', 'wc-google-sheets-sync'); ?></option>
                                        <?php for ($i = 1; $i <= 26; $i++) : ?>
                                            <?php $col_letter = chr(64 + $i); ?>
                                            <option value="<?php echo $col_letter; ?>" <?php selected(isset($column_mapping[$field_key]) ? $column_mapping[$field_key] : '', $col_letter); ?>>
                                                <?php echo $col_letter; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="custom-fields-section">
        <h4><?php _e('Custom Fields', 'wc-google-sheets-sync'); ?></h4>
        <p><?php _e('Add custom fields or meta keys that are not listed above.', 'wc-google-sheets-sync'); ?></p>
        
        <div id="custom-fields-list">
            <?php
            // Show selected custom fields that aren't in the predefined list
            foreach ($selected_fields as $field) {
                if (!isset($available_fields[$field])) {
                    $assigned_column = isset($column_mapping[$field]) ? $column_mapping[$field] : '';
                    echo '<div class="custom-field-item">';
                    echo '<input type="hidden" name="selected_fields[]" value="' . esc_attr($field) . '" />';
                    echo '<input type="text" value="' . esc_attr($field) . '" class="regular-text" readonly />';
                    echo '<div class="column-assignment">';
                    echo '<label>' . __('Column:', 'wc-google-sheets-sync') . '</label>';
                    echo '<select name="column_mapping[' . esc_attr($field) . ']" class="column-select" data-field="' . esc_attr($field) . '">';
                    echo '<option value="">' . __('Auto', 'wc-google-sheets-sync') . '</option>';
                    for ($i = 1; $i <= 26; $i++) {
                        $col_letter = chr(64 + $i);
                        echo '<option value="' . $col_letter . '" ' . selected($assigned_column, $col_letter, false) . '>' . $col_letter . '</option>';
                    }
                    echo '</select>';
                    echo '</div>';
                    echo '<button type="button" class="button remove-custom-field">' . __('Remove', 'wc-google-sheets-sync') . '</button>';
                    echo '</div>';
                }
            }
            ?>
        </div>
        
        <div class="add-custom-field">
            <input type="text" id="new-custom-field" placeholder="<?php _e('Enter custom field name or meta key', 'wc-google-sheets-sync'); ?>" class="regular-text" />
            <select id="new-custom-field-column" class="column-select">
                <option value=""><?php _e('Auto-assign column', 'wc-google-sheets-sync'); ?></option>
                <?php for ($i = 1; $i <= 26; $i++) : ?>
                    <?php $col_letter = chr(64 + $i); ?>
                    <option value="<?php echo $col_letter; ?>"><?php echo $col_letter; ?></option>
                <?php endfor; ?>
            </select>
            <button type="button" id="add-custom-field" class="button"><?php _e('Add Custom Field', 'wc-google-sheets-sync'); ?></button>
        </div>
    </div>
    
    <div class="column-conflict-warning" id="column-conflict-warning" style="display: none;">
        <h4><?php _e('⚠️ Column Conflicts Detected', 'wc-google-sheets-sync'); ?></h4>
        <p><?php _e('Multiple fields are assigned to the same column. This may cause data to be overwritten.', 'wc-google-sheets-sync'); ?></p>
        <div id="conflict-details"></div>
        <button type="button" id="resolve-conflicts" class="button button-primary"><?php _e('Auto-Resolve Conflicts', 'wc-google-sheets-sync'); ?></button>
    </div>
    
    <div class="field-mapping-help">
        <h4><?php _e('Column Mapping Help', 'wc-google-sheets-sync'); ?></h4>
        <ul>
            <li><?php _e('Each field can be assigned to a specific column (A, B, C, etc.) in your Google Sheet.', 'wc-google-sheets-sync'); ?></li>
            <li><?php _e('Use "Auto" to let the system assign columns automatically based on selection order.', 'wc-google-sheets-sync'); ?></li>
            <li><?php _e('You can leave gaps between columns - empty columns will be skipped.', 'wc-google-sheets-sync'); ?></li>
            <li><?php _e('Avoid assigning multiple fields to the same column to prevent data conflicts.', 'wc-google-sheets-sync'); ?></li>
            <li><?php _e('Column assignments are saved with your settings and applied to all future syncs.', 'wc-google-sheets-sync'); ?></li>
        </ul>
    </div>
</div>

<!-- Debug Information (only visible when WP_DEBUG is true) -->
<?php if (WP_DEBUG) : ?>
<div class="debug-info" style="background: #f0f0f0; padding: 10px; margin: 20px 0; font-size: 11px;">
    <h5>Debug Information:</h5>
    <p><strong>Selected Fields:</strong> <?php echo implode(', ', $selected_fields); ?></p>
    <p><strong>Column Mapping:</strong> <?php echo json_encode($column_mapping); ?></p>
</div>
<?php endif; ?>