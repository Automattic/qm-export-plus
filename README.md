# QM Export Plus

Extends Query Monitor with export capabilities, query offset timing, and object cache statistics.

## Features

### Export Functionality
- **JSON Export**: Exports all Query Monitor panel data as structured JSON
- **HTML Export**: Exports a standalone HTML snapshot of all panels
- Export buttons appear on the Overview panel

### Database Query Offset Column
- Adds an "Offset" column to the DB Queries panel
- Shows when each query started relative to the request (in milliseconds)
- Helps identify processing gaps between queries
- Requires `SAVEQUERIES` to be enabled (Query Monitor enables this automatically)

### Request Lifecycle Panel
- Tracks timing of major WordPress hooks (single-execution only)
- Shows when each hook fired relative to request start
- Displays gap time between consecutive hooks
- Helps identify which phase of the request is slow
- Tracked hooks: `init`, `wp_loaded`, `wp`, `template_redirect`, `wp_head`, `wp_footer`, `shutdown`, and more
- Includes WooCommerce hooks when active
- Note: Early hooks like `muplugins_loaded` and `plugins_loaded` may be missed since the collector loads with Query Monitor

### Cache Backend Stats Panel
- Displays object cache statistics from the cache backend
- Shows cache hits, misses, and hit rate
- Calls the cache backend's `stats()` method directly (like Debug Bar)
- Works with Redis Object Cache, Object Cache Pro, W3 Total Cache, and others

## Requirements

- WordPress 5.0+
- Query Monitor plugin
- PHP 7.4+

## Installation

1. Upload the `qm-export-plus` folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress admin
3. Query Monitor will now include the additional features

## Usage

### Exporting Data
1. Open Query Monitor
2. Navigate to the Overview panel
3. Click "Export JSON" or "Export HTML"

### Query Offset Timing
- The offset column appears automatically in the DB Queries panel
- Values show milliseconds from request start
- Useful for identifying slow processing between database queries

### Cache Backend Stats
- Look for "Cache Backend Stats" in the Query Monitor menu
- Shows detailed statistics if your object cache supports `stats()`

## License

GPL v2 or later. See LICENSE file.
