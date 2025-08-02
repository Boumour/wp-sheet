# WooCommerce Google Sheets Sync

Automatically sync WooCommerce orders to Google Sheets with customizable field mapping and product-specific sheet routing.

## Features

- **Automatic Order Syncing**: Sync new orders to Google Sheets automatically
- **Customizable Field Mapping**: Choose which order fields to include
- **Product-Specific Sheets**: Route orders to different sheets based on products
- **Secure Authentication**: Uses Google Service Account for secure API access
- **Retry Failed Syncs**: Automatically retry failed synchronizations
- **Manual Sync**: Manually sync specific orders when needed
- **Comprehensive Logging**: Track sync status and troubleshoot issues

## Requirements

- WordPress 5.0+
- WooCommerce 5.0+
- PHP 7.4+
- Google Cloud Platform account
- Composer (for Google API client library)

## Installation

1. **Download and Extract**
   ```bash
   cd wp-content/plugins/
   # Extract the plugin files here