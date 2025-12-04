<?php
/*
Plugin Name: Analytics Anonymous
Description: A privacy-focused analytics plugin that tracks visits without collecting personal data.
Version: 1.0.1
*/

// Debug function to log issues
function aa_debug_log($message)
{
    if (WP_DEBUG === true) {
        error_log('Analytics Anonymous: ' . $message);
    }
}

/**
 * Convert a positive integer to a base62 string.
 */
function base62_encode($num)
{
    $alphabet = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";
    if ($num == 0) {
        return $alphabet[0];
    }
    $base = strlen($alphabet);
    $encoded = '';
    while ($num > 0) {
        $remainder = $num % $base;
        $encoded = $alphabet[$remainder] . $encoded;
        $num = floor($num / $base);
    }
    return $encoded;
}

/**
 * Create the analytics directory and test permissions
 */
function analytics_anonymous_ensure_directory()
{
    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';

    if (!file_exists($base_directory)) {
        $created = wp_mkdir_p($base_directory);
        if (!$created) {
            aa_debug_log('Failed to create directory: ' . $base_directory);
            return false;
        }
        aa_debug_log('Successfully created directory: ' . $base_directory);
    }

    // Test write permissions
    $test_file = $base_directory . '/test.txt';
    $test_result = file_put_contents($test_file, 'test');
    if ($test_result === false) {
        aa_debug_log('Cannot write to directory: ' . $base_directory);
        return false;
    }
    unlink($test_file);

    return true;
}

/**
 * Retrieve a short key for a given URL.
 */
function get_short_url_key($url)
{
    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';
    $dict_file = $base_directory . '/urls.json';

    // Ensure directory exists
    if (!analytics_anonymous_ensure_directory()) {
        aa_debug_log('Failed to ensure directory exists');
        return 'error';
    }

    // Initialize the dictionary file if it doesn't exist.
    if (!file_exists($dict_file)) {
        $result = file_put_contents($dict_file, json_encode(['last_id' => 0, 'lookup' => []]));
        if ($result === false) {
            aa_debug_log('Failed to create urls.json file');
            return 'error';
        }
    }

    $shortKey = '';
    $file = fopen($dict_file, 'c+');
    if ($file) {
        if (flock($file, LOCK_EX)) {
            $contents = stream_get_contents($file);
            $data = $contents ? json_decode($contents, true) : ['last_id' => 0, 'lookup' => []];

            if (isset($data['lookup'][$url])) {
                $shortKey = $data['lookup'][$url];
            } else {
                $data['last_id']++;
                $shortKey = base62_encode($data['last_id']);
                $data['lookup'][$url] = $shortKey;
            }

            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($data));
            fflush($file);
            flock($file, LOCK_UN);
        }
        fclose($file);
    }
    return $shortKey;
}

/**
 * Encode a visits array into a compressed string.
 */
function encodeVisits(array $visits)
{
    $result = '';
    ksort($visits);
    foreach ($visits as $hour => $count) {
        $letter = chr($hour + 97);
        $result .= $letter . $count;
    }
    return $result;
}

/**
 * Decode a compressed visits string back into an associative array.
 */
function decodeVisits($str)
{
    $result = [];
    $len = strlen($str);
    $i = 0;
    while ($i < $len) {
        $letter = $str[$i];
        $hour = ord($letter) - 97;
        $i++;
        $countStr = '';
        while ($i < $len && ctype_digit($str[$i])) {
            $countStr .= $str[$i];
            $i++;
        }
        $result[$hour] = (int)$countStr;
    }
    return $result;
}

/**
 * REST API callback to track a visit.
 */

