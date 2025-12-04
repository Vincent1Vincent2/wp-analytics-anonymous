<?php

function analytics_anonymous_prune_old_data()
{
    $base_directory = WP_CONTENT_DIR . '/analytics-anonymous';
    $today = new DateTime();
    $threshold = clone $today;
    $threshold->modify('-1 month'); // Data older than this will be pruned

    foreach (new DirectoryIterator($base_directory) as $yearDir) {
        if ($yearDir->isDot() || !$yearDir->isDir()) continue;

        foreach (new DirectoryIterator($yearDir->getPathname()) as $monthDir) {
            if ($monthDir->isDot() || !$monthDir->isDir()) continue;

            foreach (new DirectoryIterator($monthDir->getPathname()) as $file) {
                if ($file->isDot() || $file->getExtension() !== 'json') continue;

                $fileDate = DateTime::createFromFormat('Y/m/d', $yearDir->getFilename() . '/' . $monthDir->getFilename() . '/' . $file->getBasename('.json'));
                if (!$fileDate || $fileDate >= $threshold) continue; // Skip if within retention period

                // Convert hourly visits to daily total
                $data = json_decode(file_get_contents($file->getPathname()), true);
                if (!$data || !isset($data['visits']) || !is_array($data['visits'])) continue;

                $dailyTotals = [];
                foreach ($data['visits'] as $page => $visits) {
                    if (!is_array($visits)) continue;
                    $totalVisits = array_sum(array_column($visits, 1)); // Sum all hourly visits
                    $dailyTotals[$page] = $totalVisits;
                }

                // Overwrite with new format
                $newData = [
                    "date"   => $fileDate->format('Y-m-d'),
                    "visits" => $dailyTotals
                ];
                file_put_contents($file->getPathname(), json_encode($newData, JSON_UNESCAPED_SLASHES));
            }
        }
    }
}

// Schedule the hourly event if it's not already scheduled.
add_action('wp', function () {
    if (!wp_next_scheduled('analytics_anonymous_prune_event')) {
        wp_schedule_event(time(), 'daily', 'analytics_anonymous_prune_event');
    }
});

// Hook our prune function to the scheduled event.
add_action('analytics_anonymous_prune_event', 'analytics_anonymous_prune_old_data');

/**
 * Optionally, clear the scheduled event when the plugin is deactivated.
 */
register_deactivation_hook(__FILE__, function () {
    $timestamp = wp_next_scheduled('analytics_anonymous_prune_event');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'analytics_anonymous_prune_event');
    }
});
