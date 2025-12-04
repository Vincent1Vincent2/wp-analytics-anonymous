<?php

/**
 * Widget File for Analytics Anonymous
 *
 * This file outputs the widget container with minimal HTML.
 * All heavy lifting (aggregating stats and decoding the encoded m1:a1b2c12 format)
 * is done on the client by calling a REST endpoint.
 */
?>
<div id="analytics-anonymous-widget" style="padding: 10px; border: 1px solid #ccc; background: #fff;">
    <!-- Static SVG header (as in the original) -->
    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="26" fill="none">
        <g stroke="#000" stroke-width="1.751" clip-path="url(#a)">
            <path d="M1.32 26v-8.252h11.002V26" />
            <path d="M12.322 26V9.497h11.003V26m0 0V1.245h11.002V26" />
        </g>
        <defs>
            <clipPath id="a">
                <path fill="#fff" d="M0 .145h35.757V26H0z" />
            </clipPath>
        </defs>
    </svg>

    <h3><i>Analytics Anonymous Dashboard</i></h3>

    <!-- Tab Navigation -->
    <div style="margin-bottom: 10px; border-bottom: 1px solid #ccc;">
        <button class="aa-tab-button active" onclick="switchTab('overview')" style="padding: 8px 16px; margin-right: 5px; border: none; background: #f0f0f0; cursor: pointer;">Overview</button>
        <button class="aa-tab-button" onclick="switchTab('pages')" style="padding: 8px 16px; border: none; background: #f9f9f9; cursor: pointer;">Top pages</button>
        <button class="aa-tab-button" onclick="switchTab('details')" style="padding: 8px 16px; border: none; background: #f9f9f9; cursor: pointer;">Page details</button>

    </div>

    <!-- Tab Content Containers -->
    <div id="aa-tab-overview" class="aa-tab-content">
        <div id="analytics-anonymous-content">
            <p>Loading data...</p>
        </div>
    </div>

    <div id="aa-tab-pages" class="aa-tab-content" style="display: none;">
        <div id="analytics-top-pages">
            <p>Loading top pages...</p>
        </div>
    </div>

    <div id="aa-tab-details" class="aa-tab-content" style="display: none;">
        <div id="analytics-page-details">
            <p>Loading page details...</p>
        </div>
    </div>

    <a class="button-primary" href="<?php echo admin_url("admin.php?page=analytics-anonymous"); ?>">View Full Analytics Dashboard</a>
</div>

