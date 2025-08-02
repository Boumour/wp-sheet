<?php
if (!defined('ABSPATH')) {
    exit;
}

$credentials_exist = $this->sheets_api->credentials_exist();
$service_account_info = $this->sheets_api->get_service_account_info();
?>

<h2><?php _e('Google Sheets API Credentials', 'wc-google-sheets-sync'); ?></h2>

<div class="credentials-status">
    <?php if ($credentials_exist) : ?>
        <div class="notice notice-success">
            <p><strong><?php _e('✓ Credentials Status:', 'wc-google-sheets-sync'); ?></strong> <?php _e('Google Sheets API credentials are uploaded and configured.', 'wc-google-sheets-sync'); ?></p>
        </div>
        
        <?php if ($service_account_info) : ?>
        <div class="service-account-info">
            <h3><?php _e('Current Service Account Information', 'wc-google-sheets-sync'); ?></h3>
            <table class="form-table">
                <tr>
                    <th><?php _e('Project ID:', 'wc-google-sheets-sync'); ?></th>
                    <td><code><?php echo esc_html($service_account_info['project_id']); ?></code></td>
                </tr>
                <tr>
                    <th><?php _e('Service Account Email:', 'wc-google-sheets-sync'); ?></th>
                    <td><code><?php echo esc_html($service_account_info['client_email']); ?></code></td>
                </tr>
            </table>
            <div class="highlight">
                <p><strong>📧 Important:</strong> Make sure your Google Sheets are shared with this email address:</p>
                <p><code style="font-size: 14px; padding: 8px; display: inline-block; background: #f1f1f1; border-radius: 3px;"><?php echo esc_html($service_account_info['client_email']); ?></code></p>
                <p><small>Give it "Editor" permissions in your Google Sheet sharing settings.</small></p>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="connection-test-section">
            <h3><?php _e('API Connection Test', 'wc-google-sheets-sync'); ?></h3>
            <p><?php _e('Test if your credentials can access Google Sheets API:', 'wc-google-sheets-sync'); ?></p>
            <button type="button" id="test-auth" class="button button-primary"><?php _e('Test Authentication', 'wc-google-sheets-sync'); ?></button>
            <div id="auth-test-result"></div>
        </div>
        
        <div class="sheet-test-section">
            <h3><?php _e('Configure Your Google Sheet', 'wc-google-sheets-sync'); ?></h3>
            <p><?php _e('Enter your Google Sheet ID to see available sheets/tabs and configure access:', 'wc-google-sheets-sync'); ?></p>
            
            <div class="sheet-id-input">
                <input type="text" id="test-sheet-id" placeholder="<?php _e('Paste your Google Sheet ID here', 'wc-google-sheets-sync'); ?>" class="regular-text" />
                <button type="button" id="test-sheet-access" class="button button-primary"><?php _e('Load Sheet Info', 'wc-google-sheets-sync'); ?></button>
            </div>
            
            <div class="sheet-id-help">
                <p><strong><?php _e('How to get your Google Sheet ID:', 'wc-google-sheets-sync'); ?></strong></p>
                <p><?php _e('1. Open your Google Sheet in your browser', 'wc-google-sheets-sync'); ?></p>
                <p><?php _e('2. Copy the ID from the URL between "/d/" and "/edit":', 'wc-google-sheets-sync'); ?></p>
                <code>https://docs.google.com/spreadsheets/d/<span style="background: #ffeb3b; padding: 2px;">1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms</span>/edit#gid=0</code>
            </div>
            
            <div id="sheet-test-result"></div>
            <div id="sheet-selector"></div>
        </div>
        
    <?php else : ?>
        <div class="notice notice-warning">
            <p><strong><?php _e('⚠ Credentials Status:', 'wc-google-sheets-sync'); ?></strong> <?php _e('Google Sheets API credentials are not configured. Please upload your service account credentials file below.', 'wc-google-sheets-sync'); ?></p>
        </div>
    <?php endif; ?>
</div>

