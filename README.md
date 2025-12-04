# Analytics Anonymous

A privacy-focused WordPress analytics plugin that tracks website statistics without compromising user privacy or relying on third-party services.

## Features

- **100% Anonymous Tracking** - No personal data, cookies, or tracking scripts
- **Local Data Storage** - All analytics data stored on your WordPress server
- **GDPR Compliant** - No external data sharing or user identification
- **Real-time Dashboard** - Interactive charts and statistics in WordPress admin
- **Query Parameter Tracking** - Track UTM campaigns, referrers, and custom parameters
- **Efficient Data Storage** - Compressed format saves disk space
- **Automatic Data Pruning** - Configurable data retention periods
- **RESTful API** - Programmatic access to analytics data

## Installation

1. Upload the plugin files to `/wp-content/plugins/analytics-anonymous/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. View analytics in Dashboard → Analytics Anonymous

## Getting Started (Users)

1. Activate the plugin.
2. Visit Dashboard → Analytics Anonymous to see the overview widget.
3. For detailed charts, go to Dashboard → Analytics Anonymous (Full Statistics) in the admin menu.
4. Optional: Generate realistic sample data under Tools → Mock Analytics Data to preview the dashboard.

### Where to find things in WordPress

- Dashboard widget: Dashboard → Home → "Analytics Anonymous" widget
- Full Analytics page: Dashboard → Analytics Anonymous
- Mock data generator: Tools → Mock Analytics Data

### Roles & Permissions

- Only users with `manage_options` capability (typically Administrators) can access the full analytics page and mock data generator.

### FAQ

- Does it set cookies? No.
- Does it track logged-in users? No, tracking script is not output for logged-in users.
- Can I import/export data? Data is file-based under `wp-content/analytics-anonymous/` and can be backed up/restored at the file level.
- How are campaigns tracked? Common query parameters (e.g., `utm_source`, `utm_campaign`) are recorded per page.

## How It Works

Analytics Anonymous tracks page visits by:

1. **Automatic Tracking** - Invisibly records each page visit
2. **URL Shortening** - Converts URLs to short keys to save space
3. **Hourly Aggregation** - Groups visits by hour using encoded format
4. **Query Parameter Analysis** - Separately tracks URL parameters
5. **Local File Storage** - Saves data in JSON files under `wp-content/analytics-anonymous/`

### Data Storage Structure

```
wp-content/analytics-anonymous/
├── urls.json              # URL to short-key mapping
├── 2024/
│   ├── 01/
│   │   ├── 01.json       # January 1st data
│   │   ├── 02.json       # January 2nd data
│   │   └── ...
│   ├── 02/
│   └── ...
└── 2025/
    └── ...
```

### Data Format

**Daily Data File Example:**

```json
{
  "date": "2024-01-15",
  "visits": {
    "A": "b13c4d2e4",
    "B": "a2c8f1"
  },
  "query_params": {
    "A": {
      "": 15,
      "?utm_source=google": 8,
      "?ref=newsletter": 3
    }
  }
}
```

**Encoded Visit Format:**

- Letters represent hours (a=0, b=1, c=2, ... x=23)
- Numbers following letters represent visit counts
- Example: `"b13c4"` = 13 visits at 1 AM, 4 visits at 2 AM

## Dashboard Features

### Overview Widget

- Today vs Yesterday comparison
- Weekly vs Last Week comparison
- Yearly comparison
- Top 5 pages this week
- Query parameter breakdown

### Full Analytics Dashboard

Three detailed views:

1. **Daily Stats** - Current week overview with daily breakdown
2. **Weekly Stats** - 12-week trend analysis
3. **Monthly Stats** - Current year monthly comparison

### Interactive Features

- **Period Navigation** - Browse historical data
- **Real-time Charts** - Canvas-based bar charts
- **Query Parameter Analysis** - Detailed UTM and referrer tracking
- **Top Pages** - Most visited content identification

## REST API Endpoints

All endpoints are under namespace `analytics-anonymous/v1`.

### Track Visit

```
POST /wp-json/analytics-anonymous/v1/track
```

Request body (JSON):

```json
{
  "page": "/contact/",
  "query_params": "?utm_source=google",
  "hour": 14,
  "referrer": "https://example.com/blog/",
  "referrer_query_params": "?utm_source=newsletter",
  "navigation_type": "navigate|reload",
  "is_reload": false
}
```

Response:

```json
{ "success": true }
```

### Get Analytics Data

```
GET /wp-json/analytics-anonymous/v1/data?start=YYYY-MM-DD&end=YYYY-MM-DD
```

**Response:**

```json
{
  "pages": {
    "A": "b13c4d2e4",
    "B": "a2c8f1"
  },
  "query_params": {
    "A": {
      "": 15,
      "?utm_source=google": 8
    }
  }
}
```

### Get Period Stats (aggregated)

```
GET /wp-json/analytics-anonymous/v1/period-stats?period=today|yesterday|this_week|last_week|this_year|last_year
```

Returns totals per period in the encoded format used by the dashboard.

### Get URL Mappings

```
GET /wp-json/analytics-anonymous/v1/urls
```

**Response:**

```json
{
  "last_id": 10,
  "lookup": {
    "/": "A",
    "/about/": "B",
    "/contact/": "C"
  }
}
```

### Test Endpoint (diagnostics)

```
GET /wp-json/analytics-anonymous/v1/test
```

Returns a simple JSON payload to verify the REST API is reachable.

## File Structure

```
analytics-anonymous/
├── analytics-anonymous.php    # Main plugin file (tracking + admin wiring)
├── widget.php                # Dashboard widget
├── data-pruner.php           # Automatic data cleanup
├── admin/
│   ├── full-stats-page.php   # Detailed analytics admin page
│   ├── mock-stats.php        # Mock data generator (Tools menu)
│   └── ll-chart/
│       ├── chart.js          # Base chart class
│       └── bar-chart.js      # Bar chart implementation
├── admin/
└── README.md
```

## Configuration

### Data Retention

The plugin automatically prunes data older than 1 month, converting hourly data to daily totals. This can be modified in `data-pruner.php`:

```php
$threshold->modify('-1 month'); // Change retention period here
```

### Scheduling

Data pruning runs daily via WordPress cron. The schedule is set in `data-pruner.php`.

### Uninstall / Cleanup

- To remove all analytics data, delete the `wp-content/analytics-anonymous/` directory.
- Deactivating the plugin stops further tracking but does not delete existing data.

## Development

### Architecture Overview

- Tracking: A small inline script is injected in `wp_footer` for guests only and sends a POST to the `/track` endpoint.
- Storage: File-based, under `wp-content/analytics-anonymous/`, with daily JSON files and a `urls.json` map.
- Encoding: Hourly visits are compressed using a letter+number scheme to minimize size.
- Admin UI: Dashboard widget (`widget.php`) and full stats page (`admin/full-stats-page.php`) render charts using ES modules in `admin/ll-chart`.

### Custom Chart Types

Extend the base `Chart` class to create new visualization types:

```javascript
import Chart from "./chart.js";