<style>
    .aa-tab-button.active {
        background: #f0f0f0 !important;
        border-bottom: 2px solid #0073aa !important;
    }

    .aa-tab-content {
        min-height: 200px;
    }

    .page-detail-item {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 4px;
        margin-bottom: 15px;
        padding: 15px;
    }

    .page-title {
        font-weight: bold;
        margin-bottom: 10px;
        color: #333;
        font-size: 16px;
    }

    .query-param-list {
        margin-top: 10px;
        font-size: 14px;
        color: #666;
    }

    .query-param-item {
        margin: 5px 0;
        padding: 3px 0;
        color: #555;
    }

    .comparison-section {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 15px;
    }

    .comparison-section h4 {
        margin: 0 0 10px 0;
        color: #333;
        font-size: 16px;
    }

    .comparison-stats {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .stat-item {
        text-align: center;
    }

    .stat-label {
        font-size: 12px;
        color: #666;
        margin-bottom: 5px;
    }

    .stat-value {
        font-size: 18px;
        font-weight: bold;
        color: #0073aa;
    }

    .comparison-trend {
        text-align: center;
        font-size: 14px;
        font-weight: bold;
    }

    .trend-positive {
        color: #4caf50;
    }

    .trend-negative {
        color: #f44336;
    }

    .trend-neutral {
        color: #666;
    }
</style>

<script>
    // Tab switching functionality
    function switchTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.aa-tab-content').forEach(tab => {
            tab.style.display = 'none';
        });

        // Remove active class from all buttons
        document.querySelectorAll('.aa-tab-button').forEach(btn => {
            btn.classList.remove('active');
        });

        // Show selected tab and mark button as active
        document.getElementById('aa-tab-' + tabName).style.display = 'block';
        event.target.classList.add('active');
    }

    // Immediately invoked function to scope our variables.
    (function() {
        /**
         * Decode a compressed visits string (e.g., "b13c4d2e4") into an object.
         * The encoding maps an hour to a letter (hour + 97 = char code) followed by the count.
         * @param {string} encoded - The encoded visits string.
         * @returns {Object} - An object with hour (number) as key and count as value.
         */
        function decodeVisits(encoded) {
            const result = {};
            let i = 0;
            while (i < encoded.length) {
                const letter = encoded[i];
                const hour = letter.charCodeAt(0) - 97;
                i++;
                let countStr = '';
                while (i < encoded.length && /[0-9]/.test(encoded[i])) {
                    countStr += encoded[i];
                    i++;
                }
                result[hour] = parseInt(countStr, 10);
            }
            return result;
        }

        /**
         * Sums the visit counts from an encoded visits string.
         * @param {string} encoded - The encoded visits string.
         * @returns {number} - The total visits.
         */
        function sumVisits(encoded) {
            const decoded = decodeVisits(encoded);
            let total = 0;
            for (const hour in decoded) {
                total += decoded[hour];
            }
            return total;
        }

        /**
         * Sums the visit counts from encoded data object.
         * @param {Object} data - Object containing encoded visit strings.
         * @returns {number} - The total visits.
         */
        function sumEncodedData(data) {
            let total = 0;
            for (const shortKey in data) {
                if (data.hasOwnProperty(shortKey)) {
                    const encoded = data[shortKey];
                    if (typeof encoded === 'string') {
                        total += sumVisits(encoded);
                    }
                }
            }
            return total;
        }

        function fetchStats(startDate, endDate) {
            const endpoint = '<?php echo esc_url(get_rest_url(null, "analytics-anonymous/v1/data")); ?>';
            const url = endpoint + '?start=' + startDate + '&end=' + endDate;
            return fetch(url).then(response => response.json());
        }

        function fetchUrls() {
            const endpoint = '<?php echo esc_url(get_rest_url(null, "analytics-anonymous/v1/urls")); ?>';
            return fetch(endpoint).then(response => response.json());
        }

        function formatDate(date) {
            return date.toISOString().split('T')[0];
        }

        function calculatePercentageChange(current, previous) {
            if (previous === 0) {
                return current > 0 ? 100 : 0;
            }
            return Math.round(((current - previous) / previous) * 100);
        }

        function renderTrend(current, previous) {
            const percentChange = calculatePercentageChange(current, previous);

            if (current > previous) {
                return `<span class="trend-positive">↗ +${percentChange}%</span>`;
            } else if (current < previous) {
                return `<span class="trend-negative">↘ ${Math.abs(percentChange)}%</span>`;
            } else {
                return `<span class="trend-neutral">→ 0%</span>`;
            }
        }

        function renderPageStats() {

        }

        function renderPageDetails(statsData, urls) {
            const swappedUrls = Object.fromEntries(Object.entries(urls.lookup).map(([key, value]) => [value, key]));

            // Combine visit data with query params data
            let pageDetails = [];

            for (const shortKey in statsData.pages) {
                const encoded = statsData.pages[shortKey];
                const totalVisits = sumVisits(encoded);
                const pagePath = swappedUrls[shortKey] || 'Unknown';

                // Get query params for this page
                const queryParams = statsData.query_params && statsData.query_params[shortKey] ?
                    statsData.query_params[shortKey] : {};

                // Calculate total visits tracked by query params
                let trackedVisits = 0;
                for (const count of Object.values(queryParams)) {
                    trackedVisits += count;
                }

                // Calculate untracked visits (visits that happened before query param tracking was enabled)
                const untrackedVisits = totalVisits - trackedVisits;

                // If there are untracked visits, add them to "(no parameters)"
                if (untrackedVisits > 0) {
                    const noParamsKey = '';
                    if (queryParams[noParamsKey]) {
                        queryParams[noParamsKey] += untrackedVisits;
                    } else {
                        queryParams[noParamsKey] = untrackedVisits;
                    }
                }

                pageDetails.push({
                    shortKey,
                    pagePath,
                    totalVisits,
                    queryParams
                });
            }

            // Sort by total visits descending
            pageDetails.sort((a, b) => b.totalVisits - a.totalVisits);

            // Generate HTML
            let html = ''

            if (pageDetails.length === 0) {
                html += '<p>No page data available.</p>';
            } else {
                pageDetails.forEach(page => {
                    html += `<div class="page-detail-item">`;
                    html += `<div class="page-title">${page.pagePath} - ${page.totalVisits} total visits</div>`;

                    if (Object.keys(page.queryParams).length > 0) {
                        html += `<div class="query-param-list">Query parameter breakdown:`;

                        // Sort query params by count descending
                        const sortedParams = Object.entries(page.queryParams)
                            .sort((a, b) => b[1] - a[1]);

                        sortedParams.forEach(([queryString, count]) => {
                            const displayQuery = queryString === '' ? '(no parameters)' : queryString;
                            html += `<div class="query-param-item">• ${displayQuery}: ${count} visits</div>`;
                        });

                        html += `</div>`;
                    } else {
                        html += `<div class="query-param-list">(No query parameter data available)</div>`;
                    }

                    html += `</div>`;
                });
            }

            return html;
        }

        // Calculate date ranges
        const today = new Date();
        const yesterday = new Date(today);
        yesterday.setDate(today.getDate() - 1);

        // Calculate week ranges (Monday to Sunday)
        const dayOfWeek = today.getDay() === 0 ? 7 : today.getDay();
        const startThisWeek = new Date(today);
        startThisWeek.setDate(today.getDate() - (dayOfWeek - 1));
        const endThisWeek = new Date(startThisWeek);
        endThisWeek.setDate(startThisWeek.getDate() + 6);

        const startLastWeek = new Date(startThisWeek);
        startLastWeek.setDate(startThisWeek.getDate() - 7);
        const endLastWeek = new Date(endThisWeek);
        endLastWeek.setDate(endThisWeek.getDate() - 7);

        // Calculate year ranges
        const startThisYear = new Date(today.getFullYear(), 0, 1);
        const endThisYear = new Date(today.getFullYear(), 11, 31);
        const startLastYear = new Date(today.getFullYear() - 1, 0, 1);
        const endLastYear = new Date(today.getFullYear() - 1, 11, 31);

        // Fetch data for daily, weekly, yearly comparisons, and URLs
        Promise.all([
                fetchStats(formatDate(today), formatDate(today)), // Today's data
                fetchStats(formatDate(yesterday), formatDate(yesterday)), // Yesterday's data
                fetchStats(formatDate(startThisWeek), formatDate(endThisWeek)), // This week
                fetchStats(formatDate(startLastWeek), formatDate(endLastWeek)), // Last week
                fetchStats(formatDate(startThisYear), formatDate(endThisYear)), // This year
                fetchStats(formatDate(startLastYear), formatDate(endLastYear)), // Last year
                fetchUrls()
            ])
            .then(([todayStats, yesterdayStats, thisWeekStats, lastWeekStats, thisYearStats, lastYearStats, urls]) => {
                // Calculate daily totals
                const totalToday = sumEncodedData(todayStats.pages || {});
                const totalYesterday = sumEncodedData(yesterdayStats.pages || {});

                // Calculate weekly totals
                const totalThisWeek = sumEncodedData(thisWeekStats.pages || {});
                const totalLastWeek = sumEncodedData(lastWeekStats.pages || {});

                // Calculate yearly totals
                const totalThisYear = sumEncodedData(thisYearStats.pages || {});
                const totalLastYear = sumEncodedData(lastYearStats.pages || {});

                if (Object.keys(thisWeekStats.pages || {}).length === 0) {
                    document.getElementById('analytics-anonymous-content').innerHTML = '<p>No analytics data available yet. Start browsing your site to see statistics!</p>';
                    document.getElementById('analytics-top-pages').innerHTML = '<p>No page data available yet.</p>';
                    document.getElementById('analytics-page-details').innerHTML = '<p>No page data available yet.</p>';
                    return;
                }

                const swappedUrls = Object.fromEntries(Object.entries(urls.lookup).map(([key, value]) => [value, key]));

                // Process pages data for this week.
                let pages = [];
                for (const shortKey in thisWeekStats.pages) {
                    const encoded = thisWeekStats.pages[shortKey];
                    const count = sumVisits(encoded);
                    if (count > 0) { // Only include pages with visits
                        pages.push({
                            shortKey,
                            count
                        });
                    }
                }

                if (pages.length === 0) {
                    document.getElementById('analytics-anonymous-content').innerHTML = '<p>No page visits recorded this week.</p>';
                    document.getElementById('analytics-top-pages').innerHTML = '<p>No page visits recorded this week.</p>';
                    document.getElementById('analytics-page-details').innerHTML = '<p>No page visits recorded.</p>';
                    return;
                }

                // Sort pages descending by visit count.
                pages.sort((a, b) => b.count - a.count);
                const topPages = pages.slice(0, 5);

                // Build the overview content HTML (without top pages section)
                const overviewHtml = `
            <div class="comparison-section">
                <h4>Daily Comparison</h4>
                <div class="comparison-stats">
                    <div class="stat-item">
                        <div class="stat-label">Today</div>
                        <div class="stat-value">${totalToday}</div>
                    </div>
                    <div class="comparison-trend">
                        ${renderTrend(totalToday, totalYesterday)}
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">Yesterday</div>
                        <div class="stat-value">${totalYesterday}</div>
                    </div>
                </div>
            </div>

            <div class="comparison-section">
                <h4>Weekly Comparison</h4>
                <div class="comparison-stats">
                    <div class="stat-item">
                        <div class="stat-label">This Week</div>
                        <div class="stat-value">${totalThisWeek}</div>
                    </div>
                    <div class="comparison-trend">
                        ${renderTrend(totalThisWeek, totalLastWeek)}
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">Last Week</div>
                        <div class="stat-value">${totalLastWeek}</div>
                    </div>
                </div>
            </div>

            <details class="comparison-section">
                <summary>Yearly Comparison</summary>
                <div class="comparison-stats">
                    <div class="stat-item">
                        <div class="stat-label">${today.getFullYear()}</div>
                        <div class="stat-value">${totalThisYear}</div>
                    </div>
                    <div class="comparison-trend">
                        ${renderTrend(totalThisYear, totalLastYear)}
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">${today.getFullYear() - 1}</div>
                        <div class="stat-value">${totalLastYear}</div>
                    </div>
                </div>
            </details>
        `;

                // Build the top pages content HTML
                const pagesHtml = `
            <div class="comparison-section">
                <h4>Top 5 Pages This Week</h4>
                ${topPages.length ? '<ol style="margin: 0; padding-left: 20px; color: #555;">' + topPages.map(p => `<li style="margin: 5px 0; color: #333;">${swappedUrls[p.shortKey]} - <strong>${p.count}</strong></li>`).join('') + '</ol>' : '<p style="margin: 0; color: #666;">No page visits recorded this week.</p>'}
            </div>
        `;

                // Update overview tab
                document.getElementById('analytics-anonymous-content').innerHTML = overviewHtml;

                // Update top pages tab
                document.getElementById('analytics-top-pages').innerHTML = pagesHtml;

                // Update page details tab
                const detailsHtml = renderPageDetails(thisWeekStats, urls);
                document.getElementById('analytics-page-details').innerHTML = detailsHtml;
            })
            .catch(err => {
                document.getElementById('analytics-anonymous-content').innerHTML = '<p>Error loading data. Please check if the REST API is working.</p>';
                document.getElementById('analytics-top-pages').innerHTML = '<p>Error loading top pages data.</p>';
                document.getElementById('analytics-page-details').innerHTML = '<p>Error loading page details.</p>';
                console.error('Error fetching analytics data:', err);
            });
    })();
</script>