<div class="credentials-setup">
    <h3><?php _e('🚀 Quick Setup Guide', 'wc-google-sheets-sync'); ?></h3>
    
    <div class="setup-steps">
        <div class="step">
            <h4><?php _e('Step 1: Google Cloud Console Setup', 'wc-google-sheets-sync'); ?></h4>
            <ol>
                <li>
                    <?php _e('Go to', 'wc-google-sheets-sync'); ?> 
                    <a href="https://console.cloud.google.com/" target="_blank" class="button button-small">Google Cloud Console</a>
                </li>
                <li><?php _e('Create a new project or select an existing one', 'wc-google-sheets-sync'); ?></li>
                <li>
                    <?php _e('Enable Google Sheets API:', 'wc-google-sheets-sync'); ?>
                    <a href="https://console.cloud.google.com/apis/library/sheets.googleapis.com" target="_blank" class="button button-small">Enable API</a>
                </li>
            </ol>
        </div>
        
        <div class="step">
            <h4><?php _e('Step 2: Create Service Account', 'wc-google-sheets-sync'); ?></h4>
            <ol>
                <li>
                    <?php _e('Go to IAM & Admin → Service Accounts:', 'wc-google-sheets-sync'); ?>
                    <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" class="button button-small">Service Accounts</a>
                </li>
                <li><?php _e('Click "Create Service Account"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Enter name: "WooCommerce Sheets Sync"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Click "Create and Continue"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Skip optional steps and click "Done"', 'wc-google-sheets-sync'); ?></li>
            </ol>
        </div>
        
        <div class="step">
            <h4><?php _e('Step 3: Generate JSON Key', 'wc-google-sheets-sync'); ?></h4>
            <ol>
                <li><?php _e('Click on your service account from the list', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Go to the "Keys" tab', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Click "Add Key" → "Create New Key"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Select "JSON" format and click "Create"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('The JSON file will download automatically', 'wc-google-sheets-sync'); ?></li>
            </ol>
        </div>
        
        <div class="step step-important">
            <h4><?php _e('Step 4: Share Your Google Sheet (CRITICAL!)', 'wc-google-sheets-sync'); ?></h4>
            <ol>
                <li><?php _e('Open your JSON credentials file and find the "client_email" field', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Copy this email address (looks like: service@project.iam.gserviceaccount.com)', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Open your Google Sheet', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Click the "Share" button (top right)', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Paste the service account email', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Set permissions to "Editor"', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('Uncheck "Notify people" and click "Send"', 'wc-google-sheets-sync'); ?></li>
            </ol>
            <div class="notice notice-info">
                <p><strong><?php _e('🔥 This step is critical!', 'wc-google-sheets-sync'); ?></strong> <?php _e('Without sharing the sheet with the service account, you\'ll get permission errors.', 'wc-google-sheets-sync'); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="api-permission-section">
    <h3><?php _e('🔧 Quick Links for Google Cloud Setup', 'wc-google-sheets-sync'); ?></h3>
    <div class="quick-links">
        <a href="https://console.cloud.google.com/apis/library/sheets.googleapis.com" target="_blank" class="button button-primary">
            <?php _e('Enable Sheets API', 'wc-google-sheets-sync'); ?>
        </a>
        <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" class="button button-primary">
            <?php _e('Create Service Account', 'wc-google-sheets-sync'); ?>
        </a>
        <a href="https://console.cloud.google.com/" target="_blank" class="button">
            <?php _e('Google Cloud Console', 'wc-google-sheets-sync'); ?>
        </a>
    </div>
</div>

<table class="form-table">
    <tr>
        <th scope="row">
            <label for="credentials_file"><?php _e('Upload Credentials File', 'wc-google-sheets-sync'); ?></label>
        </th>
        <td>
            <input type="file" id="credentials_file" name="credentials_file" accept=".json" />
            <button type="button" id="upload-credentials" class="button button-primary"><?php _e('Upload & Test', 'wc-google-sheets-sync'); ?></button>
            <p class="description"><?php _e('Upload the JSON credentials file downloaded from Google Cloud Console.', 'wc-google-sheets-sync'); ?></p>
            <div id="upload-result"></div>
        </td>
    </tr>
</table>

<div class="troubleshooting-section">
    <h3><?php _e('🔍 Troubleshooting Common Issues', 'wc-google-sheets-sync'); ?></h3>
    
    <div class="troubleshooting-grid">
        <div class="troubleshooting-item">
            <h4><?php _e('❌ "The caller does not have permission"', 'wc-google-sheets-sync'); ?></h4>
            <ul>
                <li><?php _e('✓ Check: Google Sheets API is enabled in your Google Cloud project', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: Your Google Sheet is shared with the service account email', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: Service account has "Editor" permissions on the sheet', 'wc-google-sheets-sync'); ?></li>
            </ul>
        </div>
        
        <div class="troubleshooting-item">
            <h4><?php _e('❌ "Requested entity was not found"', 'wc-google-sheets-sync'); ?></h4>
            <ul>
                <li><?php _e('✓ Check: Google Sheet ID is correct (copy from URL)', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: Sheet exists and is not deleted', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: Sheet is shared with service account', 'wc-google-sheets-sync'); ?></li>
            </ul>
        </div>
        
        <div class="troubleshooting-item">
            <h4><?php _e('❌ "Invalid JSON credentials"', 'wc-google-sheets-sync'); ?></h4>
            <ul>
                <li><?php _e('✓ Check: Downloaded file is complete (not truncated)', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: File is for a service account (not OAuth)', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check: File contains all required fields', 'wc-google-sheets-sync'); ?></li>
            </ul>
        </div>
        
        <div class="troubleshooting-item">
            <h4><?php _e('❌ "API quota exceeded"', 'wc-google-sheets-sync'); ?></h4>
            <ul>
                <li><?php _e('✓ Wait a few minutes and try again', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Check Google Cloud Console for quota limits', 'wc-google-sheets-sync'); ?></li>
                <li><?php _e('✓ Consider upgrading your Google Cloud plan', 'wc-google-sheets-sync'); ?></li>
            </ul>
        </div>
    </div>
</div>

<div class="service-account-info" id="service-account-info" style="display: none;">
    <h3><?php _e('📋 Service Account Information', 'wc-google-sheets-sync'); ?></h3>
    <div id="service-account-details"></div>
</div>

<style>
.credentials-status {
    margin-bottom: 20px;
}

.setup-steps {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 20px;
    margin: 15px 0;
}

.step {
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.step:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.step h4 {
    color: #0073aa;
    margin-bottom: 10px;
}

.step-important {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    padding: 15px;
    border-radius: 5px;
}

.step-important h4 {
    color: #856404;
}

.troubleshooting-section {
    background: #f0f8ff;
    border: 1px solid #b3d9ff;
    border-radius: 5px;
    padding: 20px;
    margin-top: 20px;
}

.troubleshooting-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 15px;
}

.troubleshooting-item {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 15px;
}

.troubleshooting-item h4 {
    color: #d63384;
    margin-bottom: 8px;
    font-size: 14px;
}

.troubleshooting-item ul {
    margin: 0;
    padding-left: 20px;
}

.troubleshooting-item li {
    margin-bottom: 5px;
    font-size: 13px;
}

.connection-test-section,
.sheet-test-section {
    background: #fff;
    border: 1px solid #ddd;
    padding: 15px;
    border-radius: 5px;
    margin: 15px 0;
}

.sheet-id-input {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 15px;
}

.sheet-id-input input {
    flex: 1;
}

.sheet-id-help {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    padding: 15px;
    border-radius: 3px;
    margin: 10px 0;
}

.sheet-id-help code {
    display: block;
    background: #fff;
    padding: 8px;
    border-radius: 3px;
    margin-top: 8px;
    font-family: 'Courier New', monospace;
    font-size: 13px;
}

.api-permission-section {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 5px;
    padding: 20px;
    margin: 20px 0;
}

.api-permission-section h3 {
    color: #856404;
    margin-top: 0;
}

.quick-links {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.quick-links .button {
    margin-bottom: 5px;
}

.service-account-info {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    border-radius: 5px;
    padding: 15px;
    margin-top: 20px;
}

.service-account-info .form-table th {
    width: 200px;
    font-weight: 600;
}

.service-account-info code {
    background: #f1f1f1;
    padding: 4px 8px;
    border-radius: 3px;
    color: #d63384;
    font-weight: bold;
    font-size: 13px;
}

#auth-test-result,
#sheet-test-result,
#upload-result {
    margin-top: 10px;
    padding: 10px;
    border-radius: 3px;
    display: none;
}

#auth-test-result.success,
#sheet-test-result.success,
#upload-result.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    display: block;
}

#auth-test-result.error,
#sheet-test-result.error,
#upload-result.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
    display: block;
}

.highlight {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    padding: 15px;
    border-radius: 5px;
    margin: 15px 0;
}

.highlight code {
    background: #f1f1f1 !important;
    color: #d63384 !important;
    font-weight: bold !important;
}

.sheet-info-container {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 20px;
    margin-top: 15px;
}

.sheets-list {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 3px;
    padding: 15px;
    margin: 10px 0;
}

.sheet-item {
    display: flex;
    align-items: flex-start;
    padding: 10px;
    border-bottom: 1px solid #eee;
    transition: background-color 0.2s;
}

.sheet-item:last-child {
    border-bottom: none;
}

.sheet-item:hover {
    background-color: #f0f8ff;
}

.sheet-item input[type="radio"] {
    margin-right: 10px;
    margin-top: 2px;
}

.sheet-item label {
    cursor: pointer;
    flex: 1;
}

.sheet-item label strong {
    color: #0073aa;
}

.sheet-item label small {
    color: #666;
    font-style: italic;
}

.sheet-actions {
    text-align: center;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
}

.sheet-actions .button {
    margin: 0 5px;
}

.loading {
    opacity: 0.7;
}

@media (max-width: 768px) {
    .troubleshooting-grid {
        grid-template-columns: 1fr;
    }
    
    .sheet-id-input {
        flex-direction: column;
        align-items: stretch;
    }
    
    .quick-links {
        flex-direction: column;
    }
    
    .sheet-actions {
        text-align: left;
    }
    
    .sheet-actions .button {
        display: block;
        margin: 5px 0;
        width: 100%;
    }
}
</style>