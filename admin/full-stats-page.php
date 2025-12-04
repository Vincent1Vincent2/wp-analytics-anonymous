<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

add_action('admin_menu', function () {
    add_submenu_page(
        "index.php", //  Dashbord is parent
        'Analytics Anonymous', // Page title
        'Analytics Anonymous', // Menu title (not used)
        'manage_options', // Capability
        'analytics-anonymous', // Slug
        'full_stats_callback' // Function to render the page
    );
});

// Callback function for the custom admin stats page
function full_stats_callback()
{
    // Build the URL for your chart modules
    $chart_base_url = plugin_dir_url(__FILE__) . 'll-chart/';
?>
    <div class="wrap">
        <h1>Analytics Anonymous - Full Statistics</h1>

        <!-- Tab Navigation -->
        <h2 class="nav-tab-wrapper">
            <a href="#daily" class="nav-tab nav-tab-active" data-tab="daily">Daily Stats</a>
            <a href="#weekly" class="nav-tab" data-tab="weekly">Weekly Stats</a>
            <a href="#monthly" class="nav-tab" data-tab="monthly">Monthly Stats</a>
        </h2>



        <!-- Daily Tab Content -->
        <div id="daily-tab" class="tab-content active">
            <div class="analytics-section">
                <h3>Current Week Overview</h3>

                <!-- Navigation Controls -->
                <div class="period-navigation">
                    <div class="nav">
                        <button id="daily-prev" class="nav-button">Previous Week</button>
                        <span id="daily-period-display" class="period-display">Loading...</span>
                        <button id="daily-next" class="nav-button">Next Week</button>
                    </div>
                    <button id="daily-today" class="today-button">Today</button>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>Today's Visits</h4>
                        <div class="stat-number" id="today-visits">
                            <div class="loading-spinner"></div>
                        </div>
                        <div class="stat-trend" id="today-trend"></div>
                    </div>
                    <div class="stat-card">
                        <h4>Yesterday's Visits</h4>
                        <div class="stat-number" id="yesterday-visits">
                            <div class="loading-spinner"></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <h4>Daily Average</h4>
                        <div class="stat-number" id="daily-average">
                            <div class="loading-spinner"></div>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <h4>Current Week Daily Visits</h4>
                    <div id="daily-chart" style="width: 100%; height: 400px; border: 1px solid #ddd;">
                        <div class="chart-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading chart...</p>
                        </div>
                    </div>
                </div>

                <div class="pages-breakdown">
                    <h4>Top Pages (Current Week)</h4>
                    <div id="daily-pages">
                        <div class="pages-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading page data...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Tab Content -->
        <div id="weekly-tab" class="tab-content">
            <div class="analytics-section">
                <h3>Weekly Overview - Last 12 Weeks</h3>

                <!-- Navigation Controls -->
                <div class="period-navigation">
                    <div class="nav">
                        <button id="weekly-prev" class="nav-button">Previous Week</button>
                        <span id="weekly-period-display" class="period-display">Loading...</span>
                        <button id="weekly-next" class="nav-button">Next Week</button>
                    </div>
                    <button id="weekly-today" class="today-button">Today</button>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>This Week's Visits</h4>
                        <div class="stat-number" id="week-visits">
                            <div class="loading-spinner"></div>
                        </div>
                        <div class="stat-trend" id="week-trend"></div>
                    </div>
                    <div class="stat-card">
                        <h4>Last Week's Visits</h4>
                        <div class="stat-number" id="lastweek-visits">
                            <div class="loading-spinner"></div>
                        </div>
                        <div class="stat-trend" id="lastweek-trend"></div>
                    </div>
                    <div class="stat-card">
                        <h4>Weekly Average</h4>
                        <div class="stat-number" id="weekly-average">
                            <div class="loading-spinner"></div>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <h4>Weekly Visits Trend</h4>
                    <div id="weekly-chart" style="width: 100%; height: 400px; border: 1px solid #ddd;">
                        <div class="chart-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading chart...</p>
                        </div>
                    </div>
                </div>

                <div class="pages-breakdown">
                    <h4>Top Pages (Last 12 Weeks)</h4>
                    <div id="weekly-pages">
                        <div class="pages-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading page data...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Tab Content -->
        <div id="monthly-tab" class="tab-content">
            <div class="analytics-section">
                <h3>Current Year Monthly Overview</h3>

                <!-- Navigation Controls -->
                <div class="period-navigation">
                    <div class="nav">
                        <button id="monthly-prev" class="nav-button">Previous Year</button>
                        <span id="monthly-period-display" class="period-display">Loading...</span>
                        <button id="monthly-next" class="nav-button">Next Year</button>
                    </div>
                    <button id="monthly-today" class="today-button">Today</button>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>This Month's Visits</h4>
                        <div class="stat-number" id="month-visits">
                            <div class="loading-spinner"></div>
                        </div>
                        <div class="stat-trend" id="month-trend"></div>
                    </div>
                    <div class="stat-card">
                        <h4>Last Month's Visits</h4>
                        <div class="stat-number" id="lastmonth-visits">
                            <div class="loading-spinner"></div>
                        </div>
                        <div class="stat-trend" id="lastmonth-trend"></div>
                    </div>
                    <div class="stat-card">
                        <h4>Monthly Average</h4>
                        <div class="stat-number" id="monthly-average">
                            <div class="loading-spinner"></div>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <h4>Current Year Monthly Visits</h4>
                    <div id="monthly-chart" style="width: 100%; height: 400px; border: 1px solid #ddd;">
                        <div class="chart-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading chart...</p>
                        </div>
                    </div>
                </div>

                <div class="pages-breakdown">
                    <h4>Top Pages (Current Year)</h4>
                    <div id="monthly-pages">
                        <div class="pages-loading">
                            <div class="loading-spinner"></div>
                            <p>Loading page data...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Loading Spinner Styles */
        .loading-spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #0073aa;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        .loading-spinner.small {
            width: 20px;
            height: 20px;
            border-width: 2px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .chart-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #666;
        }

        .chart-loading p {
            margin-top: 15px;
            font-size: 14px;
        }

        .pages-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 20px;
            color: #666;
        }

        .pages-loading p {
            margin-top: 15px;
            font-size: 14px;
        }

        .tab-content {
            display: none;
            padding: 20px 0;
        }

        .tab-content.active {
            display: block;
        }

        .analytics-section {
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            text-align: center;
        }

        .stat-card h4 {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
            font-weight: normal;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #0073aa;
            margin-bottom: 5px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-trend {
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .trend-up {
            color: #4caf50;
            font-weight: bold;
        }

        .trend-up::before {
            content: "▲ ";
            font-size: 12px;
        }

        .trend-down {
            color: #f44336;
            font-weight: bold;
        }

        .trend-down::before {
            content: "▼ ";
            font-size: 12px;
        }

        .trend-neutral {
            color: #666;
        }

        .chart-container {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .chart-container h4 {
            margin: 0 0 15px 0;
            color: #333;
        }

        .pages-breakdown {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
        }

        .pages-breakdown h4 {
            margin: 0 0 15px 0;
            color: #333;
        }

        .page-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .page-item:last-child {
            border-bottom: none;
        }

        .page-url {
            flex: 1;
            font-weight: 500;
        }

        .page-visits {
            font-weight: bold;
            color: #0073aa;
            margin-right: 10px;
        }

        .page-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            min-width: 60px;
        }

        .error-message {
            color: #d63638;
            background: #fcf0f1;
            border: 1px solid #d63638;
            border-radius: 4px;
            padding: 10px;
            margin: 10px 0;
        }

        /* Navigation Controls */
        .period-navigation {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            flex-direction: column;


        }

        .nav {
            display: flex;
            width: 100%;
            align-items: center;
            justify-content: center;
        }

        summary:hover {
            cursor: pointer;
        }

        .nav-button {
            background: #0073aa;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
        }

        .nav-button:hover:not(:disabled) {
            background: #005a87;
        }

        .nav-button:disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .today-button {
            background: #4caf50;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
        }

        .today-button:hover {
            background: #45a049;
        }

        .period-display {
            font-weight: bold;
            color: #333;
            min-width: 200px;
            text-align: center;
            font-size: 16px;
        }

        /* Page breakdown with query params styling */
        .page-detail-section {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
        }

        .page-detail-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
            font-size: 16px;
        }

        .query-param-breakdown {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }

        .query-param-entry {
            margin: 5px 0;
            padding: 3px 0;
            color: #555;
        }
    </style>

    <script type="module">
        // Import chart modules
        import BarChart from "<?php echo esc_url($chart_base_url . 'bar-chart.js'); ?>";

        class AnalyticsDashboard {
            constructor() {
                this.currentTab = 'daily';
                this.charts = {};
                this.data = {
                    daily: null,
                    weekly: null,
                    monthly: null
                };
                this.urls = null;
                this.isLoading = false;
                this.loadingTabs = new Set();
                this.lastClickTime = 0;
                this.debounceDelay = 300; // 300ms debounce

                // Navigation state
                this.selectedPeriods = {
                    daily: new Date(), // Current date for calculating current week
                    weekly: new Date(), // Current date for calculating week range
                    monthly: new Date() // Current date for calculating current month
                };

                this.initTabs();
                this.initNavigation();
                this.loadData();
            }

            initTabs() {
                document.querySelectorAll('.nav-tab').forEach(tab => {
                    tab.addEventListener('click', async (e) => {
                        e.preventDefault();

                        // Debounce rapid clicks
                        const now = Date.now();
                        if (now - this.lastClickTime < this.debounceDelay) {
                            return;
                        }
                        this.lastClickTime = now;

                        // Prevent tab switching if already loading
                        if (this.isLoading) {
                            return;
                        }

                        const tabName = e.target.dataset.tab;

                        // Don't switch if already on this tab
                        if (this.currentTab === tabName) {
                            return;
                        }

                        try {
                            await this.switchTab(tabName);
                        } catch (error) {
                            console.error('Error switching tabs:', error);
                            this.isLoading = false;
                        }
                    });
                });
            }

            initNavigation() {
                // Daily navigation
                document.getElementById('daily-prev').addEventListener('click', () => {
                    if (this.loadingTabs.has('daily')) return;
                    this.navigatePeriod('daily', -1);
                });
                document.getElementById('daily-next').addEventListener('click', () => {
                    if (this.loadingTabs.has('daily')) return;
                    this.navigatePeriod('daily', 1);
                });
                document.getElementById('daily-today').addEventListener('click', () => {
                    if (this.loadingTabs.has('daily')) return;
                    this.resetToToday('daily');
                });

                // Weekly navigation
                document.getElementById('weekly-prev').addEventListener('click', () => {
                    if (this.loadingTabs.has('weekly')) return;
                    this.navigatePeriod('weekly', -1);
                });
                document.getElementById('weekly-next').addEventListener('click', () => {
                    if (this.loadingTabs.has('weekly')) return;
                    this.navigatePeriod('weekly', 1);
                });
                document.getElementById('weekly-today').addEventListener('click', () => {
                    if (this.loadingTabs.has('weekly')) return;
                    this.resetToToday('weekly');
                });

                // Monthly navigation
                document.getElementById('monthly-prev').addEventListener('click', () => {
                    if (this.loadingTabs.has('monthly')) return;
                    this.navigatePeriod('monthly', -1);
                });
                document.getElementById('monthly-next').addEventListener('click', () => {
                    if (this.loadingTabs.has('monthly')) return;
                    this.navigatePeriod('monthly', 1);
                });
                document.getElementById('monthly-today').addEventListener('click', () => {
                    if (this.loadingTabs.has('monthly')) return;
                    this.resetToToday('monthly');
                });
            }

            async navigatePeriod(tabName, direction) {
                // Prevent navigation if tab is loading
                if (this.loadingTabs.has(tabName)) {
                    return;
                }

                this.loadingTabs.add(tabName);

                try {
                    const selectedDate = this.selectedPeriods[tabName];

                    if (tabName === 'daily') {
                        // Navigate by weeks
                        selectedDate.setDate(selectedDate.getDate() + (direction * 7));
                    } else if (tabName === 'weekly') {
                        // Navigate by weeks  
                        selectedDate.setDate(selectedDate.getDate() + (direction * 7));
                    } else if (tabName === 'monthly') {
                        // Navigate by years (not months)
                        selectedDate.setFullYear(selectedDate.getFullYear() + direction);
                    }

                    // Update period display immediately
                    this.updatePeriodDisplay(tabName);
                    this.updateNavigationButtons(tabName);

                    // Clear cached data for this tab
                    this.data[tabName] = null;

                    // Reload data if this is the current tab
                    if (this.currentTab === tabName) {
                        this.showTabLoading(tabName);
                        await this.loadTabData(tabName);
                        this.renderTabData(tabName);
                        this.hideTabLoading(tabName);
                    }
                } catch (error) {
                    console.error(`Error loading data for ${tabName}:`, error);
                    this.showTabError(tabName, error.message);
                } finally {
                    this.loadingTabs.delete(tabName);
                }
            }

            resetToToday(tabName) {
                // Prevent reset if tab is loading
                if (this.loadingTabs.has(tabName)) {
                    return;
                }

                this.loadingTabs.add(tabName);

                try {
                    this.selectedPeriods[tabName] = new Date();

                    // Update displays immediately
                    this.updatePeriodDisplay(tabName);
                    this.updateNavigationButtons(tabName);

                    // Clear cached data
                    this.data[tabName] = null;

                    if (this.currentTab === tabName) {
                        this.showTabLoading(tabName);
                        this.loadTabData(tabName).then(() => {
                            this.renderTabData(tabName);
                            this.hideTabLoading(tabName);
                        }).catch(error => {
                            console.error(`Error loading data for ${tabName}:`, error);
                            this.showTabError(tabName, error.message);
                            this.hideTabLoading(tabName);
                        }).finally(() => {
                            this.loadingTabs.delete(tabName);
                        });
                    } else {
                        this.loadingTabs.delete(tabName);
                    }
                } catch (error) {
                    console.error(`Error resetting ${tabName} to today:`, error);
                    this.loadingTabs.delete(tabName);
                }
            }

            updatePeriodDisplay(tabName) {
                const selectedDate = this.selectedPeriods[tabName];
                const displayElement = document.getElementById(`${tabName}-period-display`);

                if (tabName === 'daily') {
                    // Show week range
                    const dayOfWeek = selectedDate.getDay() === 0 ? 7 : selectedDate.getDay();
                    const weekStart = new Date(selectedDate);
                    weekStart.setDate(selectedDate.getDate() - (dayOfWeek - 1));
                    const weekEnd = new Date(weekStart);
                    weekEnd.setDate(weekStart.getDate() + 6);

                    displayElement.textContent = `Week of ${weekStart.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric',
                            year: 'numeric'
                        })}`;
                } else if (tabName === 'weekly') {
                    // Show 12-week range centered on selected date
                    const centerDate = new Date(selectedDate);
                    const startRange = new Date(centerDate);
                    startRange.setDate(centerDate.getDate() - (6 * 7)); // 6 weeks before
                    const endRange = new Date(centerDate);
                    endRange.setDate(centerDate.getDate() + (5 * 7)); // 5 weeks after

                    displayElement.textContent = `12 Weeks: ${startRange.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric'
                        })} - ${endRange.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric',
                            year: 'numeric'
                        })}`;
                } else if (tabName === 'monthly') {
                    // Show selected year
                    displayElement.textContent = `Year ${selectedDate.getFullYear()}`;
                }
            }

            updateNavigationButtons(tabName) {
                const nextButton = document.getElementById(`${tabName}-next`);
                const selectedDate = this.selectedPeriods[tabName];
                const today = new Date();

                // Disable next button if we're at current period or future
                if (tabName === 'daily') {
                    // Check if selected week contains today
                    const dayOfWeek = selectedDate.getDay() === 0 ? 7 : selectedDate.getDay();
                    const weekStart = new Date(selectedDate);
                    weekStart.setDate(selectedDate.getDate() - (dayOfWeek - 1));
                    const weekEnd = new Date(weekStart);
                    weekEnd.setDate(weekStart.getDate() + 6);

                    nextButton.disabled = today >= weekStart && today <= weekEnd;
                } else if (tabName === 'weekly') {
                    // Disable if selected date is in current week or future
                    const todayWeekStart = new Date(today);
                    const todayDayOfWeek = today.getDay() === 0 ? 7 : today.getDay();
                    todayWeekStart.setDate(today.getDate() - (todayDayOfWeek - 1));

                    const selectedWeekStart = new Date(selectedDate);
                    const selectedDayOfWeek = selectedDate.getDay() === 0 ? 7 : selectedDate.getDay();
                    selectedWeekStart.setDate(selectedDate.getDate() - (selectedDayOfWeek - 1));

                    nextButton.disabled = selectedWeekStart >= todayWeekStart;
                } else if (tabName === 'monthly') {
                    // Disable if selected year is current or future
                    nextButton.disabled = selectedDate.getFullYear() >= today.getFullYear();
                }
            }

            async switchTab(tabName) {
                try {

                    // Set global loading state
                    this.isLoading = true;
                    this.loadingTabs.add(tabName);

                    // Update tab navigation
                    document.querySelectorAll('.nav-tab').forEach(tab => {
                        tab.classList.remove('nav-tab-active');
                    });
                    document.querySelector(`[data-tab="${tabName}"]`).classList.add('nav-tab-active');

                    // Update tab content
                    document.querySelectorAll('.tab-content').forEach(content => {
                        content.classList.remove('active');
                    });
                    document.getElementById(`${tabName}-tab`).classList.add('active');

                    this.currentTab = tabName;

                    // Load data for this tab if not already loaded
                    if (this.data[tabName]) {
                        this.renderTabData(tabName);
                    } else {
                        this.showTabLoading(tabName);

                        await this.loadTabData(tabName);

                        this.hideTabLoading(tabName);
                        this.renderTabData(tabName);
                    }
                } catch (error) {
                    console.error(`Error in switchTab for ${tabName}:`, error);
                    this.showTabError(tabName, error.message);
                } finally {
                    this.isLoading = false;
                    this.loadingTabs.delete(tabName);
                }
            }

            async loadData() {
                if (this.isLoading) {
                    return;
                }

                this.isLoading = true;
                this.loadingTabs.add('daily');

                try {
                    // Load URLs first
                    this.urls = await this.fetchUrls();

                    // Load data for current tab (daily by default) first
                    await this.loadTabData('daily');

                    // Now initialize period displays after data is loaded
                    this.updatePeriodDisplay('daily');
                    this.updatePeriodDisplay('weekly');
                    this.updatePeriodDisplay('monthly');

                    // Initialize navigation buttons
                    this.updateNavigationButtons('daily');
                    this.updateNavigationButtons('weekly');
                    this.updateNavigationButtons('monthly');

                    // Render current tab
                    this.renderTabData(this.currentTab);

                } catch (error) {
                    console.error('Error loading analytics data:', error);
                    // Show error in the current tab's pages section
                    const pagesContainer = document.getElementById(`${this.currentTab}-pages`);
                    if (pagesContainer) {
                        pagesContainer.innerHTML = `<div class="error-message">Error loading data: ${error.message}</div>`;
                    }
                } finally {
                    this.isLoading = false;
                    this.loadingTabs.delete('daily');
                }
            }

            async loadTabData(tabName) {
                try {

                    const selectedDate = this.selectedPeriods[tabName];
                    let startDate, endDate;
                    let periods = [];

                    if (tabName === 'daily') {
                        // Show current week (Monday to Sunday) based on selected date
                        const dayOfWeek = selectedDate.getDay() === 0 ? 7 : selectedDate.getDay();
                        startDate = new Date(selectedDate);
                        startDate.setDate(selectedDate.getDate() - (dayOfWeek - 1)); // Start of week (Monday)
                        endDate = new Date(startDate);
                        endDate.setDate(startDate.getDate() + 6); // End of week (Sunday)

                        // Create daily periods for selected week
                        for (let d = new Date(startDate); d <= endDate; d.setDate(d.getDate() + 1)) {
                            periods.push({
                                date: this.formatDate(d),
                                label: d.toLocaleDateString('en-US', {
                                    weekday: 'short'
                                }),
                                visits: 0
                            });
                        }
                    } else if (tabName === 'weekly') {
                        // Show 12 weeks centered around selected date
                        const centerDate = new Date(selectedDate);
                        startDate = new Date(centerDate);
                        startDate.setDate(centerDate.getDate() - (6 * 7)); // 6 weeks before
                        endDate = new Date(centerDate);
                        endDate.setDate(centerDate.getDate() + (5 * 7)); // 5 weeks after

                        // Create weekly periods
                        const current = new Date(startDate);
                        while (current <= endDate) {
                            const weekStart = new Date(current);
                            const dayOfWeek = weekStart.getDay();
                            const diff = weekStart.getDate() - dayOfWeek + (dayOfWeek === 0 ? -6 : 1);
                            weekStart.setDate(diff);

                            periods.push({
                                date: this.formatDate(weekStart),
                                label: weekStart.toLocaleDateString('en-US', {
                                    month: 'short',
                                    day: 'numeric'
                                }),
                                visits: 0
                            });

                            current.setDate(current.getDate() + 7);
                        }
                    } else if (tabName === 'monthly') {
                        // Show selected year from January to current month or December
                        const selectedYear = selectedDate.getFullYear();
                        const today = new Date();
                        const currentMonth = selectedYear === today.getFullYear() ? today.getMonth() : 11; // December if not current year

                        startDate = new Date(selectedYear, 0, 1); // January 1st of selected year
                        endDate = new Date(selectedYear, currentMonth, new Date(selectedYear, currentMonth + 1, 0).getDate()); // Last day of last month to show

                        // Create monthly periods for selected year
                        for (let month = 0; month <= currentMonth; month++) {
                            const monthDate = new Date(selectedYear, month, 1);
                            periods.push({
                                date: selectedYear + '-' + String(month + 1).padStart(2, '0'),
                                label: monthDate.toLocaleDateString('en-US', {
                                    month: 'short'
                                }),
                                visits: 0
                            });
                        }
                    }

                    // Ensure we have endDate set
                    if (!endDate) {
                        endDate = new Date();
                    }

                    // Fetch the aggregated data for the calculated period
                    const aggregatedData = await this.fetchStats(this.formatDate(startDate), this.formatDate(endDate));

                    // Now fetch individual day/week/month data to build the chart
                    const chartData = await this.buildChartData(periods, tabName, startDate, endDate);

                    this.data[tabName] = {
                        periodData: chartData,
                        visitData: aggregatedData.pages || {},
                        queryParams: aggregatedData.query_params || {},
                        period: tabName
                    };


                } catch (error) {
                    console.error(`Error loading ${tabName} data:`, error);
                    throw error;
                }
            }

            async buildChartData(periods, period, startDate, endDate) {
                try {

                    if (period === 'daily') {
                        // For daily, fetch each day individually
                        for (let i = 0; i < periods.length; i++) {
                            const date = periods[i].date;
                            try {
                                const dayData = await this.fetchStats(date, date);
                                periods[i].visits = this.calculateTotalVisits(dayData.pages || {});
                            } catch (error) {
                                periods[i].visits = 0;
                            }
                        }
                    } else if (period === 'weekly') {
                        // For weekly tab, aggregate daily data into weeks
                        for (let i = 0; i < periods.length; i++) {
                            const weekStart = new Date(periods[i].date);
                            const weekEnd = new Date(weekStart);
                            weekEnd.setDate(weekEnd.getDate() + 6);

                            let weekTotal = 0;
                            const current = new Date(weekStart);
                            while (current <= weekEnd && current <= new Date()) {
                                try {
                                    const dayData = await this.fetchStats(this.formatDate(current), this.formatDate(current));
                                    weekTotal += this.calculateTotalVisits(dayData.pages || {});
                                } catch (error) {
                                    // No data for this day
                                }
                                current.setDate(current.getDate() + 1);
                            }
                            periods[i].visits = weekTotal;
                        }
                    } else if (period === 'monthly') {
                        // For monthly, aggregate daily data into months
                        for (let i = 0; i < periods.length; i++) {
                            const [year, month] = periods[i].date.split('-');
                            const monthStart = new Date(year, month - 1, 1);
                            const monthEnd = new Date(year, month, 0);

                            try {
                                const monthData = await this.fetchStats(this.formatDate(monthStart), this.formatDate(monthEnd));
                                periods[i].visits = this.calculateTotalVisits(monthData.pages || {});
                            } catch (error) {
                                periods[i].visits = 0;
                            }
                        }
                    }

                    return periods;
                } catch (error) {
                    console.error('Error building chart data:', error);
                    return periods; // Return periods with 0 visits
                }
            }

            showTabLoading(tabName) {
                // Show spinners in stat cards
                let currentVisitsId, previousVisitsId, averageId, trendId, previousTrendId;

                if (tabName === 'daily') {
                    currentVisitsId = 'today-visits';
                    previousVisitsId = 'yesterday-visits';
                    averageId = 'daily-average';
                    trendId = 'today-trend';
                    previousTrendId = null;
                } else if (tabName === 'weekly') {
                    currentVisitsId = 'week-visits';
                    previousVisitsId = 'lastweek-visits';
                    averageId = 'weekly-average';
                    trendId = 'week-trend';
                    previousTrendId = 'lastweek-trend';
                } else if (tabName === 'monthly') {
                    currentVisitsId = 'month-visits';
                    previousVisitsId = 'lastmonth-visits';
                    averageId = 'monthly-average';
                    trendId = 'month-trend';
                    previousTrendId = 'lastmonth-trend';
                }

                // Show spinners in stat cards
                const currentEl = document.getElementById(currentVisitsId);
                const previousEl = document.getElementById(previousVisitsId);
                const averageEl = document.getElementById(averageId);
                const trendEl = document.getElementById(trendId);
                const previousTrendEl = previousTrendId ? document.getElementById(previousTrendId) : null;

                if (currentEl) currentEl.innerHTML = '<div class="loading-spinner small"></div>';
                if (previousEl) previousEl.innerHTML = '<div class="loading-spinner small"></div>';
                if (averageEl) averageEl.innerHTML = '<div class="loading-spinner small"></div>';
                if (trendEl) trendEl.innerHTML = '<div class="loading-spinner small"></div>';
                if (previousTrendEl) previousTrendEl.innerHTML = '<div class="loading-spinner small"></div>';

                // Show spinner in chart
                const chartEl = document.getElementById(`${tabName}-chart`);
                if (chartEl) {
                    chartEl.innerHTML = `
                            <div class="chart-loading">
                                <div class="loading-spinner"></div>
                                <p>Loading chart...</p>
                            </div>
                        `;
                }

                // Show spinner in pages
                const pagesContainer = document.getElementById(`${tabName}-pages`);
                if (pagesContainer) {
                    pagesContainer.innerHTML = `
                            <div class="pages-loading">
                                <div class="loading-spinner"></div>
                                <p>Loading page data...</p>
                            </div>
                        `;
                }
            }

            hideTabLoading(tabName) {
                // Loading indicators will be replaced by actual data in render methods
            }

            showTabError(tabName, errorMessage) {
                const container = document.getElementById(`${tabName}-pages`);
                if (container) {
                    container.innerHTML = `<div class="error-message">Error loading data: ${errorMessage}</div>`;
                }

                // Fix ID matching for different tabs
                let currentVisitsId, previousVisitsId, averageId;

                if (tabName === 'daily') {
                    currentVisitsId = 'today-visits';
                    previousVisitsId = 'yesterday-visits';
                    averageId = 'daily-average';
                } else if (tabName === 'weekly') {
                    currentVisitsId = 'week-visits';
                    previousVisitsId = 'lastweek-visits';
                    averageId = 'weekly-average';
                } else if (tabName === 'monthly') {
                    currentVisitsId = 'month-visits';
                    previousVisitsId = 'lastmonth-visits';
                    averageId = 'monthly-average';
                }

                const currentEl = document.getElementById(currentVisitsId);
                const previousEl = document.getElementById(previousVisitsId);
                const averageEl = document.getElementById(averageId);

                if (currentEl) currentEl.textContent = 'Error';
                if (previousEl) previousEl.textContent = 'Error';
                if (averageEl) averageEl.textContent = 'Error';

                // Clear trend elements
                const trendIds = ['today-trend', 'week-trend', 'month-trend', 'lastweek-trend', 'lastmonth-trend'];
                trendIds.forEach(id => {
                    const trendEl = document.getElementById(id);
                    if (trendEl) trendEl.innerHTML = '<span class="trend-neutral">Error</span>';
                });
            }

            renderTabData(tabName) {
                try {
                    const data = this.data[tabName];

                    if (!data) {
                        console.error(`No data available for ${tabName} tab`);
                        this.showTabError(tabName, 'No data available');
                        return;
                    }

                    this.renderStats(tabName, data);
                    this.renderChart(tabName, data);
                    this.renderPageBreakdown(tabName, data);

                } catch (error) {
                    console.error(`Error rendering ${tabName} tab:`, error);
                    this.showTabError(tabName, error.message);
                }
            }

            renderStats(tabName, data) {
                const periods = data.periodData || [];

                // Fix ID matching for different tabs
                let currentVisitsId, previousVisitsId, averageId, trendId, previousTrendId;

                if (tabName === 'daily') {
                    currentVisitsId = 'today-visits';
                    previousVisitsId = 'yesterday-visits';
                    averageId = 'daily-average';
                    trendId = 'today-trend';
                    previousTrendId = null; // No trend for yesterday in daily view
                } else if (tabName === 'weekly') {
                    currentVisitsId = 'week-visits';
                    previousVisitsId = 'lastweek-visits';
                    averageId = 'weekly-average';
                    trendId = 'week-trend';
                    previousTrendId = 'lastweek-trend'; // Add trend for last week
                } else if (tabName === 'monthly') {
                    currentVisitsId = 'month-visits';
                    previousVisitsId = 'lastmonth-visits';
                    averageId = 'monthly-average';
                    trendId = 'month-trend';
                    previousTrendId = 'lastmonth-trend'; // Add trend for last month
                }

                if (periods.length === 0) {
                    const currentEl = document.getElementById(currentVisitsId);
                    const previousEl = document.getElementById(previousVisitsId);
                    const averageEl = document.getElementById(averageId);
                    const trendEl = document.getElementById(trendId);

                    if (currentEl) currentEl.textContent = '0';
                    if (previousEl) previousEl.textContent = '0';
                    if (averageEl) averageEl.textContent = '0';
                    if (trendEl) trendEl.innerHTML = '<span class="trend-neutral">No data available</span>';
                    return;
                }

                // Determine if we're viewing current or historical period
                const today = new Date();
                const selectedDate = this.selectedPeriods[tabName];
                let currentPeriod, previousPeriod;

                if (tabName === 'daily') {
                    // Check if selected week contains today
                    const todayString = this.formatDate(today);
                    const todayPeriod = periods.find(p => p.date === todayString);

                    if (todayPeriod) {
                        // Current week - show actual today and yesterday
                        currentPeriod = todayPeriod;
                        const todayIndex = periods.findIndex(p => p.date === todayString);
                        previousPeriod = todayIndex > 0 ? periods[todayIndex - 1] : null;
                    } else {
                        // Historical week - show same day of week as today from that week
                        const todayDayOfWeek = today.getDay(); // 0 = Sunday, 1 = Monday, etc.

                        // Find the period that matches today's day of the week
                        let targetPeriod = null;
                        let targetIndex = -1;

                        for (let i = 0; i < periods.length; i++) {
                            const periodDate = new Date(periods[i].date);
                            if (periodDate.getDay() === todayDayOfWeek) {
                                targetPeriod = periods[i];
                                targetIndex = i;
                                break;
                            }
                        }

                        if (targetPeriod) {
                            // Found matching day of week
                            currentPeriod = targetPeriod;
                            previousPeriod = targetIndex > 0 ? periods[targetIndex - 1] : null;
                        } else {
                            // Fallback to last day of that week if no matching day found
                            currentPeriod = periods[periods.length - 1];
                            previousPeriod = periods.length > 1 ? periods[periods.length - 2] : null;
                        }
                    }
                } else if (tabName === 'weekly') {
                    // Check if selected date range includes current week
                    const todayWeekStart = new Date(today);
                    const todayDayOfWeek = today.getDay() === 0 ? 7 : today.getDay();
                    todayWeekStart.setDate(today.getDate() - (todayDayOfWeek - 1));
                    const todayWeekString = this.formatDate(todayWeekStart);

                    const currentWeekPeriod = periods.find(p => p.date === todayWeekString);

                    // Check if we're viewing a range that includes today
                    const selectedDate = this.selectedPeriods[tabName];
                    const centerDate = new Date(selectedDate);
                    const rangeStart = new Date(centerDate);
                    rangeStart.setDate(centerDate.getDate() - (6 * 7)); // 6 weeks before
                    const rangeEnd = new Date(centerDate);
                    rangeEnd.setDate(centerDate.getDate() + (5 * 7)); // 5 weeks after

                    const todayInRange = today >= rangeStart && today <= rangeEnd;

                    if (currentWeekPeriod && todayInRange) {
                        // Current range that includes today - show actual current week
                        currentPeriod = currentWeekPeriod;
                        const currentIndex = periods.findIndex(p => p.date === todayWeekString);
                        previousPeriod = currentIndex > 0 ? periods[currentIndex - 1] : null;
                    } else {
                        // Historical range or range that doesn't include today - show most recent week in range
                        currentPeriod = periods[periods.length - 1];
                        previousPeriod = periods.length > 1 ? periods[periods.length - 2] : null;
                    }
                } else if (tabName === 'monthly') {
                    // Check if selected year is current year
                    const selectedYear = selectedDate.getFullYear();
                    const currentYear = today.getFullYear();
                    const currentMonth = today.getMonth() + 1;

                    if (selectedYear === currentYear) {
                        // Current year - show actual current month
                        const currentMonthString = selectedYear + '-' + String(currentMonth).padStart(2, '0');
                        const currentMonthPeriod = periods.find(p => p.date === currentMonthString);

                        if (currentMonthPeriod) {
                            currentPeriod = currentMonthPeriod;
                            const currentIndex = periods.findIndex(p => p.date === currentMonthString);
                            previousPeriod = currentIndex > 0 ? periods[currentIndex - 1] : null;
                        } else {
                            // Current year but month not in data yet
                            currentPeriod = periods[periods.length - 1];
                            previousPeriod = periods.length > 1 ? periods[periods.length - 2] : null;
                        }
                    } else {
                        // Historical year - show most recent month of that year
                        currentPeriod = periods[periods.length - 1];
                        previousPeriod = periods.length > 1 ? periods[periods.length - 2] : null;
                    }
                }

                const totalVisits = periods.reduce((sum, period) => sum + period.visits, 0);
                const average = Math.round(totalVisits / periods.length);

                // Update stat cards - replace spinners with numbers
                const currentEl = document.getElementById(currentVisitsId);
                const previousEl = document.getElementById(previousVisitsId);
                const averageEl = document.getElementById(averageId);
                const trendEl = document.getElementById(trendId);
                const previousTrendEl = previousTrendId ? document.getElementById(previousTrendId) : null;

                if (currentEl) currentEl.textContent = currentPeriod.visits;
                if (previousEl) previousEl.textContent = previousPeriod ? previousPeriod.visits : '0';
                if (averageEl) averageEl.textContent = average;

                // Calculate and display trend for current period
                if (trendEl) {
                    if (previousPeriod) {
                        this.renderTrend(trendEl, currentPeriod.visits, previousPeriod.visits);
                    } else {
                        trendEl.innerHTML = '<span class="trend-neutral">No previous data</span>';
                    }
                }

                // Calculate and display trend for previous period (weekly and monthly only)
                if (previousTrendEl && previousPeriod) {
                    // Find the period before the previous period for comparison
                    let periodBeforePrevious = null;

                    if (tabName === 'daily') {
                        // Not used for daily
                    } else if (tabName === 'weekly') {
                        const previousIndex = periods.findIndex(p => p.date === previousPeriod.date);
                        periodBeforePrevious = previousIndex > 0 ? periods[previousIndex - 1] : null;
                    } else if (tabName === 'monthly') {
                        const previousIndex = periods.findIndex(p => p.date === previousPeriod.date);
                        periodBeforePrevious = previousIndex > 0 ? periods[previousIndex - 1] : null;
                    }

                    if (periodBeforePrevious) {
                        this.renderTrend(previousTrendEl, previousPeriod.visits, periodBeforePrevious.visits);
                    } else {
                        previousTrendEl.innerHTML = '<span class="trend-neutral">No previous data</span>';
                    }
                }
            }

            renderTrend(element, current, previous) {
                if (previous === 0) {
                    element.innerHTML = '<span class="trend-neutral">No previous data</span>';
                    return;
                }

                const change = current - previous;
                const percentChange = Math.round((change / previous) * 100);

                if (change > 0) {
                    element.innerHTML = `<span class="trend-up">+${percentChange}%</span>`;
                } else if (change < 0) {
                    element.innerHTML = `<span class="trend-down">${percentChange}%</span>`;
                } else {
                    element.innerHTML = '<span class="trend-neutral">0%</span>';
                }
            }

            renderChart(tabName, data) {
                const chartContainer = `${tabName}-chart`;

                // Destroy existing chart
                if (this.charts[tabName]) {
                    this.charts[tabName].destroyChart();
                }

                // Prepare chart data from period data
                const periods = data.periodData || [];
                const chartData = {
                    labels: periods.map(p => p.label),
                    values: periods.map(p => p.visits)
                };


                // Clear the loading spinner and create new bar chart
                const chartEl = document.getElementById(chartContainer);
                if (chartEl) {
                    chartEl.innerHTML = ''; // Clear spinner
                }

                this.charts[tabName] = new BarChart(chartData, chartContainer);
                this.charts[tabName].createChart();
            }

            renderPageBreakdown(tabName, data) {
                const container = document.getElementById(`${tabName}-pages`);

                if (!this.urls || !this.urls.lookup || !data.visitData || Object.keys(data.visitData).length === 0) {
                    container.innerHTML = '<p>No page data available for this period.</p>';
                    return;
                }

                const swappedUrls = Object.fromEntries(
                    Object.entries(this.urls.lookup).map(([key, value]) => [value, key])
                );

                // Process page data with query parameters
                const pageStats = [];
                for (const [shortKey, encodedVisits] of Object.entries(data.visitData)) {
                    const totalVisits = this.sumVisits(encodedVisits);
                    if (totalVisits > 0) {
                        const url = swappedUrls[shortKey] || 'Unknown';

                        // Get query params for this page
                        const queryParams = data.queryParams && data.queryParams[shortKey] ?
                            data.queryParams[shortKey] : {};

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

                        pageStats.push({
                            url: url,
                            visits: totalVisits,
                            shortKey: shortKey,
                            queryParams: queryParams
                        });
                    }
                }

                if (pageStats.length === 0) {
                    container.innerHTML = '<p>No page visits recorded for this period.</p>';
                    return;
                }

                // Sort by visits
                pageStats.sort((a, b) => b.visits - a.visits);

                // Render top 10 pages with query parameter details
                let html = '';
                pageStats.slice(0, 10).forEach(page => {
                    html += `<div class="page-item">
                            <div class="page-url">${page.url}</div>
                            <div class="page-visits">${page.visits}</div>
                            <div class="page-trend">
                                <span class="trend-neutral">—</span>
                            </div>
                        </div>`;

                    // Add query parameter breakdown if available
                    if (Object.keys(page.queryParams).length > 0) {
                        html += `<div class="page-detail-section">
                                <div class="page-detail-title">Query parameter breakdown:</div>
                                <div class="query-param-breakdown">`;

                        // Sort query params by count descending
                        const sortedParams = Object.entries(page.queryParams)
                            .sort((a, b) => b[1] - a[1]);

                        sortedParams.forEach(([queryString, count]) => {
                            const displayQuery = queryString === '' ? '(no parameters)' : queryString;
                            html += `<div class="query-param-entry">• ${displayQuery}: ${count} visits</div>`;
                        });

                        html += `</div></div>`;
                    }
                });

                container.innerHTML = html;
            }

            // Utility functions
            calculateTotalVisits(visitData) {
                if (!visitData || Object.keys(visitData).length === 0) {
                    return 0;
                }

                let total = 0;
                for (const encoded of Object.values(visitData)) {
                    total += this.sumVisits(encoded);
                }
                return total;
            }

            sumVisits(encoded) {
                if (typeof encoded !== 'string') return 0;

                let total = 0;
                let i = 0;
                while (i < encoded.length) {
                    // Skip letter (hour indicator)
                    i++;
                    // Read number
                    let countStr = '';
                    while (i < encoded.length && /[0-9]/.test(encoded[i])) {
                        countStr += encoded[i];
                        i++;
                    }
                    if (countStr) {
                        total += parseInt(countStr, 10);
                    }
                }
                return total;
            }

            async fetchStats(startDate, endDate) {
                const endpoint = '<?php echo esc_url(get_rest_url(null, "analytics-anonymous/v1/data")); ?>';
                const url = `${endpoint}?start=${startDate}&end=${endDate}`;

                const response = await fetch(url);
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();
                return data;
            }

            async fetchUrls() {
                const endpoint = '<?php echo esc_url(get_rest_url(null, "analytics-anonymous/v1/urls")); ?>';

                const response = await fetch(endpoint);
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                return response.json();
            }

            formatDate(date) {
                return date.toISOString().split('T')[0];
            }
        }

        // Initialize dashboard when page loads
        document.addEventListener('DOMContentLoaded', () => {
            new AnalyticsDashboard();
        });
    </script>
<?php
}
