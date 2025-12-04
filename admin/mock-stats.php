<?php

/**
 * Mock Data Generator for Analytics Anonymous
 * 
 * Run this script ONCE to generate a month's worth of realistic analytics data
 * 
 */

if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

class AnalyticsMockDataGenerator
{
    private $base_directory;
    private $pages;
    private $query_params;

    public function __construct()
    {
        $this->base_directory = WP_CONTENT_DIR . '/analytics-anonymous';

        // Define realistic pages for a typical website
        $this->pages = [
            '/' => 40,              // Home page - most popular
            '/about/' => 15,        // About page
            '/contact/' => 10,      // Contact page
            '/blog/' => 25,         // Blog listing
            '/services/' => 12,     // Services page
            '/products/' => 18,     // Products page
            '/blog/post-1/' => 8,   // Blog post 1
            '/blog/post-2/' => 6,   // Blog post 2
            '/blog/post-3/' => 5,   // Blog post 3
            '/privacy/' => 3,       // Privacy page
            '/terms/' => 2,         // Terms page
        ];

        // Define realistic query parameters
        $this->query_params = [
            '' => 70,                           // No parameters - most common
            '?utm_source=google' => 10,         // Google traffic
            '?utm_source=facebook' => 5,        // Facebook traffic
            '?utm_source=newsletter' => 3,      // Newsletter traffic
            '?ref=twitter' => 2,                // Twitter traffic
            '?s=search+term' => 4,              // Search queries
            '?s=wordpress' => 2,                // WordPress search
            '?utm_campaign=summer' => 2,        // Campaign traffic
            '?utm_medium=email' => 1,           // Email traffic
            '?lang=en' => 1,                    // Language parameter
        ];
    }

    public function generateMockData()
    {
        echo "<h2>Generating Mock Analytics Data...</h2>\n";

        // Ensure directory exists
        if (!file_exists($this->base_directory)) {
            wp_mkdir_p($this->base_directory);
        }

        // Generate URLs dictionary first
        $this->generateUrlsDictionary();

        // Generate data for the last 30 days
        $end_date = new DateTime();
        $start_date = new DateTime();
        $start_date->modify('-30 days');

        $current_date = clone $start_date;

        while ($current_date <= $end_date) {
            $this->generateDayData($current_date);
            echo "Generated data for " . $current_date->format('Y-m-d') . "<br>\n";
            $current_date->modify('+1 day');
        }

        echo "<h3>✅ Mock data generation complete!</h3>\n";
        echo "<p>Generated 30 days of realistic analytics data.</p>\n";
        echo "<p><a href='" . admin_url('admin.php?page=analytics-anonymous') . "'>View Analytics Dashboard</a></p>\n";
    }

    private function generateUrlsDictionary()
    {
        $dict_file = $this->base_directory . '/urls.json';

        $url_data = [
            'last_id' => 0,
            'lookup' => []
        ];

        foreach (array_keys($this->pages) as $url) {
            $url_data['last_id']++;
            $short_key = $this->base62_encode($url_data['last_id']);
            $url_data['lookup'][$url] = $short_key;
        }

        file_put_contents($dict_file, json_encode($url_data, JSON_UNESCAPED_SLASHES));
    }