class CustomChart extends Chart {
  createChart() {
    // Implementation here
  }

  updateChart(newData) {
    // Update implementation
  }
}
```

### Adding Tracking Events

The plugin automatically tracks page views. To add custom events, modify the tracking logic in the main plugin file.

Entry point: `analytics-anonymous.php` → function `analytics_anonymous_insert_script` (adds the client script). Server handler: `analytics_anonymous_track_visit` (REST).

### Extending the REST API

- Add new endpoints via `register_rest_route('analytics-anonymous/v1', ...)` in `analytics-anonymous.php`.
- Follow the existing JSON file schema to write or aggregate data.

### Local Development

1. Clone/copy into `wp-content/plugins/` and activate.
2. Ensure WordPress permalinks and REST API are enabled.
3. Use Tools → Mock Analytics Data to seed 30 days of data.
4. Inspect files in `wp-content/analytics-anonymous/` while iterating.

### Database-Free Design

This plugin intentionally avoids WordPress database tables for performance and simplicity. All data is stored in optimized JSON files.

## Testing

### Mock Data Generator

Generate realistic test data:

1. Go to Tools → Mock Analytics Data
2. Click "Generate Mock Data"
3. Creates 30 days of sample analytics

**Warning:** This will overwrite existing analytics data.

## Privacy & Compliance

- **No Cookies** - No client-side storage or tracking
- **No External Requests** - All data stays on your server
- **Anonymous by Design** - No user identification possible
- **GDPR Compliant** - No personal data collection
- **No JavaScript Required** - Works without client-side scripts

### Security Notes

- Tracking is disabled for logged-in users; the script is not rendered for authenticated sessions.
- REST endpoints for tracking/data are public by design but only accept/return non-personal aggregate data.
- Admin pages and mock data generator require `manage_options`.

## Performance

- **Minimal Server Load** - Lightweight file-based storage
- **Efficient Encoding** - Compressed visit data format
- **Automatic Cleanup** - Prevents unlimited data growth
- **Fast Queries** - Optimized JSON file structure

## Troubleshooting

### Dashboard Shows "No Data"

1. Check file permissions on `wp-content/analytics-anonymous/`
2. Verify REST API endpoints are accessible
3. Generate mock data to test functionality

### Performance Issues

1. Check data retention settings
2. Ensure automatic pruning is working
3. Monitor `analytics-anonymous` directory size

### Charts Not Loading

1. Verify chart JavaScript files are accessible
2. Check browser console for errors
3. Ensure container elements exist
4. Visit `/wp-json/analytics-anonymous/v1/test` to confirm REST availability

### REST 404 or CORS issues

1. Confirm permalinks are enabled (Settings → Permalinks)
2. Check that your site URL matches the domain serving the admin
3. Verify no security plugin is blocking REST routes

## Support

For issues or questions:

1. Check file permissions
2. Verify WordPress REST API is enabled
3. Test with mock data generator
4. Review browser console for JavaScript errors

## License

This plugin is released under the GPL v2 or later license.
