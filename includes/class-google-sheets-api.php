<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Google_Sheets_API {
    
    private $client;
    private $service;
    private $credentials_path;
    
    public function __construct() {
        $this->credentials_path = $this->get_credentials_path();
        $this->init_client();
    }
    
    /**
     * Initialize Google Client
     */
    private function init_client() {
        if (!$this->credentials_exist()) {
            return false;
        }
        
        try {
            // Check if composer autoload exists
            $autoload_path = WC_SHEETS_SYNC_PLUGIN_PATH . 'vendor/autoload.php';
            if (!file_exists($autoload_path)) {
                throw new Exception('Google API Client library not found. Please run composer install.');
            }
            
            require_once $autoload_path;
            
            $this->client = new Google_Client();
            $this->client->setApplicationName('WooCommerce Sheets Sync');
            $this->client->setScopes(Google_Service_Sheets::SPREADSHEETS);
            $this->client->setAuthConfig($this->credentials_path);
            $this->client->setAccessType('offline');
            
            $this->service = new Google_Service_Sheets($this->client);
            
            return true;
        } catch (Exception $e) {
            WC_Sheets_Sync::instance()->log('Google API initialization error: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Get credentials file path
     */
    private function get_credentials_path() {
        $upload_dir = wp_upload_dir();
        return $upload_dir['basedir'] . '/wc-sheets-credentials/service-account.json';
    }
    
    /**
     * Check if credentials file exists
     */
    public function credentials_exist() {
        return file_exists($this->credentials_path);
    }
    
    /**
     * Get service account info from credentials
     */
    public function get_service_account_info() {
        if (!$this->credentials_exist()) {
            return false;
        }
        
        $credentials_content = file_get_contents($this->credentials_path);
        $credentials = json_decode($credentials_content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }
        
        return array(
            'client_email' => isset($credentials['client_email']) ? $credentials['client_email'] : '',
            'project_id' => isset($credentials['project_id']) ? $credentials['project_id'] : '',
            'client_id' => isset($credentials['client_id']) ? $credentials['client_id'] : '',
            'type' => isset($credentials['type']) ? $credentials['type'] : ''
        );
    }
    
    /**
     * Save credentials file
     */
    public function save_credentials($credentials_content) {
        $upload_dir = wp_upload_dir();
        $credentials_dir = $upload_dir['basedir'] . '/wc-sheets-credentials/';
        
        // Ensure directory exists
        if (!file_exists($credentials_dir)) {
            wp_mkdir_p($credentials_dir);
            // Add .htaccess to prevent direct access
            file_put_contents($credentials_dir . '.htaccess', 'Deny from all');
            file_put_contents($credentials_dir . 'index.php', '<?php // Silence is golden');
        }
        
        // Validate JSON
        $decoded = json_decode($credentials_content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('invalid_json', 'Invalid JSON credentials file.');
        }
        
        // Check required fields
        $required_fields = array('type', 'project_id', 'private_key_id', 'private_key', 'client_email');
        foreach ($required_fields as $field) {
            if (!isset($decoded[$field])) {
                return new WP_Error('missing_field', "Missing required field: {$field}");
            }
        }
        
        // Validate service account type
        if ($decoded['type'] !== 'service_account') {
            return new WP_Error('invalid_type', 'Credentials must be for a service account, not: ' . $decoded['type']);
        }
        
        // Save file
        $result = file_put_contents($this->credentials_path, $credentials_content);
        
        if ($result === false) {
            return new WP_Error('save_failed', 'Failed to save credentials file.');
        }
        
        // Reinitialize client
        $this->init_client();
        
        return true;
    }
    
    /**
     * Test connection with detailed error reporting
     */
    public function test_connection($sheet_id = null) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized. Please upload valid credentials.');
        }
        
        try {
            if ($sheet_id) {
                // Test specific sheet access
                $response = $this->service->spreadsheets->get($sheet_id);
                return array(
                    'success' => true,
                    'title' => $response->getProperties()->getTitle(),
                    'sheets' => count($response->getSheets()),
                    'sheet_id' => $sheet_id,
                    'spreadsheet_id' => $response->getSpreadsheetId()
                );
            } else {
                // Test general API access by creating a temporary spreadsheet
                $test_sheet = new Google_Service_Sheets_Spreadsheet(array(
                    'properties' => array('title' => 'WC Sheets Sync Test - DELETE ME')
                ));
                
                $response = $this->service->spreadsheets->create($test_sheet);
                $test_id = $response->getSpreadsheetId();
                
                // Schedule deletion of test sheet (we'll try to delete it immediately)
                try {
                    $deleteRequests = array(
                        new Google_Service_Sheets_Request(array(
                            'updateSpreadsheetProperties' => array(
                                'properties' => array(
                                    'title' => 'WC Sheets Test - DELETED'
                                ),
                                'fields' => 'title'
                            )
                        ))
                    );
                    
                    $batchUpdateRequest = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(array(
                        'requests' => $deleteRequests
                    ));
                    
                    $this->service->spreadsheets->batchUpdate($test_id, $batchUpdateRequest);
                } catch (Exception $e) {
                    // Ignore delete errors
                }
                
                return array(
                    'success' => true, 
                    'message' => 'Authentication successful - can create and access spreadsheets',
                    'test_sheet_id' => $test_id
                );
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $error_code = $e->getCode();
            
            // Provide more specific error messages
            if ($error_code == 403) {
                if (strpos($error_message, 'PERMISSION_DENIED') !== false) {
                    if ($sheet_id) {
                        $error_message = 'Permission denied for this specific sheet. Make sure the sheet is shared with your service account email with Editor permissions.';
                    } else {
                        $error_message = 'Google Sheets API access denied. Make sure the Google Sheets API is enabled in your Google Cloud project and your service account has proper permissions.';
                    }
                }
            } elseif ($error_code == 404) {
                $error_message = 'Sheet not found. Check that the Sheet ID is correct and the sheet exists.';
            } elseif ($error_code == 429) {
                $error_message = 'API quota exceeded. Please wait and try again later.';
            }
            
            WC_Sheets_Sync::instance()->log('Google Sheets API test failed: ' . $e->getMessage(), 'error');
            return new WP_Error('connection_failed', $error_message);
        }
    }
    
    /**
     * Get detailed sheet information including all sheets/tabs
     */
    public function get_sheet_info($sheet_id) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized.');
        }
        
        try {
            $response = $this->service->spreadsheets->get($sheet_id);
            
            $sheets = array();
            foreach ($response->getSheets() as $sheet) {
                $properties = $sheet->getProperties();
                $sheets[] = array(
                    'id' => $properties->getSheetId(),
                    'title' => $properties->getTitle(),
                    'index' => $properties->getIndex(),
                    'sheet_type' => $properties->getSheetType(),
                    'grid_properties' => array(
                        'row_count' => $properties->getGridProperties() ? $properties->getGridProperties()->getRowCount() : 0,
                        'column_count' => $properties->getGridProperties() ? $properties->getGridProperties()->getColumnCount() : 0
                    )
                );
            }
            
            return array(
                'success' => true,
                'spreadsheet_id' => $response->getSpreadsheetId(),
                'title' => $response->getProperties()->getTitle(),
                'locale' => $response->getProperties()->getLocale(),
                'time_zone' => $response->getProperties()->getTimeZone(),
                'sheets' => $sheets,
                'total_sheets' => count($sheets)
            );
            
        } catch (Exception $e) {
            WC_Sheets_Sync::instance()->log('Failed to get sheet info: ' . $e->getMessage(), 'error');
            return new WP_Error('get_info_failed', $e->getMessage());
        }
    }
    
    /**
     * Test write access to a specific sheet/tab
     */
    public function test_sheet_write($sheet_id, $sheet_title = null) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized.');
        }
        
        try {
            // Determine the range to test
            $range = $sheet_title ? $sheet_title . '!A1:B1' : 'A1:B1';
            
            // Try to write a test row
            $test_values = array(
                array('WC Sheets Sync Test', 'Delete this row - ' . date('Y-m-d H:i:s'))
            );
            
            $body = new Google_Service_Sheets_ValueRange(array(
                'values' => $test_values
            ));
            
            $params = array(
                'valueInputOption' => 'USER_ENTERED'
            );
            
            $result = $this->service->spreadsheets_values->update(
                $sheet_id,
                $range,
                $body,
                $params
            );
            
            return array(
                'success' => true,
                'message' => 'Successfully wrote test data to ' . ($sheet_title ?: 'default sheet'),
                'updated_cells' => $result->getUpdatedCells(),
                'updated_range' => $result->getUpdatedRange()
            );
            
        } catch (Exception $e) {
            WC_Sheets_Sync::instance()->log('Failed to test sheet write: ' . $e->getMessage(), 'error');
            return new WP_Error('write_test_failed', $e->getMessage());
        }
    }
    
    /**
     * Append data to sheet
     */
    public function append_to_sheet($sheet_id, $range, $values) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized.');
        }
        
        try {
            $body = new Google_Service_Sheets_ValueRange(array(
                'values' => $values
            ));
            
            $params = array(
                'valueInputOption' => 'USER_ENTERED',
                'insertDataOption' => 'INSERT_ROWS'
            );
            
            $result = $this->service->spreadsheets_values->append(
                $sheet_id,
                $range,
                $body,
                $params
            );
            
            WC_Sheets_Sync::instance()->log("Successfully synced data to sheet {$sheet_id}");
            
            return array(
                'success' => true,
                'updates' => $result->getUpdates(),
                'updated_rows' => $result->getUpdates()->getUpdatedRows(),
                'updated_cells' => $result->getUpdates()->getUpdatedCells(),
                'updated_range' => $result->getUpdates()->getUpdatedRange()
            );
            
        } catch (Exception $e) {
            WC_Sheets_Sync::instance()->log('Failed to sync to Google Sheets: ' . $e->getMessage(), 'error');
            return new WP_Error('sync_failed', $e->getMessage());
        }
    }
    
    /**
     * Create header row in sheet
     */
    public function create_header_row($sheet_id, $headers, $sheet_title = null) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized.');
        }
        
        try {
            // Determine the range
            $range = $sheet_title ? $sheet_title . '!A1:' . $this->column_letter(count($headers)) . '1' : 'A1:' . $this->column_letter(count($headers)) . '1';
            
            // Check if sheet already has data in the header row
            try {
                $existing_data = $this->service->spreadsheets_values->get($sheet_id, $range);
                if (!empty($existing_data->getValues())) {
                    return array('success' => true, 'message' => 'Header already exists');
                }
            } catch (Exception $e) {
                // Continue if we can't read existing data
            }
            
            // Add header row
            $body = new Google_Service_Sheets_ValueRange(array(
                'values' => array($headers)
            ));
            
            $params = array('valueInputOption' => 'USER_ENTERED');
            
            $result = $this->service->spreadsheets_values->update(
                $sheet_id,
                $range,
                $body,
                $params
            );
            
            // Format header row (make it bold)
            try {
                $this->format_header_row($sheet_id, count($headers), $sheet_title);
            } catch (Exception $e) {
                // Ignore formatting errors
            }
            
            return array(
                'success' => true, 
                'updated_cells' => $result->getUpdatedCells(),
                'updated_range' => $result->getUpdatedRange()
            );
            
        } catch (Exception $e) {
            return new WP_Error('header_failed', $e->getMessage());
        }
    }
    
    /**
     * Format header row to make it bold
     */
    private function format_header_row($sheet_id, $header_count, $sheet_title = null) {
        try {
            // Get sheet ID for the specific tab
            $sheet_info = $this->get_sheet_info($sheet_id);
            $target_sheet_id = 0; // Default to first sheet
            
            if (!is_wp_error($sheet_info) && $sheet_title) {
                foreach ($sheet_info['sheets'] as $sheet) {
                    if ($sheet['title'] === $sheet_title) {
                        $target_sheet_id = $sheet['id'];
                        break;
                    }
                }
            }
            
            $requests = array(
                new Google_Service_Sheets_Request(array(
                    'repeatCell' => array(
                        'range' => array(
                            'sheetId' => $target_sheet_id,
                            'startRowIndex' => 0,
                            'endRowIndex' => 1,
                            'startColumnIndex' => 0,
                            'endColumnIndex' => $header_count
                        ),
                        'cell' => array(
                            'userEnteredFormat' => array(
                                'textFormat' => array(
                                    'bold' => true
                                ),
                                'backgroundColor' => array(
                                    'red' => 0.9,
                                    'green' => 0.9,
                                    'blue' => 0.9
                                )
                            )
                        ),
                        'fields' => 'userEnteredFormat(textFormat,backgroundColor)'
                    )
                ))
            );
            
            $batchUpdateRequest = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(array(
                'requests' => $requests
            ));
            
            $this->service->spreadsheets->batchUpdate($sheet_id, $batchUpdateRequest);
            
        } catch (Exception $e) {
            // Ignore formatting errors
            WC_Sheets_Sync::instance()->log('Failed to format header row: ' . $e->getMessage(), 'debug');
        }
    }
    
    /**
     * Convert column number to letter (A, B, C, etc.)
     */
    private function column_letter($column_number) {
        $letter = '';
        while ($column_number > 0) {
            $column_number--;
            $letter = chr(65 + ($column_number % 26)) . $letter;
            $column_number = intval($column_number / 26);
        }
        return $letter;
    }
    
    /**
     * Clear test data from sheet
     */
    public function clear_test_data($sheet_id, $sheet_title = null) {
        if (!$this->service) {
            return new WP_Error('no_service', 'Google Sheets service not initialized.');
        }
        
        try {
            $range = $sheet_title ? $sheet_title . '!A1:B1' : 'A1:B1';
            
            // Check if the first row contains test data
            $data = $this->service->spreadsheets_values->get($sheet_id, $range);
            $values = $data->getValues();
            
            if (!empty($values) && isset($values[0][0]) && $values[0][0] === 'WC Sheets Sync Test') {
                // Clear the test data
                $clear_request = new Google_Service_Sheets_ClearValuesRequest();
                $this->service->spreadsheets_values->clear($sheet_id, $range, $clear_request);
                
                return array('success' => true, 'message' => 'Test data cleared');
            }
            
            return array('success' => true, 'message' => 'No test data found');
            
        } catch (Exception $e) {
            return new WP_Error('clear_failed', $e->getMessage());
        }
    }
}