    private function generateDayData($date)
    {
        $year = $date->format('Y');
        $month = $date->format('m');
        $day = $date->format('d');

        // Create directory structure
        $year_dir = $this->base_directory . "/$year";
        $month_dir = $year_dir . "/$month";

        if (!file_exists($year_dir)) {
            wp_mkdir_p($year_dir);
        }
        if (!file_exists($month_dir)) {
            wp_mkdir_p($month_dir);
        }

        $filename = $month_dir . "/$day.json";

        // Calculate base visit multiplier based on day of week
        $day_of_week = (int)$date->format('w'); // 0 = Sunday
        $is_weekend = ($day_of_week == 0 || $day_of_week == 6);
        $base_multiplier = $is_weekend ? 0.3 : 1.0; // Less traffic on weekends

        // Add some randomness to make it realistic
        $daily_multiplier = $base_multiplier * (0.7 + (mt_rand(0, 60) / 100)); // 0.7 to 1.3

        $data = [
            'date' => $date->format('Y-m-d'),
            'visits' => [],
            'query_params' => []
        ];

        // Load URLs dictionary
        $urls_file = $this->base_directory . '/urls.json';
        $urls_data = json_decode(file_get_contents($urls_file), true);
        $url_lookup = array_flip($urls_data['lookup']); // Flip to get short_key => url

        // Generate visits for each page
        foreach ($this->pages as $page_url => $base_popularity) {
            $short_key = $urls_data['lookup'][$page_url];

            // Calculate daily visits for this page
            $daily_visits = round($base_popularity * $daily_multiplier);

            if ($daily_visits > 0) {
                // Distribute visits across hours (more during business hours)
                $hourly_visits = $this->distributeVisitsAcrossHours($daily_visits);

                // Encode visits
                $data['visits'][$short_key] = $this->encodeVisits($hourly_visits);

                // Generate query parameters for this page
                $data['query_params'][$short_key] = $this->generateQueryParams($daily_visits);
            }
        }

        // Save the data
        file_put_contents($filename, json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    private function distributeVisitsAcrossHours($total_visits)
    {
        $hourly_distribution = [
            0 => 0.5,   // 12 AM - 1 AM
            1 => 0.3,   // 1 AM - 2 AM
            2 => 0.2,   // 2 AM - 3 AM
            3 => 0.1,   // 3 AM - 4 AM
            4 => 0.1,   // 4 AM - 5 AM
            5 => 0.2,   // 5 AM - 6 AM
            6 => 0.5,   // 6 AM - 7 AM
            7 => 1.0,   // 7 AM - 8 AM
            8 => 2.0,   // 8 AM - 9 AM
            9 => 3.5,   // 9 AM - 10 AM
            10 => 4.0,  // 10 AM - 11 AM
            11 => 4.5,  // 11 AM - 12 PM
            12 => 4.0,  // 12 PM - 1 PM
            13 => 4.5,  // 1 PM - 2 PM
            14 => 5.0,  // 2 PM - 3 PM (peak)
            15 => 4.8,  // 3 PM - 4 PM
            16 => 4.2,  // 4 PM - 5 PM
            17 => 3.5,  // 5 PM - 6 PM
            18 => 3.0,  // 6 PM - 7 PM
            19 => 2.5,  // 7 PM - 8 PM
            20 => 2.8,  // 8 PM - 9 PM
            21 => 2.2,  // 9 PM - 10 PM
            22 => 1.5,  // 10 PM - 11 PM
            23 => 1.0,  // 11 PM - 12 AM
        ];

        $total_weight = array_sum($hourly_distribution);
        $hourly_visits = [];

        $remaining_visits = $total_visits;

        foreach ($hourly_distribution as $hour => $weight) {
            if ($hour == 23) {
                // Last hour gets remaining visits
                $visits = $remaining_visits;
            } else {
                $visits = round(($weight / $total_weight) * $total_visits);
                $remaining_visits -= $visits;
            }

            if ($visits > 0) {
                $hourly_visits[$hour] = $visits;
            }
        }

        return $hourly_visits;
    }

    private function generateQueryParams($total_visits)
    {
        $query_params = [];
        $remaining_visits = $total_visits;

        foreach ($this->query_params as $param => $weight) {
            if ($remaining_visits <= 0) break;

            // Calculate visits for this parameter
            $param_visits = round(($weight / 100) * $total_visits);
            $param_visits = min($param_visits, $remaining_visits);

            if ($param_visits > 0) {
                $query_params[$param] = $param_visits;
                $remaining_visits -= $param_visits;
            }
        }

        // If there are remaining visits, add them to the "no parameters" group
        if ($remaining_visits > 0) {
            $query_params[''] = ($query_params[''] ?? 0) + $remaining_visits;
        }

        return $query_params;
    }

    private function encodeVisits($visits)
    {
        $result = '';
        ksort($visits);
        foreach ($visits as $hour => $count) {
            $letter = chr($hour + 97);
            $result .= $letter . $count;
        }
        return $result;
    }

    private function base62_encode($num)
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
}

add_action('admin_menu', function () {
    add_submenu_page(
        'tools.php',
        'Generate Mock Analytics Data',
        'Mock Analytics Data',
        'manage_options',
        'generate-mock-data',
        function () {
            if (isset($_POST['generate_data'])) {
                $generator = new AnalyticsMockDataGenerator();
                $generator->generateMockData();
            } else {
?>
            <div class="wrap">
                <h1>Generate Mock Analytics Data</h1>
                <p>This will generate 30 days of realistic analytics data for testing purposes.</p>
                <p><strong>Warning:</strong> This will overwrite any existing analytics data!</p>

                <form method="post">
                    <p>
                        <input type="submit" name="generate_data" class="button button-primary" value="Generate Mock Data" onclick="return confirm('Are you sure? This will overwrite existing analytics data!');">
                    </p>
                </form>
            </div>
<?php
            }
        }
    );
});

// If running as standalone script
if (!defined('ABSPATH') && basename($_SERVER['PHP_SELF']) == 'generate-mock-data.php') {
    $generator = new AnalyticsMockDataGenerator();
    $generator->generateMockData();
}
?>