function analytics_anonymous_track_visit(WP_REST_Request $request)
{
    aa_debug_log('Track visit called');

    if (is_user_logged_in()) {
        return rest_ensure_response(['success' => true, 'note' => 'User logged in, not tracking.']);
    }

    $page = $request->get_param('page');
    $query_params = $request->get_param('query_params');
    $referrer = $request->get_param('referrer');

    error_log("Current page: " . $page);
    error_log("Query parameters: " . ($query_params ?: 'none'));
    error_log("Previous page (from JS): " . ($referrer ?: 'none'));

    // Check if current page and previous page are the same (reload detection)
    if (!empty($referrer)) {
        $referrer_path = parse_url($referrer, PHP_URL_PATH);
        if ($referrer_path === null) {
            $referrer_path = '/';
        }

        $current_page = empty($page) ? '/' : $page;

        if ($referrer_path === $current_page) {
            error_log("SKIPPING: Same page reload detected - Current: " . $current_page . " | Previous: " . $referrer_path);
            return rest_ensure_response(['success' => true, 'note' => 'Page reload - not counted']);
        }
    }

    error_log("COUNTING: Different page visit - proceeding with tracking");

    if (!empty($page)) {
        $segments = explode('/', trim($page, '/'));
        foreach ($segments as $index => $segment) {
            if (!empty($segment) && strpos($segment, ',') !== false) {
                $parts = explode(',', $segment);
                $segments[$index] = $parts[0] . '...';
                $segments = array_slice($segments, 0, $index + 1);
                break;
            }
        }
        $page = '/' . implode('/', $segments);
    }

    $server_local_time = new DateTime('now', new DateTimeZone('Europe/Stockholm'));
    $hour = (int)$server_local_time->format('H');

    if (empty($page)) {
        $page = '/';
    }
    if (!$hour) {
        $hour = (int) date('H');
    }

    $shortPageKey = get_short_url_key($page);
    if ($shortPageKey === 'error') {
        return rest_ensure_response(['success' => false, 'error' => 'Failed to create URL key']);
    }

    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';
    $year  = date("Y");
    $month = date("m");
    $day   = date("d");

    $year_directory = $base_directory . "/$year";
    if (!file_exists($year_directory)) {
        wp_mkdir_p($year_directory);
    }
    $month_directory = $year_directory . "/$month";
    if (!file_exists($month_directory)) {
        wp_mkdir_p($month_directory);
    }

    $filename = $month_directory . "/{$day}.json";
    $current_date = "$year-$month-$day";

    // Load existing data or initialize a new structure
    if (file_exists($filename)) {
        $data = json_decode(file_get_contents($filename), true);
    } else {
        $data = [
            "date"   => $current_date,
            "visits" => [],
            "query_params" => [] // New section for query parameters
        ];
    }

    // Ensure query_params section exists (for backward compatibility)
    if (!isset($data["query_params"])) {
        $data["query_params"] = [];
    }

    // Track regular visits (clean, without query params)
    if (isset($data["visits"][$shortPageKey]) && is_string($data["visits"][$shortPageKey])) {
        $visits = decodeVisits($data["visits"][$shortPageKey]);
    } else {
        $visits = [];
    }

    if (!isset($visits[$hour])) {
        $visits[$hour] = 0;
    }
    $visits[$hour]++;
    $data["visits"][$shortPageKey] = encodeVisits($visits);

    // Track query parameters separately
    $query_string = $query_params ?: ''; // Use empty string if no query params

    // Initialize query params for this page if it doesn't exist
    if (!isset($data["query_params"][$shortPageKey])) {
        $data["query_params"][$shortPageKey] = [];
    }

    // Count this specific query string
    if (!isset($data["query_params"][$shortPageKey][$query_string])) {
        $data["query_params"][$shortPageKey][$query_string] = 0;
    }
    $data["query_params"][$shortPageKey][$query_string]++;

    error_log("Query param tracking: " . $query_string . " now has " . $data["query_params"][$shortPageKey][$query_string] . " visits");

    // Write updated data to a temporary file first
    $tmp_filename = $filename . '.tmp';
    $json_data = json_encode($data, JSON_UNESCAPED_SLASHES);

    if (file_put_contents($tmp_filename, $json_data, LOCK_EX) !== false) {
        rename($tmp_filename, $filename);
        aa_debug_log('Successfully saved visit data with query params');
    } else {
        aa_debug_log("Failed to write temporary analytics file: " . $tmp_filename);
        return rest_ensure_response(['success' => false, 'error' => 'Failed to save data']);
    }

    return rest_ensure_response(['success' => true]);
}
function analytics_anonymous_get_encoded_data(WP_REST_Request $request)
{
    aa_debug_log('Get encoded data called - START');
    error_log("Data request method: " . $request->get_method());
    error_log("Data request params: " . json_encode($request->get_params()));

    $start_date = sanitize_text_field($request->get_param('start'));
    $end_date   = sanitize_text_field($request->get_param('end'));

    aa_debug_log('Date range: ' . $start_date . ' to ' . $end_date);

    if (!validate_date($start_date) || !validate_date($end_date)) {
        aa_debug_log('Invalid date format provided');
        return new WP_REST_Response(['error' => 'Invalid date format'], 400);
    }

    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';
    $aggregated_data = [];
    $aggregated_query_params = [];

    // Check if directory exists
    if (!file_exists($base_directory)) {
        aa_debug_log('Analytics directory does not exist: ' . $base_directory);
        return new WP_REST_Response([
            'pages' => [],
            'query_params' => []
        ], 200);
    }

    $period = new DatePeriod(
        new DateTime($start_date),
        new DateInterval('P1D'),
        (new DateTime($end_date))->modify('+1 day')
    );

    foreach ($period as $date) {
        $year = $date->format('Y');
        $month = $date->format('m');
        $day = $date->format('d');
        $file_path = "{$base_directory}/{$year}/{$month}/{$day}.json";

        if (file_exists($file_path)) {
            $daily_data = json_decode(file_get_contents($file_path), true);

            // Aggregate regular visits data
            if (!empty($daily_data['visits'])) {
                foreach ($daily_data['visits'] as $shortKey => $encodedVisits) {
                    if (isset($aggregated_data[$shortKey])) {
                        // Decode existing data
                        $existingDecoded = decodeVisits($aggregated_data[$shortKey]);
                        $newDecoded = decodeVisits($encodedVisits);

                        // Merge and re-encode
                        foreach ($newDecoded as $hour => $count) {
                            if (!isset($existingDecoded[$hour])) {
                                $existingDecoded[$hour] = 0;
                            }
                            $existingDecoded[$hour] += $count;
                        }

                        $aggregated_data[$shortKey] = encodeVisits($existingDecoded);
                    } else {
                        $aggregated_data[$shortKey] = $encodedVisits;
                    }
                }
            }

            // Aggregate query parameters data
            if (!empty($daily_data['query_params'])) {
                foreach ($daily_data['query_params'] as $shortKey => $queryParams) {
                    if (!isset($aggregated_query_params[$shortKey])) {
                        $aggregated_query_params[$shortKey] = [];
                    }

                    foreach ($queryParams as $queryString => $count) {
                        if (!isset($aggregated_query_params[$shortKey][$queryString])) {
                            $aggregated_query_params[$shortKey][$queryString] = 0;
                        }
                        $aggregated_query_params[$shortKey][$queryString] += $count;
                    }
                }
            }
        }
    }

    aa_debug_log('Returning ' . count($aggregated_data) . ' pages of data');
    aa_debug_log('Returning ' . count($aggregated_query_params) . ' pages of query param data');

    return new WP_REST_Response([
        'pages' => $aggregated_data,
        'query_params' => $aggregated_query_params
    ], 200);
}

