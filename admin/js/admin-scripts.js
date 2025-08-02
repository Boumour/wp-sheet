/**
 * WooCommerce Google Sheets Sync Admin Scripts
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize admin interface
        initTabs();
        initCredentials();
        initFieldMapping();
        initProductMapping();
        initSyncStatus();
        initConnectionTesting();
    });

    /**
     * Initialize tab functionality
     */
    function initTabs() {
        // Handle tab clicks
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            
            var targetTab = $(this).data('tab');
            
            if (!targetTab) {
                // Fallback to href
                targetTab = $(this).attr('href').replace('#', '');
            }
            
            // Update tab active state
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            // Show target tab content
            $('.tab-content').removeClass('active');
            $('#' + targetTab).addClass('active');
            
            // Update URL hash without triggering scroll
            if (history.pushState) {
                history.pushState(null, null, '#' + targetTab);
            }
        });

        // Handle hash on page load
        var hash = window.location.hash.replace('#', '');
        if (hash && $('#' + hash).length) {
            $('.nav-tab').removeClass('nav-tab-active');
            $('.nav-tab[data-tab="' + hash + '"]').addClass('nav-tab-active');
            $('.tab-content').removeClass('active');
            $('#' + hash).addClass('active');
        }

        // Handle browser back/forward
        $(window).on('hashchange', function() {
            var hash = window.location.hash.replace('#', '');
            if (hash && $('#' + hash).length) {
                $('.nav-tab[data-tab="' + hash + '"]').trigger('click');
            }
        });
    }

    /**
     * Initialize credentials functionality
     */
    function initCredentials() {
        // Upload credentials
        $('#upload-credentials').on('click', function() {
            var fileInput = $('#credentials_file')[0];
            var file = fileInput.files[0];
            
            if (!file) {
                showUploadResult('Please select a credentials file.', 'error');
                return;
            }
            
            if (file.type !== 'application/json') {
                showUploadResult('Please select a valid JSON file.', 'error');
                return;
            }
            
            var formData = new FormData();
            formData.append('action', 'wc_sheets_upload_credentials');
            formData.append('nonce', wc_sheets_sync.nonce);
            formData.append('credentials_file', file);
            
            $(this).addClass('loading').prop('disabled', true).text('Uploading...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showUploadResult(response.data, 'success');
                        showServiceAccountInfo(file);
                        // Auto-test authentication after upload
                        setTimeout(function() {
                            $('#test-auth').trigger('click');
                        }, 1000);
                    } else {
                        showUploadResult(response.data, 'error');
                    }
                },
                error: function() {
                    showUploadResult('Upload failed. Please try again.', 'error');
                },
                complete: function() {
                    $('#upload-credentials').removeClass('loading').prop('disabled', false).text('Upload & Test');
                }
            });
        });

        // Test authentication
        $('#test-auth').on('click', function() {
            $(this).addClass('loading').prop('disabled', true).text('Testing...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: {
                    action: 'wc_sheets_test_connection',
                    nonce: wc_sheets_sync.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showAuthTestResult('✓ Authentication successful! Your service account can access Google Sheets API.', 'success');
                    } else {
                        var errorMsg = '✗ Authentication failed: ' + response.data;
                        if (response.data.includes('403') || response.data.includes('permission')) {
                            errorMsg += '\n\nThis usually means:\n• Google Sheets API is not enabled in your Google Cloud project\n• Service account lacks proper permissions\n• You need to share your Google Sheet with the service account email';
                        }
                        showAuthTestResult(errorMsg, 'error');
                    }
                },
                error: function() {
                    showAuthTestResult('✗ Test failed. Please check your internet connection and try again.', 'error');
                },
                complete: function() {
                    $('#test-auth').removeClass('loading').prop('disabled', false).text('Test Authentication');
                }
            });
        });

        // Test specific sheet access and load sheet info
        $('#test-sheet-access').on('click', function() {
            var sheetId = $('#test-sheet-id').val().trim();
            
            if (!sheetId) {
                showSheetTestResult('Please enter a Google Sheet ID.', 'error');
                return;
            }
            
            $(this).addClass('loading').prop('disabled', true).text('Loading...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: {
                    action: 'wc_sheets_get_sheet_info',
                    nonce: wc_sheets_sync.nonce,
                    sheet_id: sheetId
                },
                success: function(response) {
                    if (response.success) {
                        showSheetTestResult('✓ Successfully connected to: "' + response.data.title + '"', 'success');
                        displaySheetSelector(response.data, sheetId);
                    } else {
                        var errorMsg = '✗ Cannot access sheet: ' + response.data;
                        if (response.data.includes('404') || response.data.includes('not found')) {
                            errorMsg += '\n\n📋 Sheet not found. Make sure:\n• The Sheet ID is correct\n• The sheet exists\n• The sheet is shared with your service account';
                        } else if (response.data.includes('403') || response.data.includes('permission')) {
                            errorMsg += '\n\n🔒 Permission denied. Make sure:\n• The sheet is shared with your service account email\n• The service account has "Editor" permissions';
                        }
                        showSheetTestResult(errorMsg, 'error');
                        $('#sheet-selector').hide();
                    }
                },
                error: function() {
                    showSheetTestResult('✗ Test failed. Please check your connection and try again.', 'error');
                    $('#sheet-selector').hide();
                },
                complete: function() {
                    $('#test-sheet-access').removeClass('loading').prop('disabled', false).text('Load Sheet Info');
                }
            });
        });

        // Auto-load sheet info when sheet ID is pasted
        $('#test-sheet-id').on('paste blur', function() {
            var $this = $(this);
            setTimeout(function() {
                var sheetId = $this.val().trim();
                if (sheetId && sheetId.length > 20) { // Basic validation
                    $('#test-sheet-access').trigger('click');
                }
            }, 100);
        });
    }

    /**
     * Initialize field mapping functionality with column assignment
     */
    function initFieldMapping() {
        // Select/Deselect all fields
        $('#select-all-fields').on('click', function() {
            $('input[name="selected_fields[]"]').prop('checked', true).trigger('change');
        });

        $('#deselect-all-fields').on('click', function() {
            $('input[name="selected_fields[]"]').prop('checked', false).trigger('change');
        });

        // Auto-assign columns
        $('#auto-assign-columns').on('click', function() {
            autoAssignColumns();
        });

        // Clear column assignments
        $('#clear-column-assignments').on('click', function() {
            $('.column-select').val('');
            updateSelectedFieldsPreview();
            updateColumnPreview();
            checkColumnConflicts();
        });

        // Toggle categories
        $('#toggle-categories').on('click', function() {
            $('.category-header').toggleClass('collapsed');
            $('.category-fields').slideToggle();
        });

        // Category header toggle
        $(document).on('click', '.category-header', function() {
            $(this).toggleClass('collapsed');
            $(this).siblings('.category-fields').slideToggle();
        });

        // Category select/deselect actions
        $(document).on('click', '.select-category', function(e) {
            e.stopPropagation();
            var category = $(this).data('category');
            $('#category-' + category + ' input[type="checkbox"]').prop('checked', true).trigger('change');
        });

        $(document).on('click', '.deselect-category', function(e) {
            e.stopPropagation();
            var category = $(this).data('category');
            $('#category-' + category + ' input[type="checkbox"]').prop('checked', false).trigger('change');
        });

        // Field selection change handler
        $(document).on('change', 'input[name="selected_fields[]"]', function() {
            var $this = $(this);
            var fieldKey = $this.val();
            var $columnSelect = $('.column-select[data-field="' + fieldKey + '"]');
            
            if ($this.is(':checked')) {
                $columnSelect.closest('.column-assignment').show();
                // Auto-assign column if none assigned
                if (!$columnSelect.val()) {
                    autoAssignNextAvailableColumn(fieldKey);
                }
            } else {
                $columnSelect.closest('.column-assignment').hide();
                $columnSelect.val('');
            }
            
            updateSelectedFieldsPreview();
            updateColumnPreview();
            checkColumnConflicts();
        });

        // Column assignment change handler
        $(document).on('change', '.column-select', function() {
            updateSelectedFieldsPreview();
            updateColumnPreview();
            checkColumnConflicts();
        });

        // Remove field from preview
        $(document).on('click', '.remove-field', function() {
            var field = $(this).parent().data('field');
            $('input[name="selected_fields[]"][value="' + field + '"]').prop('checked', false).trigger('change');
        });

        // Add custom field
        $('#add-custom-field').on('click', function() {
            var fieldName = $('#new-custom-field').val().trim();
            var assignedColumn = $('#new-custom-field-column').val();
            
            if (!fieldName) {
                alert('Please enter a field name.');
                return;
            }
            
            // Check if field already exists
            if ($('input[name="selected_fields[]"][value="' + fieldName + '"]').length > 0) {
                alert('This field is already selected.');
                return;
            }
            
            // Auto-assign column if not specified
            if (!assignedColumn) {
                assignedColumn = getNextAvailableColumn();
            }
            
            // Add to custom fields list with HIDDEN input for form submission
            var customFieldHtml = '<div class="custom-field-item">' +
                '<input type="hidden" name="selected_fields[]" value="' + fieldName + '" />' +
                '<input type="text" value="' + fieldName + '" class="regular-text" readonly />' +
                '<div class="column-assignment">' +
                '<label>Column:</label>' +
                '<select name="column_mapping[' + fieldName + ']" class="column-select" data-field="' + fieldName + '">' +
                '<option value="">Auto</option>';
            
            for (var i = 1; i <= 26; i++) {
                var colLetter = String.fromCharCode(64 + i);
                var selected = (colLetter === assignedColumn) ? ' selected' : '';
                customFieldHtml += '<option value="' + colLetter + '"' + selected + '>' + colLetter + '</option>';
            }
            
            customFieldHtml += '</select>' +
                '</div>' +
                '<button type="button" class="button remove-custom-field">Remove</button>' +
                '</div>';
            
            $('#custom-fields-list').append(customFieldHtml);
            $('#new-custom-field').val('');
            $('#new-custom-field-column').val('');
            
            updateSelectedFieldsPreview();
            updateColumnPreview();
            checkColumnConflicts();
        });

        // Remove custom field
        $(document).on('click', '.remove-custom-field', function() {
            $(this).closest('.custom-field-item').remove();
            updateSelectedFieldsPreview();
            updateColumnPreview();
            checkColumnConflicts();
        });

        // Resolve conflicts
        $(document).on('click', '#resolve-conflicts', function() {
            resolveColumnConflicts();
        });

        // Enter key handler for custom field input
        $('#new-custom-field').on('keypress', function(e) {
            if (e.which === 13) {
                $('#add-custom-field').click();
            }
        });

        // Initialize
        updateSelectedFieldsPreview();
        updateColumnPreview();
        checkColumnConflicts();
        
        // Show/hide column assignments based on field selection
        $('input[name="selected_fields[]"]').each(function() {
            var fieldKey = $(this).val();
            var $columnAssignment = $('.column-select[data-field="' + fieldKey + '"]').closest('.column-assignment');
            
            if ($(this).is(':checked')) {
                $columnAssignment.show();
            } else {
                $columnAssignment.hide();
            }
        });
    }

    /**
     * Auto-assign columns to selected fields
     */
    function autoAssignColumns() {
        var columnIndex = 1;
        
        // Clear existing assignments
        $('.column-select').val('');
        
        // Assign columns to checked fields
        $('input[name="selected_fields[]"]:checked').each(function() {
            var fieldKey = $(this).val();
            var columnLetter = String.fromCharCode(64 + columnIndex);
            
            if (columnIndex <= 26) {
                $('.column-select[data-field="' + fieldKey + '"]').val(columnLetter);
                columnIndex++;
            }
        });
        
        updateSelectedFieldsPreview();
        updateColumnPreview();
        checkColumnConflicts();
    }

    /**
     * Auto-assign next available column to a field
     */
    function autoAssignNextAvailableColumn(fieldKey) {
        var nextColumn = getNextAvailableColumn();
        if (nextColumn) {
            $('.column-select[data-field="' + fieldKey + '"]').val(nextColumn);
        }
    }

    /**
     * Get next available column
     */
    function getNextAvailableColumn() {
        var usedColumns = [];
        
        $('.column-select').each(function() {
            var column = $(this).val();
            if (column) {
                usedColumns.push(column);
            }
        });
        
        for (var i = 1; i <= 26; i++) {
            var columnLetter = String.fromCharCode(64 + i);
            if (usedColumns.indexOf(columnLetter) === -1) {
                return columnLetter;
            }
        }
        
        return null;
    }

    /**
     * Check for column conflicts
     */
    function checkColumnConflicts() {
        var columnUsage = {};
        var conflicts = [];
        
        $('.column-select').each(function() {
            var column = $(this).val();
            var field = $(this).data('field');
            
            if (column && $('input[name="selected_fields[]"][value="' + field + '"]:checked').length > 0) {
                if (!columnUsage[column]) {
                    columnUsage[column] = [];
                }
                columnUsage[column].push(field);
            }
        });
        
        // Find conflicts
        for (var column in columnUsage) {
            if (columnUsage[column].length > 1) {
                conflicts.push({
                    column: column,
                    fields: columnUsage[column]
                });
            }
        }
        
        if (conflicts.length > 0) {
            showColumnConflicts(conflicts);
        } else {
            $('#column-conflict-warning').hide();
        }
    }

    /**
     * Show column conflicts
     */
    function showColumnConflicts(conflicts) {
        var conflictHtml = '<ul>';
        
        conflicts.forEach(function(conflict) {
            conflictHtml += '<li><strong>Column ' + conflict.column + ':</strong> ' + conflict.fields.join(', ') + '</li>';
        });
        
        conflictHtml += '</ul>';
        
        $('#conflict-details').html(conflictHtml);
        $('#column-conflict-warning').show();
    }

    /**
     * Resolve column conflicts automatically
     */
    function resolveColumnConflicts() {
        var columnIndex = 1;
        
        $('input[name="selected_fields[]"]:checked').each(function() {
            var fieldKey = $(this).val();
            var columnLetter = String.fromCharCode(64 + columnIndex);
            
            if (columnIndex <= 26) {
                $('.column-select[data-field="' + fieldKey + '"]').val(columnLetter);
                columnIndex++;
            }
        });
        
        updateSelectedFieldsPreview();
        updateColumnPreview();
        checkColumnConflicts();
    }

    /**
     * Update column preview
     */
    function updateColumnPreview() {
        var columnMap = {};
        var maxColumn = 0;
        
        $('.column-select').each(function() {
            var column = $(this).val();
            var field = $(this).data('field');
            var fieldLabel = $('input[name="selected_fields[]"][value="' + field + '"]').data('label') || field;
            
            if (column && $('input[name="selected_fields[]"][value="' + field + '"]:checked').length > 0) {
                columnMap[column] = fieldLabel;
                maxColumn = Math.max(maxColumn, column.charCodeAt(0) - 64);
            }
        });
        
        var previewHtml = '<div class="column-preview-grid">';
        
        for (var i = 1; i <= Math.max(maxColumn, 5); i++) {
            var columnLetter = String.fromCharCode(64 + i);
            var fieldName = columnMap[columnLetter] || '';
            var isEmpty = !fieldName;
            
            previewHtml += '<div class="column-preview-item' + (isEmpty ? ' empty' : '') + '">' +
                '<div class="column-header">Col ' + columnLetter + '</div>' +
                '<div class="column-content">' + (fieldName || 'Empty') + '</div>' +
                '</div>';
        }
        
        previewHtml += '</div>';
        
        $('#column-preview').html(previewHtml);
    }

    /**
     * Initialize product mapping functionality
     */
    function initProductMapping() {
        var mappingIndex = $('#product-mappings tr').length;

        // Add product mapping
        $('#add-product-mapping').on('click', function() {
            var template = $('#product-mapping-template').html();
            var html = template.replace(/\{\{INDEX\}\}/g, mappingIndex);
            
            $('#product-mappings').append(html);
            mappingIndex++;
        });

        // Remove product mapping
        $(document).on('click', '.remove-mapping', function() {
            if (confirm('Are you sure you want to delete this mapping?')) {
                $(this).closest('tr').remove();
            }
        });
    }

    /**
     * Initialize sync status functionality
     */
    function initSyncStatus() {
        // Manual sync
        $('#manual-sync').on('click', function() {
            var orderId = $('#manual_sync_order_id').val();
            
            if (!orderId) {
                alert('Please enter an order ID.');
                return;
            }
            
            $(this).addClass('loading').prop('disabled', true).text('Syncing...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: {
                    action: 'wc_sheets_manual_sync',
                    nonce: wc_sheets_sync.nonce,
                    order_id: orderId
                },
                success: function(response) {
                    if (response.success) {
                        alert('Order synced successfully!');
                        $('#manual_sync_order_id').val('');
                        // Refresh stats if possible
                        refreshSyncStats();
                    } else {
                        alert('Sync failed: ' + response.data);
                    }
                },
                error: function() {
                    alert('Sync failed. Please try again.');
                },
                complete: function() {
                    $('#manual-sync').removeClass('loading').prop('disabled', false).text('Sync Order');
                }
            });
        });

        // Refresh sync stats
        $('#refresh-stats').on('click', function() {
            refreshSyncStats();
        });
    }

    /**
     * Initialize connection testing
     */
    function initConnectionTesting() {
        $('#test-connection').on('click', function() {
            var sheetId = $('#default_sheet_id').val();
            
            if (!sheetId) {
                alert('Please enter a sheet ID first.');
                return;
            }
            
            $(this).addClass('loading').prop('disabled', true).text('Testing...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: {
                    action: 'wc_sheets_test_connection',
                    nonce: wc_sheets_sync.nonce,
                    sheet_id: sheetId
                },
                success: function(response) {
                    if (response.success) {
                        showConnectionStatus('✓ Connection successful! Sheet: "' + response.data.title + '"', 'success');
                    } else {
                        showConnectionStatus('✗ Connection failed: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showConnectionStatus('✗ Connection test failed.', 'error');
                },
                complete: function() {
                    $('#test-connection').removeClass('loading').prop('disabled', false).text('Test Connection');
                }
            });
        });
    }

    /**
     * Display sheet selector with available sheets/tabs
     */
    function displaySheetSelector(sheetData, sheetId) {
        var html = '<div class="sheet-info-container">' +
            '<h4>📊 Spreadsheet: ' + sheetData.title + '</h4>' +
            '<p><strong>Available Sheets/Tabs:</strong></p>' +
            '<div class="sheets-list">';
        
        if (sheetData.sheets && sheetData.sheets.length > 0) {
            sheetData.sheets.forEach(function(sheet, index) {
                var isDefault = index === 0 ? ' (Recommended)' : '';
                var range = sheet.title + '!A:Z';
                html += '<div class="sheet-item">' +
                    '<input type="radio" name="selected_sheet" id="sheet_' + sheet.id + '" value="' + range + '" data-sheet-title="' + sheet.title + '" data-sheet-id="' + sheet.id + '"' + (index === 0 ? ' checked' : '') + '>' +
                    '<label for="sheet_' + sheet.id + '">' +
                    '<strong>' + sheet.title + '</strong>' + isDefault +
                    '<br><small>Range: ' + range + ' | Rows: ' + sheet.grid_properties.row_count + ' | Columns: ' + sheet.grid_properties.column_count + '</small>' +
                    '</label>' +
                    '</div>';
            });
            
            html += '</div>' +
                '<div class="sheet-actions">' +
                '<button type="button" id="use-selected-sheet" class="button button-primary">Use Selected Sheet</button>' +
                '<button type="button" id="test-selected-sheet" class="button">Test Write Access</button>' +
                '</div>' +
                '<input type="hidden" id="selected-sheet-id" value="' + sheetId + '">';
        } else {
            html += '<p>No sheets found in this spreadsheet.</p>';
        }
        
        html += '</div>';
        
        $('#sheet-selector').html(html).show();
        
        // Handle sheet selection
        bindSheetSelectorEvents();
    }

    /**
     * Bind events for sheet selector
     */
    function bindSheetSelectorEvents() {
        // Use selected sheet
        $(document).on('click', '#use-selected-sheet', function() {
            var selectedSheet = $('input[name="selected_sheet"]:checked');
            var sheetId = $('#selected-sheet-id').val();
            var sheetTitle = selectedSheet.data('sheet-title');
            var range = selectedSheet.val();
            
            if (selectedSheet.length === 0) {
                alert('Please select a sheet first.');
                return;
            }
            
            // Update the default sheet ID in the general settings
            $('#default_sheet_id').val(sheetId);
            
            // Store the selected range for later use
            $('#default_sheet_id').data('range', range);
            $('#default_sheet_id').data('sheet-title', sheetTitle);
            
            // Show success message
            showSheetTestResult('✅ Sheet "' + sheetTitle + '" selected! You can now save your settings.', 'success');
            
            // Switch to General Settings tab
            $('.nav-tab[data-tab="general"]').trigger('click');
            
            // Highlight the sheet ID field
            $('#default_sheet_id').css('background-color', '#d4edda').animate({backgroundColor: '#ffffff'}, 2000);
        });
        
        // Test selected sheet
        $(document).on('click', '#test-selected-sheet', function() {
            var selectedSheet = $('input[name="selected_sheet"]:checked');
            var sheetId = $('#selected-sheet-id').val();
            var sheetTitle = selectedSheet.data('sheet-title');
            
            if (selectedSheet.length === 0) {
                alert('Please select a sheet first.');
                return;
            }
            
            $(this).addClass('loading').prop('disabled', true).text('Testing...');
            
            $.ajax({
                url: wc_sheets_sync.ajax_url,
                type: 'POST',
                data: {
                    action: 'wc_sheets_test_sheet_write',
                    nonce: wc_sheets_sync.nonce,
                    sheet_id: sheetId,
                    sheet_title: sheetTitle
                },
                success: function(response) {
                    if (response.success) {
                        showSheetTestResult('✅ Test successful! Can write to "' + sheetTitle + '" sheet.', 'success');
                    } else {
                        showSheetTestResult('❌ Test failed: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showSheetTestResult('❌ Test failed. Please try again.', 'error');
                },
                complete: function() {
                    $('#test-selected-sheet').removeClass('loading').prop('disabled', false).text('Test Write Access');
                }
            });
        });
    }

    /**
     * Show service account info from uploaded file
     */
    function showServiceAccountInfo(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            try {
                var credentials = JSON.parse(e.target.result);
                var html = '<div class="service-account-details">' +
                    '<p><strong>Project ID:</strong> ' + credentials.project_id + '</p>' +
                    '<p><strong>Service Account Email:</strong> <code>' + credentials.client_email + '</code></p>' +
                    '<div class="highlight">📧 <strong>Important:</strong> Share your Google Sheets with this email address: <br>' +
                    '<code style="font-size: 14px; padding: 8px; display: inline-block; margin-top: 5px;">' + credentials.client_email + '</code><br>' +
                    '<small>Give it "Editor" permissions in your Google Sheet sharing settings.</small></div>' +
                    '</div>';
                
                $('#service-account-details').html(html);
                $('#service-account-info').show();
            } catch(e) {
                console.log('Could not parse credentials file');
            }
        };
        reader.readAsText(file);
    }

    /**
     * Update selected fields preview with column information
     */
    function updateSelectedFieldsPreview() {
        var selectedFields = [];
        var previewHtml = '';
        
        // Get selected predefined fields
        $('input[name="selected_fields[]"]:checked').each(function() {
            var field = $(this).val();
            var label = $(this).data('label') || field;
            var column = $('.column-select[data-field="' + field + '"]').val();
            selectedFields.push({field: field, label: label, column: column});
        });
        
        // Get custom fields
        $('#custom-fields-list input[name="selected_fields[]"]').each(function() {
            var field = $(this).val();
            var column = $('.column-select[data-field="' + field + '"]').val();
            selectedFields.push({field: field, label: field, column: column});
        });
        
        if (selectedFields.length > 0) {
            selectedFields.forEach(function(item) {
                var columnText = item.column ? 'Col ' + item.column : 'Auto';
                previewHtml += '<span class="selected-field-tag" data-field="' + item.field + '" data-column="' + (item.column || '') + '">' +
                    '<span class="field-name">' + item.label + '</span>' +
                    '<span class="column-indicator">' + columnText + '</span>' +
                    '<span class="remove-field" title="Remove field">×</span>' +
                    '</span>';
            });
        } else {
            previewHtml = '<p class="no-fields-selected">No fields selected</p>';
        }
        
        $('#selected-fields-list').html(previewHtml);
    }

    /**
     * Refresh sync statistics
     */
    function refreshSyncStats() {
        $('#refresh-stats').addClass('loading').prop('disabled', true).text('Refreshing...');
        
        $.ajax({
            url: wc_sheets_sync.ajax_url,
            type: 'POST',
            data: {
                action: 'wc_sheets_get_sync_stats',
                nonce: wc_sheets_sync.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    updateStatsDisplay(response.data);
                }
            },
            error: function() {
                console.log('Failed to refresh stats');
            },
            complete: function() {
                $('#refresh-stats').removeClass('loading').prop('disabled', false).text('Refresh Stats');
            }
        });
    }

    /**
     * Update stats display
     */
    function updateStatsDisplay(stats) {
        $('.stat-box').each(function() {
            var $this = $(this);
            var statType = $this.data('stat');
            
            if (stats[statType] !== undefined) {
                $this.find('h3').text(stats[statType] + (statType === 'sync_rate' ? '%' : ''));
            }
        });
    }

    /**
     * Show upload result
     */
    function showUploadResult(message, type) {
        $('#upload-result')
            .removeClass('success error')
            .addClass(type)
            .html(message)
            .show();
    }

    /**
     * Show auth test result
     */
    function showAuthTestResult(message, type) {
        $('#auth-test-result')
            .removeClass('success error')
            .addClass(type)
            .html(message.replace(/\n/g, '<br>'))
            .show();
    }

    /**
     * Show sheet test result
     */
    function showSheetTestResult(message, type) {
        $('#sheet-test-result')
            .removeClass('success error')
            .addClass(type)
            .html(message.replace(/\n/g, '<br>'))
            .show();
    }

    /**
     * Show connection status
     */
    function showConnectionStatus(message, type) {
        var statusHtml = '<div class="connection-status ' + type + '">' +
            '<span class="status-icon ' + type + '"></span>' +
            message +
            '</div>';
        
        // Remove existing status
        $('.connection-status').remove();
        
        // Add new status after the test button
        $('#test-connection').after(statusHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.connection-status').fadeOut();
        }, 5000);
    }

})(jQuery);