/**
 * Validate date format (YYYY-MM-DD).
 */
function validate_date($date)
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
}

/**
 * Fetch the URL dictionary.
 */
function analytics_anonymous_get_urls()
{
    aa_debug_log('Get URLs called');

    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';
    $dict_file = $base_directory . '/urls.json';

    if (file_exists($dict_file)) {
        $contents = file_get_contents($dict_file);
        return new WP_REST_Response(json_decode($contents), 200);
    }

    aa_debug_log('URL dictionary not found: ' . $dict_file);
    // Return empty structure instead of error
    return new WP_REST_Response(['last_id' => 0, 'lookup' => []], 200);
}

add_action('rest_api_init', function () {
    register_rest_route('analytics-anonymous/v1', '/period-stats', array(
        'methods' => 'GET',
        'callback' => 'analytics_anonymous_get_period_stats',
        'permission_callback' => '__return_true',
    ));
});

/**
 * Get analytics data aggregated by period (daily, weekly, monthly)
 */
function analytics_anonymous_get_period_stats(WP_REST_Request $request)
{
    $start_date = sanitize_text_field($request->get_param('start'));
    $end_date   = sanitize_text_field($request->get_param('end'));
    $period     = sanitize_text_field($request->get_param('period')); // 'daily', 'weekly', 'monthly'

    if (!validate_date($start_date) || !validate_date($end_date)) {
        return new WP_REST_Response(['error' => 'Invalid date format'], 400);
    }

    if (!in_array($period, ['daily', 'weekly', 'monthly'])) {
        return new WP_REST_Response(['error' => 'Invalid period. Use daily, weekly, or monthly'], 400);
    }

    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';

    if (!file_exists($base_directory)) {
        return new WP_REST_Response([
            'periods' => [],
            'page_stats' => [],
            'total_visits' => 0
        ], 200);
    }

    // Get all daily data first
    $daily_data = get_daily_data_range($base_directory, $start_date, $end_date);

    // Aggregate by requested period
    $period_data = aggregate_by_period($daily_data, $period, $start_date, $end_date);

    // Calculate page statistics
    $page_stats = calculate_page_stats($daily_data);

    // Calculate total visits
    $total_visits = array_sum(array_map(function ($period) {
        return $period['visits'];
    }, $period_data));

    return new WP_REST_Response([
        'periods' => $period_data,
        'page_stats' => $page_stats,
        'total_visits' => $total_visits,
        'period_type' => $period
    ], 200);
}

/**
 * Get daily data for a date range
 */
function get_daily_data_range($base_directory, $start_date, $end_date)
{
    $daily_data = [];

    $period = new DatePeriod(
        new DateTime($start_date),
        new DateInterval('P1D'),
        (new DateTime($end_date))->modify('+1 day')
    );

    foreach ($period as $date) {
        $year = $date->format('Y');
        $month = $date->format('m');
        $day = $date->format('d');
        $file_path = "{$base_directory}/{$year}/{$month}/{$day}.json";

        $date_key = $date->format('Y-m-d');
        $daily_data[$date_key] = [
            'date' => $date_key,
            'visits' => [],
            'query_params' => []
        ];

        if (file_exists($file_path)) {
            $file_data = json_decode(file_get_contents($file_path), true);
            if ($file_data) {
                $daily_data[$date_key]['visits'] = $file_data['visits'] ?? [];
                $daily_data[$date_key]['query_params'] = $file_data['query_params'] ?? [];
            }
        }
    }

    return $daily_data;
}

/**
 * Aggregate daily data by period
 */
function aggregate_by_period($daily_data, $period, $start_date, $end_date)
{
    $aggregated = [];

    foreach ($daily_data as $date_key => $day_data) {
        $date = new DateTime($date_key);

        // Determine period key
        if ($period === 'daily') {
            $period_key = $date_key;
            $period_label = $date->format('M j');
        } elseif ($period === 'weekly') {
            // Get Monday of the week
            $monday = clone $date;
            $monday->modify('monday this week');
            $period_key = $monday->format('Y-W');
            $period_label = 'Week of ' . $monday->format('M j');
        } elseif ($period === 'monthly') {
            $period_key = $date->format('Y-m');
            $period_label = $date->format('M Y');
        }

        // Initialize period if not exists
        if (!isset($aggregated[$period_key])) {
            $aggregated[$period_key] = [
                'period' => $period_key,
                'label' => $period_label,
                'visits' => 0,
                'unique_pages' => 0,
                'pages' => []
            ];
        }

        // Count visits for this day
        $day_visits = 0;
        $day_pages = [];

        foreach ($day_data['visits'] as $short_key => $encoded_visits) {
            $page_visits = sum_encoded_visits($encoded_visits);
            $day_visits += $page_visits;

            if (!isset($day_pages[$short_key])) {
                $day_pages[$short_key] = 0;
            }
            $day_pages[$short_key] += $page_visits;
        }

        // Add to period totals
        $aggregated[$period_key]['visits'] += $day_visits;

        foreach ($day_pages as $short_key => $visits) {
            if (!isset($aggregated[$period_key]['pages'][$short_key])) {
                $aggregated[$period_key]['pages'][$short_key] = 0;
            }
            $aggregated[$period_key]['pages'][$short_key] += $visits;
        }

        $aggregated[$period_key]['unique_pages'] = count($aggregated[$period_key]['pages']);
    }

    // Sort by period key and return values only
    ksort($aggregated);
    return array_values($aggregated);
}

/**
 * Calculate page statistics across all periods
 */
function calculate_page_stats($daily_data)
{
    $page_totals = [];

    foreach ($daily_data as $day_data) {
        foreach ($day_data['visits'] as $short_key => $encoded_visits) {
            if (!isset($page_totals[$short_key])) {
                $page_totals[$short_key] = [
                    'total_visits' => 0,
                    'query_params' => []
                ];
            }

            $page_totals[$short_key]['total_visits'] += sum_encoded_visits($encoded_visits);

            // Aggregate query params
            if (isset($day_data['query_params'][$short_key])) {
                foreach ($day_data['query_params'][$short_key] as $query_string => $count) {
                    if (!isset($page_totals[$short_key]['query_params'][$query_string])) {
                        $page_totals[$short_key]['query_params'][$query_string] = 0;
                    }
                    $page_totals[$short_key]['query_params'][$query_string] += $count;
                }
            }
        }
    }

    // Sort pages by total visits
    uasort($page_totals, function ($a, $b) {
        return $b['total_visits'] - $a['total_visits'];
    });

    return $page_totals;
}

/**
 * Sum encoded visits string
 */
function sum_encoded_visits($encoded)
{
    if (!is_string($encoded)) return 0;

    $total = 0;
    $len = strlen($encoded);
    $i = 0;

    while ($i < $len) {
        // Skip the letter (hour indicator)
        $i++;

        // Read the number
        $countStr = '';
        while ($i < $len && ctype_digit($encoded[$i])) {
            $countStr .= $encoded[$i];
            $i++;
        }

        if ($countStr !== '') {
            $total += (int)$countStr;
        }
    }

    return $total;
}

// Register REST routes - moved to init hook for better compatibility
add_action('init', function () {
    aa_debug_log('Init hook called');
});

add_action('rest_api_init', function () {
    aa_debug_log('REST API init called');

    register_rest_route('analytics-anonymous/v1', '/track', array(
        'methods' => 'POST',
        'callback' => 'analytics_anonymous_track_visit',
        'permission_callback' => '__return_true',
    ));

    register_rest_route('analytics-anonymous/v1', '/data', array(
        'methods' => 'GET',
        'callback' => 'analytics_anonymous_get_encoded_data',
        'permission_callback' => '__return_true',
    ));

    register_rest_route('analytics-anonymous/v1', '/urls', array(
        'methods' => 'GET',
        'callback' => 'analytics_anonymous_get_urls',
        'permission_callback' => '__return_true',
    ));
});

// Test endpoint to debug REST API
add_action('rest_api_init', function () {
    register_rest_route('analytics-anonymous/v1', '/test', array(
        'methods' => 'GET',
        'callback' => function () {
            return new WP_REST_Response(['status' => 'REST API working', 'time' => current_time('mysql')], 200);
        },
        'permission_callback' => '__return_true',
    ));
});

add_action('wp_footer', 'analytics_anonymous_insert_script');
function analytics_anonymous_insert_script()
{
    // If the user is logged in, don't output the tracking script.
    if (is_user_logged_in()) {
        return;
    }

    // Get the proper REST URL.
    $rest_url = esc_url(get_rest_url(null, 'analytics-anonymous/v1/track'));
?>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function() {
            // Detect if this is a page reload
            let isReload = false;
            let navigationType = 'navigate'; // default

            // Modern way to detect reload
            if (performance.getEntriesByType && performance.getEntriesByType('navigation').length > 0) {
                const navEntry = performance.getEntriesByType('navigation')[0];
                navigationType = navEntry.type;
                isReload = (navEntry.type === 'reload');
            }
            // Fallback for older browsers
            else if (performance.navigation) {
                isReload = (performance.navigation.type === 1); // 1 = reload
                navigationType = performance.navigation.type === 1 ? 'reload' : 'navigate';
            }

            // Get clean pathname and query parameters separately
            let currentPage = window.location.pathname;
            let queryParams = window.location.search; // Includes the '?' if present

            // Determine the correct referrer and clean it
            let referrer = document.referrer;
            let cleanReferrer = '';
            let referrerQueryParams = '';

            if (isReload) {
                // On reload, the referrer should be the current page (without query params)
                cleanReferrer = window.location.origin + currentPage;
                referrerQueryParams = queryParams; // Keep current query params for reload
            } else if (referrer) {
                // Extract pathname and query params from referrer URL
                try {
                    const referrerUrl = new URL(referrer);
                    cleanReferrer = referrerUrl.origin + referrerUrl.pathname;
                    referrerQueryParams = referrerUrl.search; // Includes the '?' if present
                } catch (e) {
                    // Fallback if URL parsing fails
                    const parts = referrer.split('?');
                    cleanReferrer = parts[0].split('#')[0];
                    referrerQueryParams = parts.length > 1 ? '?' + parts[1].split('#')[0] : '';
                }
            }

            fetch("<?php echo $rest_url; ?>", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    page: currentPage,
                    query_params: queryParams,
                    hour: new Date().getHours(),
                    referrer: cleanReferrer,
                    referrer_query_params: referrerQueryParams,
                    navigation_type: navigationType,
                    is_reload: isReload
                })
            }).catch(function(error) {
                console.error("Analytics Anonymous REST error:", error);
            });
        });
    </script>
    <?php
}

add_action('wp_dashboard_setup', function () {
    wp_add_dashboard_widget(
        'analytics_anonymous',
        'Analytics Anonymous',
        'analytics_anonymous_dashboard_widget'
    );
});

function analytics_anonymous_dashboard_widget()
{
    include plugin_dir_path(__FILE__) . 'widget.php';
}

include_once plugin_dir_path(__FILE__) . 'admin/full-stats-page.php';



// Add mock data generator to Tools menu
add_action('admin_menu', function () {
    add_submenu_page(
        'tools.php',
        'Generate Mock Analytics Data',
        'Mock Analytics Data',
        'manage_options',
        'generate-mock-data',
        'analytics_anonymous_mock_data_page'
    );
});

function analytics_anonymous_mock_data_page()
{
    if (isset($_POST['generate_data'])) {
        analytics_anonymous_generate_mock_data();
    } else {
    ?>
        <div class="wrap">
            <h1>Generate Mock Analytics Data</h1>
            <p>This will generate 30 days of realistic analytics data for testing your dashboard.</p>
            <p><strong>⚠️ Warning:</strong> This will overwrite any existing analytics data!</p>

            <h3>What will be generated:</h3>
            <ul>
                <li>✅ 30 days of visit data (going back from today)</li>
                <li>✅ 11 realistic pages with varying popularity</li>
                <li>✅ Realistic hourly patterns (more visits during business hours)</li>
                <li>✅ Weekend vs weekday patterns (less traffic on weekends)</li>
                <li>✅ Query parameters (UTM codes, search terms, etc.)</li>
                <li>✅ 500-1500 total visits per day (varies by day type)</li>
            </ul>

            <form method="post">
                <p>
                    <input type="submit" name="generate_data" class="button button-primary" value="Generate Mock Data" onclick="return confirm('Are you sure? This will overwrite existing analytics data!');">
                </p>
            </form>
        </div>
<?php
    }
}

function analytics_anonymous_generate_mock_data()
{
    echo '<div class="wrap"><h1>Generating Mock Data...</h1>';

    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';

    // Ensure directory exists
    if (!file_exists($base_directory)) {
        wp_mkdir_p($base_directory);
    }

    // Define realistic pages with their relative popularity
    $pages = [
        '/' => 40,              // Home page - most popular
        '/about/' => 15,        // About page
        '/contact/' => 10,      // Contact page
        '/blog/' => 25,         // Blog listing
        '/services/' => 12,     // Services page
        '/products/' => 18,     // Products page
        '/blog/getting-started-with-wordpress/' => 8,
        '/blog/top-10-seo-tips/' => 6,
        '/blog/contact-form-guide/' => 5,
        '/privacy-policy/' => 3,
        '/terms-of-service/' => 2,
    ];

    // Query parameters with their likelihood (percentage)
    $query_params = [
        '' => 70,                           // No parameters
        '?utm_source=google' => 10,         // Google traffic
        '?utm_source=facebook' => 5,        // Facebook traffic
        '?utm_source=newsletter' => 3,      // Newsletter
        '?ref=twitter' => 2,                // Twitter
        '?s=wordpress' => 4,                // Search
        '?s=plugins' => 2,                  // Plugin search
        '?utm_campaign=spring2025' => 2,    // Campaign
        '?lang=en' => 1,                    // Language
        '?utm_medium=email' => 1,           // Email
    ];

    // Generate URLs dictionary
    $dict_file = $base_directory . '/urls.json';
    $url_data = ['last_id' => 0, 'lookup' => []];

    foreach (array_keys($pages) as $url) {
        $url_data['last_id']++;
        $short_key = base62_encode($url_data['last_id']);
        $url_data['lookup'][$url] = $short_key;
    }

    file_put_contents($dict_file, json_encode($url_data, JSON_UNESCAPED_SLASHES));
    echo '<p>✅ Generated URLs dictionary with ' . count($pages) . ' pages</p>';

    // Generate 30 days of data
    $end_date = new DateTime();
    $start_date = new DateTime();
    $start_date->modify('-30 days');
    $current_date = clone $start_date;

    $total_days = 0;
    while ($current_date <= $end_date) {
        $year = $current_date->format('Y');
        $month = $current_date->format('m');
        $day = $current_date->format('d');

        // Create directories
        $year_dir = $base_directory . "/$year";
        $month_dir = $year_dir . "/$month";
        if (!file_exists($year_dir)) wp_mkdir_p($year_dir);
        if (!file_exists($month_dir)) wp_mkdir_p($month_dir);

        $filename = $month_dir . "/$day.json";

        // Calculate daily multiplier
        $day_of_week = (int)$current_date->format('w');
        $is_weekend = ($day_of_week == 0 || $day_of_week == 6);
        $base_multiplier = $is_weekend ? 0.4 : 1.0;
        $daily_multiplier = $base_multiplier * (0.8 + (mt_rand(0, 40) / 100));

        $data = [
            'date' => $current_date->format('Y-m-d'),
            'visits' => [],
            'query_params' => []
        ];

        // Generate data for each page
        foreach ($pages as $page_url => $base_popularity) {
            $short_key = $url_data['lookup'][$page_url];
            $daily_visits = round($base_popularity * $daily_multiplier);

            if ($daily_visits > 0) {
                // Distribute across hours (business hours peak)
                $hourly_visits = distribute_visits_across_hours($daily_visits);
                $data['visits'][$short_key] = encodeVisits($hourly_visits);

                // Generate query params
                $page_query_params = [];
                $remaining = $daily_visits;

                foreach ($query_params as $param => $weight) {
                    if ($remaining <= 0) break;
                    $param_visits = round(($weight / 100) * $daily_visits);
                    $param_visits = min($param_visits, $remaining);
                    if ($param_visits > 0) {
                        $page_query_params[$param] = $param_visits;
                        $remaining -= $param_visits;
                    }
                }

                if ($remaining > 0) {
                    $page_query_params[''] = ($page_query_params[''] ?? 0) + $remaining;
                }

                $data['query_params'][$short_key] = $page_query_params;
            }
        }

        file_put_contents($filename, json_encode($data, JSON_UNESCAPED_SLASHES));
        $total_days++;
        $current_date->modify('+1 day');
    }

    echo '<p>✅ Generated ' . $total_days . ' days of analytics data</p>';
    echo '<h2>🎉 Mock data generation complete!</h2>';
    echo '<p><a href="' . admin_url('admin.php?page=analytics-anonymous') . '" class="button button-primary">View Analytics Dashboard</a></p>';
    echo '<p><a href="' . admin_url('index.php') . '" class="button">Go to Dashboard Widget</a></p>';
    echo '</div>';
}

function distribute_visits_across_hours($total_visits)
{
    // Realistic hourly distribution (business hours peak)
    $hourly_weights = [
        0 => 0.5,
        1 => 0.3,
        2 => 0.2,
        3 => 0.1,
        4 => 0.1,
        5 => 0.2,
        6 => 0.5,
        7 => 1.0,
        8 => 2.0,
        9 => 3.5,
        10 => 4.0,
        11 => 4.5,
        12 => 4.0,
        13 => 4.5,
        14 => 5.0,
        15 => 4.8,
        16 => 4.2,
        17 => 3.5,
        18 => 3.0,
        19 => 2.5,
        20 => 2.8,
        21 => 2.2,
        22 => 1.5,
        23 => 1.0
    ];

    $total_weight = array_sum($hourly_weights);
    $hourly_visits = [];
    $remaining = $total_visits;

    foreach ($hourly_weights as $hour => $weight) {
        if ($hour == 23) {
            $visits = $remaining;
        } else {
            $visits = round(($weight / $total_weight) * $total_visits);
            $remaining -= $visits;
        }

        if ($visits > 0) {
            $hourly_visits[$hour] = $visits;
        }
    }

    return $hourly_visits;
}
