<?php if (!class_exists('ML', false)) throw new Exception(); ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>CloudShop API Logs</title>
    <style>
        .ml-cloudshop-log {
            font-family: Arial, sans-serif;
            width: 100%;
            padding: 20px;
        }
        .ml-cloudshop-log h2 {
            color: #333;
            border-bottom: 2px solid #0066cc;
            padding-bottom: 10px;
        }
        .ml-cloudshop-log h3 {
            color: #555;
            margin-top: 20px;
        }

        /* Tabs */
        .ml-tabs {
            display: flex;
            border-bottom: 2px solid #ddd;
            margin-bottom: 20px;
        }
        .ml-tab {
            padding: 10px 20px;
            cursor: pointer;
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-bottom: none;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }
        .ml-tab:hover {
            background: #e9e9e9;
        }
        .ml-tab.active {
            background: white;
            font-weight: bold;
            border-bottom: 2px solid white;
            margin-bottom: -2px;
        }
        .ml-tab-content {
            display: none;
        }
        .ml-tab-content.active {
            display: block;
        }

        /* Statistics Dashboard */
        .ml-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .ml-stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .ml-stat-card.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .ml-stat-card.error {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
        }
        .ml-stat-card.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .ml-stat-value {
            font-size: 36px;
            font-weight: bold;
            margin: 10px 0;
            color: white;
        }
        .ml-stat-label {
            font-size: 14px;
            color: white;
            opacity: 1;
        }

        /* Running Jobs */
        .ml-running-jobs {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .ml-job-item {
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .ml-progress-bar {
            width: 100%;
            height: 20px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        .ml-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50 0%, #45a049 100%);
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        /* Product Import Progress */
        .ml-import-facts {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 24px;
            font-size: 13px;
            margin-top: 6px;
        }
        .ml-import-facts span strong {
            font-weight: bold;
        }
        .ml-import-warn {
            color: #dc3545;
            font-weight: bold;
        }

        /* Filters */
        .ml-filter-section {
            background: #f5f5f5;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .ml-filter-row {
            display: flex;
            gap: 10px;
            margin: 10px 0;
            flex-wrap: wrap;
        }
        .ml-filter-item {
            display: flex;
            flex-direction: column;
            min-width: 150px;
            flex: 1;
        }
        .ml-filter-item label {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 12px;
        }
        .ml-filter-item input,
        .ml-filter-item select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        .ml-filter-buttons {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        .ml-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-weight: bold;
        }
        .ml-btn-primary {
            background: #0066cc;
            color: white;
        }
        .ml-btn-primary:hover {
            background: #0052a3;
        }
        .ml-btn-secondary {
            background: #6c757d;
            color: white;
        }
        .ml-btn-secondary:hover {
            background: #5a6268;
        }

        /* Table */
        .ml-table-container {
            overflow-x: auto;
        }
        .ml-table {
            border-collapse: collapse;
            width: 100%;
            margin: 10px 0;
            background: white;
        }
        .ml-table th,
        .ml-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .ml-table th {
            background-color: #0066cc;
            color: white;
            font-weight: bold;
        }
        .ml-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .ml-table tr:hover {
            background-color: #f1f1f1;
        }
        .ml-status-success {
            color: #28a745;
            font-weight: bold;
        }
        .ml-status-error {
            color: #dc3545;
            font-weight: bold;
        }
        .ml-status-running {
            color: #ffc107;
            font-weight: bold;
        }
        .ml-status-completed {
            color: #28a745;
            font-weight: bold;
        }
        .ml-status-failed {
            color: #dc3545;
            font-weight: bold;
        }
        .ml-clickable {
            cursor: pointer;
            color: #0066cc;
            text-decoration: underline;
        }
        .ml-clickable:hover {
            color: #0052a3;
        }

        /* Pagination */
        .ml-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 5px;
        }
        .ml-pagination-info {
            font-weight: bold;
        }
        .ml-pagination-controls {
            display: flex;
            gap: 5px;
        }
        .ml-page-btn {
            padding: 5px 10px;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            border-radius: 3px;
        }
        .ml-page-btn:hover {
            background: #e9e9e9;
        }
        .ml-page-btn.active {
            background: #0066cc;
            color: white;
            border-color: #0066cc;
        }
        .ml-page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Loading Spinner */
        .ml-loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        .ml-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #0066cc;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Modal */
        .ml-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.7);
        }
        .ml-modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 900px;
            border-radius: 10px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .ml-modal-close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .ml-modal-close:hover {
            color: black;
        }
        .ml-code-block {
            background: #f4f4f4;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
            white-space: pre-wrap;
            font-family: 'Courier New', monospace;
            font-size: 12px;
        }
    </style>
</head>
<body>
<div class="ml-cloudshop-log">
    <h2>CloudShop API Logs & Monitoring</h2>

    <!-- Statistics Dashboard -->
    <div id="ml-stats-dashboard">
        <h3>Statistics</h3>
        <div class="ml-stats-grid" id="ml-stats-grid">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Running Jobs -->
    <div id="ml-running-jobs-section">
        <h3>Currently Running Jobs</h3>
        <div class="ml-running-jobs" id="ml-running-jobs">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Product Import Progress (Shopware Cloud chunk import, works without job status logging) -->
    <div id="ml-import-progress-section" style="display: none;">
        <h3>Product Import Progress</h3>
        <div class="ml-running-jobs" id="ml-import-progress">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Tabs -->
    <div class="ml-tabs">
        <div class="ml-tab active" data-tab="api-logs">API Request Logs</div>
        <div class="ml-tab" data-tab="sync-logs">Sync Event Logs</div>
        <div class="ml-tab" data-tab="job-status">Job Status History</div>
        <div class="ml-tab" data-tab="settings">Settings</div>
    </div>

    <!-- Tab Content: API Logs -->
    <div class="ml-tab-content active" id="tab-api-logs">
        <div class="ml-filter-section">
            <div class="ml-filter-row">
                <div class="ml-filter-item">
                    <label>Date From:</label>
                    <input type="date" id="api-date-from" />
                </div>
                <div class="ml-filter-item">
                    <label>Date To:</label>
                    <input type="date" id="api-date-to" />
                </div>
                <div class="ml-filter-item">
                    <label>URL Pattern:</label>
                    <input type="text" id="api-url" placeholder="e.g., /api/search" />
                </div>
                <div class="ml-filter-item">
                    <label>Method:</label>
                    <select id="api-method">
                        <option value="">All</option>
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                        <option value="PATCH">PATCH</option>
                    </select>
                </div>
                <div class="ml-filter-item">
                    <label>Response Code:</label>
                    <input type="text" id="api-response-code" placeholder="e.g., 200, 404" />
                </div>
            </div>
            <div class="ml-filter-row">
                <div class="ml-filter-item">
                    <label>Request Type:</label>
                    <input type="text" id="api-request-type" placeholder="e.g., getProducts" />
                </div>
                <div class="ml-filter-item">
                    <label>Search in Request/Response:</label>
                    <input type="text" id="api-body-search" placeholder="Search in request or response body" />
                </div>
                <div class="ml-filter-item">
                    <label>
                        <input type="checkbox" id="api-errors-only" />
                        Errors Only
                    </label>
                </div>
                <div class="ml-filter-buttons">
                    <button class="ml-btn ml-btn-primary" onclick="loadApiLogs()">Apply Filters</button>
                    <button class="ml-btn ml-btn-secondary" onclick="resetApiFilters()">Reset</button>
                </div>
            </div>
        </div>

        <div class="ml-loading" id="api-loading">
            <div class="ml-spinner"></div>
            <p>Loading API logs...</p>
        </div>

        <div class="ml-table-container">
            <table class="ml-table" id="api-logs-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>URL</th>
                        <th>Method</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Response Time</th>
                        <th>Cached</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="api-logs-tbody">
                    <!-- Will be populated by JavaScript -->
                </tbody>
            </table>
        </div>

        <div class="ml-pagination" id="api-pagination">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Tab Content: Sync Logs -->
    <div class="ml-tab-content" id="tab-sync-logs">
        <div class="ml-filter-section">
            <div class="ml-filter-row">
                <div class="ml-filter-item">
                    <label>Date From:</label>
                    <input type="date" id="sync-date-from" />
                </div>
                <div class="ml-filter-item">
                    <label>Date To:</label>
                    <input type="date" id="sync-date-to" />
                </div>
                <div class="ml-filter-item">
                    <label>Entity Type:</label>
                    <select id="sync-entity-type">
                        <option value="">All</option>
                        <option value="Product">Product</option>
                        <option value="Category">Category</option>
                        <option value="Property">Property</option>
                        <option value="Manufacturer">Manufacturer</option>
                        <option value="Translation">Translation</option>
                    </select>
                </div>
                <div class="ml-filter-item">
                    <label>Search (SKU/Name/ID):</label>
                    <input type="text" id="sync-search" placeholder="e.g., SKU123" />
                </div>
            </div>
            <div class="ml-filter-row">
                <div class="ml-filter-item">
                    <label>Cache Type:</label>
                    <input type="text" id="sync-cache-type" placeholder="e.g., ProductCache" />
                </div>
                <div class="ml-filter-item">
                    <label>Status:</label>
                    <select id="sync-status">
                        <option value="">All</option>
                        <option value="success">Success</option>
                        <option value="error">Error</option>
                        <option value="partial">Partial</option>
                        <option value="skipped">Skipped</option>
                    </select>
                </div>
                <div class="ml-filter-item">
                    <label>
                        <input type="checkbox" id="sync-errors-only" />
                        Errors Only
                    </label>
                </div>
                <div class="ml-filter-buttons">
                    <button class="ml-btn ml-btn-primary" onclick="loadSyncLogs()">Apply Filters</button>
                    <button class="ml-btn ml-btn-secondary" onclick="resetSyncFilters()">Reset</button>
                </div>
            </div>
        </div>

        <div class="ml-loading" id="sync-loading">
            <div class="ml-spinner"></div>
            <p>Loading sync logs...</p>
        </div>

        <div class="ml-table-container">
            <table class="ml-table" id="sync-logs-table">
                <thead>
                    <tr>
                        <th>Start Time</th>
                        <th>Type</th>
                        <th>Identifier</th>
                        <th>Shop ID</th>
                        <th>Cache Type</th>
                        <th>Page</th>
                        <th>Chunk</th>
                        <th>Status</th>
                        <th>Processed</th>
                        <th>Errors</th>
                    </tr>
                </thead>
                <tbody id="sync-logs-tbody">
                    <!-- Will be populated by JavaScript -->
                </tbody>
            </table>
        </div>

        <div class="ml-pagination" id="sync-pagination">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Tab Content: Job Status -->
    <div class="ml-tab-content" id="tab-job-status">
        <div class="ml-filter-section">
            <div class="ml-filter-row">
                <div class="ml-filter-item">
                    <label>Date From:</label>
                    <input type="date" id="job-date-from" />
                </div>
                <div class="ml-filter-item">
                    <label>Date To:</label>
                    <input type="date" id="job-date-to" />
                </div>
                <div class="ml-filter-item">
                    <label>Job Type:</label>
                    <input type="text" id="job-type" placeholder="e.g., ProductCache" />
                </div>
                <div class="ml-filter-item">
                    <label>Status:</label>
                    <select id="job-status">
                        <option value="">All</option>
                        <option value="queued">Queued</option>
                        <option value="running">Running</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                        <option value="stalled">Stalled</option>
                    </select>
                </div>
                <div class="ml-filter-buttons">
                    <button class="ml-btn ml-btn-primary" onclick="loadJobStatus()">Apply Filters</button>
                    <button class="ml-btn ml-btn-secondary" onclick="resetJobFilters()">Reset</button>
                </div>
            </div>
        </div>

        <div class="ml-loading" id="job-loading">
            <div class="ml-spinner"></div>
            <p>Loading job status...</p>
        </div>

        <div class="ml-table-container">
            <table class="ml-table" id="job-status-table">
                <thead>
                    <tr>
                        <th>Job Type</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Total Items</th>
                        <th>Processed</th>
                        <th>Errors</th>
                        <th>ETA</th>
                    </tr>
                </thead>
                <tbody id="job-status-tbody">
                    <!-- Will be populated by JavaScript -->
                </tbody>
            </table>
        </div>

        <div class="ml-pagination" id="job-pagination">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Tab Content: Settings -->
    <div class="ml-tab-content" id="tab-settings">
        <h3>Logging Settings</h3>
        <p style="color: #666; margin-bottom: 20px;">
            Control which types of logs are recorded. Logging is disabled by default to reduce database load.
            Enable specific log types when debugging or monitoring is needed.
        </p>

        <div class="ml-loading" id="settings-loading">
            <div class="ml-spinner"></div>
            <p>Loading settings...</p>
        </div>

        <div class="ml-filter-section" id="settings-content" style="display: none;">
            <div style="margin: 15px 0;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="setting-api-logging" style="width: 20px; height: 20px;">
                    <div>
                        <strong>API Request Logging</strong>
                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                            Log all API requests and responses (URL, method, status, timing, body).
                            <br><strong>Retention:</strong> Logs are automatically deleted after 48 hours.
                            <br><strong>Auto-disable:</strong> API logging switches itself off after the duration below — the data volume is significant on busy shops, so it must not stay on indefinitely.
                        </div>
                    </div>
                </label>
                <div id="api-logging-duration-row" style="margin: 10px 0 0 30px;">
                    <label for="setting-api-logging-duration" style="font-size: 12px; color: #444;">
                        Auto-disable after:
                    </label>
                    <select id="setting-api-logging-duration" style="margin-left: 8px;">
                        <option value="300">5 minutes</option>
                        <option value="600" selected>10 minutes</option>
                        <option value="900">15 minutes</option>
                        <option value="1800">30 minutes</option>
                        <option value="3600">1 hour</option>
                        <option value="10800">3 hours</option>
                        <option value="21600">6 hours</option>
                        <option value="43200">12 hours</option>
                        <option value="86400">24 hours</option>
                    </select>
                    <span id="api-logging-expires-info" style="margin-left: 12px; font-size: 12px; color: #0066cc;"></span>
                </div>
            </div>

            <div style="margin: 15px 0;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="setting-sync-logging" style="width: 20px; height: 20px;">
                    <div>
                        <strong>Sync Event Logging</strong>
                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                            Log sync operations for products, categories, and other entities.
                            <br><strong>Retention:</strong> 30 days
                        </div>
                    </div>
                </label>
            </div>

            <div style="margin: 15px 0;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="setting-job-status-logging" style="width: 20px; height: 20px;">
                    <div>
                        <strong>Job Status Logging</strong>
                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                            Log background job execution, progress tracking, and completion status.
                            <br><strong>Retention:</strong> 30 days
                        </div>
                    </div>
                </label>
            </div>

            <div style="margin-top: 25px;">
                <button class="ml-btn ml-btn-primary" onclick="saveLoggingSettings()">Save Settings</button>
                <span id="settings-save-message" style="margin-left: 15px; font-weight: bold;"></span>
            </div>
        </div>

        <div style="margin-top: 30px; padding: 15px; background: #e7f3ff; border-left: 4px solid #2196F3; border-radius: 5px;">
            <h4 style="margin-top: 0;">Log Cleanup</h4>
            <p style="color: #666; margin-bottom: 15px;">
                Old logs are automatically cleaned up with 2% probability on each log write.
                API logs older than <strong>48 hours</strong> are removed; sync and job logs older than 30 days.
                You can also manually trigger a cleanup right now.
            </p>
            <button class="ml-btn ml-btn-secondary" onclick="cleanupLogs()">Clean Up Old Logs Now</button>
            <span id="cleanup-message" style="margin-left: 15px; font-weight: bold;"></span>
        </div>

        <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 5px;">
            <strong>⚠️ Note:</strong>
            Enabling logging will increase database usage. Only enable logging types when needed for debugging or monitoring purposes.
        </div>
    </div>

    <!-- Modal for Details -->
    <div id="ml-detail-modal" class="ml-modal">
        <div class="ml-modal-content">
            <span class="ml-modal-close" onclick="closeModal()">&times;</span>
            <div id="ml-modal-body">
                <!-- Will be populated by JavaScript -->
            </div>
        </div>
    </div>
</div>

<script>
    // Current state
    let currentPage = {
        'api-logs': 1,
        'sync-logs': 1,
        'job-status': 1
    };
    let autoRefreshInterval = null;

    // Tab switching
    document.querySelectorAll('.ml-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');

            // Update tab active state
            document.querySelectorAll('.ml-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            // Update content active state
            document.querySelectorAll('.ml-tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById('tab-' + tabName).classList.add('active');

            // Load data for active tab
            if (tabName === 'api-logs') loadApiLogs();
            if (tabName === 'sync-logs') loadSyncLogs();
            if (tabName === 'job-status') loadJobStatus();
            if (tabName === 'settings') loadLoggingSettings();
        });
    });

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        loadStatistics();
        loadRunningJobs();
        loadImportProgress();
        loadApiLogs();
        loadLoggingSettings();

        // Auto-refresh every 10 seconds
        autoRefreshInterval = setInterval(function() {
            loadStatistics();
            loadRunningJobs();
        }, 10000);

        // Import progress counts the products table, so refresh it less often
        setInterval(loadImportProgress, 30000);
    });

    // Cached settings to avoid loading them multiple times
    let cachedSettings = null;

    // Load Statistics
    function loadStatistics() {
        // Load statistics, use cached settings if available
        const settingsPromise = cachedSettings ?
            Promise.resolve(cachedSettings) :
            new Promise((resolve, reject) => {
                jqml.ajax({
                    url: window.location.href + '&ml[method]=GetLoggingSettings&ml[ajax]=true',
                    dataType: 'json',
                    success: function(data) {
                        cachedSettings = data;
                        resolve(data);
                    },
                    error: reject
                });
            });

        Promise.all([
            new Promise((resolve, reject) => {
                jqml.ajax({
                    url: window.location.href + '&ml[method]=GetStatistics&ml[ajax]=true',
                    dataType: 'json',
                    success: resolve,
                    error: reject
                });
            }),
            settingsPromise
        ]).then(([statsData, settingsData]) => {
            if (statsData.error) {
                console.error('Error loading statistics:', statsData.error);
                return;
            }

            const stats = statsData.data || statsData;
            const settings = settingsData.data || settingsData;
            const jobStatusEnabled = settings && settings.job_status_logging;

            let html = `
                <div class="ml-stat-card info">
                    <div class="ml-stat-label">API Requests Today</div>
                    <div class="ml-stat-value">${stats.api_requests.today}</div>
                </div>
                <div class="ml-stat-card">
                    <div class="ml-stat-label">API Requests (7 days)</div>
                    <div class="ml-stat-value">${stats.api_requests.last_week}</div>
                </div>
                <div class="ml-stat-card error">
                    <div class="ml-stat-label">Errors Today</div>
                    <div class="ml-stat-value">${stats.errors.today}</div>
                </div>
                <div class="ml-stat-card success">
                    <div class="ml-stat-label">Syncs Today</div>
                    <div class="ml-stat-value">${stats.syncs.today}</div>
                </div>
            `;

            // Only show Running Jobs card if JobStatus logging is enabled
            if (jobStatusEnabled) {
                html += `
                    <div class="ml-stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="ml-stat-label">Running Jobs</div>
                        <div class="ml-stat-value">${stats.running_jobs}</div>
                    </div>
                `;
            }

            document.getElementById('ml-stats-grid').innerHTML = html;
        }).catch(error => {
            console.error('Error loading statistics:', error);
        });
    }

    // Load Running Jobs
    function loadRunningJobs() {
        // Check if JobStatus logging is enabled, use cached settings if available
        const settingsPromise = cachedSettings ?
            Promise.resolve(cachedSettings) :
            new Promise((resolve, reject) => {
                jqml.ajax({
                    url: window.location.href + '&ml[method]=GetLoggingSettings&ml[ajax]=true',
                    dataType: 'json',
                    success: function(data) {
                        cachedSettings = data;
                        resolve(data);
                    },
                    error: reject
                });
            });

        settingsPromise.then(settingsData => {
                const settings = settingsData.data || settingsData;
                const runningJobsSection = document.getElementById('ml-running-jobs-section');

                // Hide section if JobStatus logging is disabled
                if (!settings || !settings.job_status_logging) {
                    runningJobsSection.style.display = 'none';
                    return;
                }

                runningJobsSection.style.display = 'block';

                // Load running jobs data
                jqml.ajax({
                    url: window.location.href + '&ml[method]=GetRunningJobs&ml[ajax]=true',
                    dataType: 'json',
                    success: function(data) {
                        if (data.error) {
                            console.error('Error loading running jobs:', data.error);
                            return;
                        }

                        const container = document.getElementById('ml-running-jobs');
                        const jobs = data.data || data;

                        if (!jobs || jobs.length === 0) {
                            container.innerHTML = '<p style="padding: 10px;">No jobs currently running.</p>';
                            return;
                        }

                        let html = '';
                        jobs.forEach(job => {
                            const progress = job.Progress || 0;
                            const eta = job.EstimatedTimeRemaining ? formatTime(job.EstimatedTimeRemaining) : 'Unknown';

                            html += `
                                <div class="ml-job-item">
                                    <strong>${job.JobType}</strong> - Started: ${job.StartTime}
                                    <div class="ml-progress-bar">
                                        <div class="ml-progress-fill" style="width: ${progress}%;">
                                            ${progress.toFixed(1)}%
                                        </div>
                                    </div>
                                    <small>${job.ProcessedItems || 0} / ${job.TotalItems || 0} items | ETA: ${eta}</small>
                                </div>
                            `;
                        });

                        container.innerHTML = html;
                    },
                    error: function(error) {
                        console.error('Error loading running jobs:', error);
                    }
                });
            })
            .catch(error => {
                console.error('Error loading settings:', error);
            });
    }

    // Load Product Import Progress (only available for Shopware Cloud)
    function loadImportProgress() {
        jqml.ajax({
            url: window.location.href + '&ml[method]=GetImportProgress&ml[ajax]=true',
            dataType: 'json',
            success: function(data) {
                if (data.error) {
                    console.error('Error loading import progress:', data.error);
                    return;
                }

                const progress = data.data || data;
                const section = document.getElementById('ml-import-progress-section');
                if (!progress || !progress.available) {
                    section.style.display = 'none';
                    return;
                }
                section.style.display = 'block';

                let html = '';
                progress.imports.forEach(imp => {
                    html += renderImportProgress(imp);
                });
                if (progress.priceStock) {
                    html += renderPriceStockProgress(progress.priceStock);
                }
                const mp = progress.magnalisterProducts;
                html += `<p style="padding: 5px 0 0; margin: 0;">Products in magnalister: <strong>${formatNumber(mp.masters)}</strong> master products (${formatNumber(mp.total)} rows incl. variants)</p>`;

                document.getElementById('ml-import-progress').innerHTML = html;
            },
            error: function(error) {
                console.error('Error loading import progress:', error);
            }
        });
    }

    function renderImportProgress(imp) {
        const s = imp.stats;
        const c = imp.collection;
        const collecting = c && c.status === 'running';

        let schedule = '';
        if (imp.lastCompletedAt) schedule += `<span>Last completed: <strong>${escapeHtml(imp.lastCompletedAt)}</strong></span>`;
        if (imp.updatedAtWindow && imp.updatedAtWindow.from) {
            // The window is stored in UTC (ShopwareCloudAbstractCache::getTimeZone()), unlike the other times on this page
            schedule += `<span>Time window: <strong>${escapeHtml(imp.updatedAtWindow.from)} – ${escapeHtml(imp.updatedAtWindow.to || 'now')} UTC</strong></span>`;
        }

        if (!s.Chunks && !collecting) {
            const nextStart = imp.nextStartAt ? `<span>Next start: <strong>${escapeHtml(imp.nextStartAt)}</strong></span>` : '';
            return `
                <div class="ml-job-item">
                    <strong>${escapeHtml(imp.label)}</strong> (${escapeHtml(imp.cronType)}) – no run active
                    <div class="ml-import-facts">${schedule}${nextStart}</div>
                </div>
            `;
        }

        const percent = imp.total > 0 ? Math.min(100, s.ProcessedItems / imp.total * 100) : 0;

        let collection = 'all IDs known at start';
        if (c) {
            collection = collecting
                ? `collecting – ${formatNumber(c.collected)}${c.total ? ' / ' + formatNumber(c.total) : ''} IDs, after product number ${escapeHtml(c.after || '-')}`
                : `complete – ${formatNumber(c.collected)} IDs`;
        }

        const warn = (value, text) => value > 0 ? `<span class="ml-import-warn">${formatNumber(value)} ${text}</span>` : '';

        return `
            <div class="ml-job-item">
                <strong>${escapeHtml(imp.label)}</strong> (${escapeHtml(imp.cronType)}) – started: ${escapeHtml(s.FirstStartedAt || '-')}, last activity: ${escapeHtml(s.LastActivity || '-')}
                <div class="ml-progress-bar">
                    <div class="ml-progress-fill" style="width: ${percent}%;">
                        ${percent >= 10 ? percent.toFixed(1) + '%' : ''}
                    </div>
                </div>
                <div class="ml-import-facts">
                    <span>Products: <strong>${formatNumber(s.ProcessedItems)} / ${formatNumber(imp.total)}</strong> (${percent.toFixed(percent < 1 ? 2 : 1)}%)</span>
                    <span>Throughput: <strong>~${formatNumber(imp.itemsPerHour)}/h</strong> (${formatNumber(s.ItemsLast15Min)} in last 15 min)</span>
                    <span>Active processes: <strong>${s.ActiveProcesses}</strong></span>
                    <span>ETA: <strong>${imp.etaSeconds ? formatTime(imp.etaSeconds) : '-'}</strong></span>
                </div>
                <div class="ml-import-facts">
                    <span>ID collection: <strong>${collection}</strong></span>
                </div>
                <div class="ml-import-facts">
                    <span>Chunks: ${formatNumber(s.Queued)} queued · ${formatNumber(s.Processing)} processing · ${formatNumber(s.Done)} done · ${formatNumber(s.Retried)} retried</span>
                    ${warn(s.StuckChunks, 'stuck (no update for 2+ min)')}
                    ${warn(s.Error, 'error')}
                    ${warn(s.FailedPermanent, 'failed permanently')}
                </div>
                <div class="ml-import-facts">${schedule}</div>
            </div>
        `;
    }

    function renderPriceStockProgress(ps) {
        const w = ps.walk;
        const walking = w && !w.finishedAt;
        const status = !ps.lastActivityAt ? 'not running yet' : (walking ? 'walk in progress' : 'idle');

        let walk = '';
        if (w) {
            walk += `<span>${walking ? 'Current' : 'Last'} walk (${w.full ? 'all products' : 'changed products'}): <strong>${formatNumber(w.checked)}</strong> checked, <strong>${formatNumber(w.updated)}</strong> updated</span>`;
            walk += `<span>Started: <strong>${escapeHtml(w.startedAt || '-')}</strong></span>`;
            walk += w.finishedAt
                ? `<span>Finished: <strong>${escapeHtml(w.finishedAt)}</strong></span>`
                : `<span>At product number: <strong>${escapeHtml(ps.cursor || '-')}</strong></span>`;
        }

        // The window is stored in UTC (ShopwareCloudAbstractCache::getTimeZone()), unlike the other times on this page
        const win = ps.updatedAtWindow && ps.updatedAtWindow.from
            ? `${escapeHtml(ps.updatedAtWindow.from)} – ${escapeHtml(ps.updatedAtWindow.to || 'now')} UTC`
            : 'all products';

        return `
            <div class="ml-job-item">
                <strong>Price &amp; stock</strong> (ProductPriceStock) – ${status}, last activity: ${escapeHtml(ps.lastActivityAt || '-')}
                ${walk ? `<div class="ml-import-facts">${walk}</div>` : ''}
                <div class="ml-import-facts">
                    <span>Time window: <strong>${win}</strong></span>
                    <span>Last full walk: <strong>${escapeHtml(ps.lastFullWalkAt || '-')}</strong></span>
                    <span>Product update: <strong>${ps.productUpdateLeavesPriceAndStock ? 'leaves price and stock to this cron' : 'updates price and stock itself'}</strong></span>
                </div>
            </div>
        `;
    }

    function formatNumber(value) {
        return Number(value || 0).toLocaleString('de-DE');
    }

    // Load API Logs
    function loadApiLogs(page = 1) {
        currentPage['api-logs'] = page;

        const filters = {
            'ml[page]': page,
            'ml[perpage]': 25,
            'ml[date_from]': document.getElementById('api-date-from').value,
            'ml[date_to]': document.getElementById('api-date-to').value,
            'ml[url]': document.getElementById('api-url').value,
            'ml[http_method]': document.getElementById('api-method').value,
            'ml[response_code]': document.getElementById('api-response-code').value,
            'ml[request_type]': document.getElementById('api-request-type').value,
            'ml[body_search]': document.getElementById('api-body-search').value,
            'ml[errors_only]': document.getElementById('api-errors-only').checked ? 'true' : 'false'
        };

        const queryString = Object.keys(filters)
            .map(key => key + '=' + encodeURIComponent(filters[key]))
            .join('&');

        document.getElementById('api-loading').style.display = 'block';
        document.getElementById('api-logs-table').style.display = 'none';

        jqml.ajax({
            url: window.location.href + '&ml[method]=GetApiLogs&ml[ajax]=true&' + queryString,
            dataType: 'json',
            success: function(data) {
                document.getElementById('api-loading').style.display = 'none';
                document.getElementById('api-logs-table').style.display = 'table';

                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                renderApiLogs(data.data);
                renderPagination('api', data.pagination);
            },
            error: function(error) {
                document.getElementById('api-loading').style.display = 'none';
                console.error('Error loading API logs:', error);
                alert('Error loading API logs: ' + (error.message || error.statusText));
            }
        });
    }

    function renderApiLogs(logs) {
        const tbody = document.getElementById('api-logs-tbody');

        if (logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align: center;">No logs found</td></tr>';
            return;
        }

        let html = '';
        logs.forEach(log => {
            const statusClass = log.ResponseCode >= 400 ? 'ml-status-error' : 'ml-status-success';
            const cached = log.CachedResponse ? '✓' : '';
            const responseTime = log.ResponseTime ? (log.ResponseTime * 1000).toFixed(0) + ' ms' : '-';

            html += `
                <tr>
                    <td>${log.RequestTime}</td>
                    <td title="${log.URL}">${truncate(log.URL, 50)}</td>
                    <td>${log.Method}</td>
                    <td>${log.RequestType || '-'}</td>
                    <td class="${statusClass}">${log.ResponseCode || '-'}</td>
                    <td>${responseTime}</td>
                    <td>${cached}</td>
                    <td>
                        <span class="ml-clickable" onclick="showApiLogDetail(${log.ID})">Details</span>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    // Load Sync Logs
    function loadSyncLogs(page = 1) {
        currentPage['sync-logs'] = page;

        const filters = {
            'ml[page]': page,
            'ml[perpage]': 25,
            'ml[date_from]': document.getElementById('sync-date-from').value,
            'ml[date_to]': document.getElementById('sync-date-to').value,
            'ml[entity_type]': document.getElementById('sync-entity-type').value,
            'ml[search]': document.getElementById('sync-search').value,
            'ml[cache_type]': document.getElementById('sync-cache-type').value,
            'ml[status]': document.getElementById('sync-status').value,
            'ml[errors_only]': document.getElementById('sync-errors-only').checked ? 'true' : 'false'
        };

        const queryString = Object.keys(filters)
            .map(key => key + '=' + encodeURIComponent(filters[key]))
            .join('&');

        document.getElementById('sync-loading').style.display = 'block';
        document.getElementById('sync-logs-table').style.display = 'none';

        jqml.ajax({
            url: window.location.href + '&ml[method]=GetSyncLogs&ml[ajax]=true&' + queryString,
            dataType: 'json',
            success: function(data) {
                document.getElementById('sync-loading').style.display = 'none';
                document.getElementById('sync-logs-table').style.display = 'table';

                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                renderSyncLogs(data.data);
                renderPagination('sync', data.pagination);
            },
            error: function(error) {
                document.getElementById('sync-loading').style.display = 'none';
                console.error('Error loading sync logs:', error);
                alert('Error loading sync logs: ' + (error.message || error.statusText));
            }
        });
    }

    function renderSyncLogs(logs) {
        const tbody = document.getElementById('sync-logs-tbody');

        if (logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" style="text-align: center;">No logs found</td></tr>';
            return;
        }

        let html = '';
        logs.forEach(log => {
            const statusClass = log.Status === 'success' ? 'ml-status-success' :
                               log.Status === 'error' ? 'ml-status-error' : '';

            html += `
                <tr>
                    <td>${log.StartTime}</td>
                    <td>${log.EntityType}</td>
                    <td>${log.EntityIdentifier || '-'}</td>
                    <td title="${log.EntityShopID || '-'}">${truncate(log.EntityShopID || '-', 20)}</td>
                    <td>${log.CacheType || '-'}</td>
                    <td>${log.PageNumber || '-'}</td>
                    <td>${log.ChunkNumber || '-'}</td>
                    <td class="${statusClass}">${log.Status}</td>
                    <td>${log.ProcessedCount || 0}</td>
                    <td>${log.ErrorCount || 0}</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    // Load Job Status
    function loadJobStatus(page = 1) {
        currentPage['job-status'] = page;

        const filters = {
            'ml[page]': page,
            'ml[perpage]': 25,
            'ml[date_from]': document.getElementById('job-date-from').value,
            'ml[date_to]': document.getElementById('job-date-to').value,
            'ml[job_type]': document.getElementById('job-type').value,
            'ml[status]': document.getElementById('job-status').value
        };

        const queryString = Object.keys(filters)
            .map(key => key + '=' + encodeURIComponent(filters[key]))
            .join('&');

        document.getElementById('job-loading').style.display = 'block';
        document.getElementById('job-status-table').style.display = 'none';

        jqml.ajax({
            url: window.location.href + '&ml[method]=GetJobStatus&ml[ajax]=true&' + queryString,
            dataType: 'json',
            success: function(data) {
                document.getElementById('job-loading').style.display = 'none';
                document.getElementById('job-status-table').style.display = 'table';

                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                renderJobStatus(data.data);
                renderPagination('job', data.pagination);
            },
            error: function(error) {
                document.getElementById('job-loading').style.display = 'none';
                console.error('Error loading job status:', error);
                alert('Error loading job status: ' + (error.message || error.statusText));
            }
        });
    }

    function renderJobStatus(jobs) {
        const tbody = document.getElementById('job-status-tbody');

        if (jobs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align: center;">No jobs found</td></tr>';
            return;
        }

        let html = '';
        jobs.forEach(job => {
            const statusClass = job.Status === 'completed' ? 'ml-status-completed' :
                               job.Status === 'failed' ? 'ml-status-failed' :
                               job.Status === 'running' ? 'ml-status-running' : '';
            const progress = job.Progress || 0;
            const eta = job.EstimatedTimeRemaining ? formatTime(job.EstimatedTimeRemaining) : '-';

            html += `
                <tr>
                    <td>${job.JobType}</td>
                    <td>${job.StartTime || '-'}</td>
                    <td>${job.EndTime || '-'}</td>
                    <td class="${statusClass}">${job.Status}</td>
                    <td>${progress.toFixed(1)}%</td>
                    <td>${job.TotalItems || 0}</td>
                    <td>${job.ProcessedItems || 0}</td>
                    <td>${job.ErrorItems || 0}</td>
                    <td>${eta}</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    // Pagination
    function renderPagination(type, pagination) {
        const container = document.getElementById(type + '-pagination');

        const startItem = ((pagination.page - 1) * pagination.per_page) + 1;
        const endItem = Math.min(pagination.page * pagination.per_page, pagination.total_count);

        let html = `
            <div class="ml-pagination-info">
                Showing ${startItem}-${endItem} of ${pagination.total_count}
            </div>
            <div class="ml-pagination-controls">
                <button class="ml-page-btn" onclick="navigatePage('${type}', 1)" ${pagination.page === 1 ? 'disabled' : ''}>First</button>
                <button class="ml-page-btn" onclick="navigatePage('${type}', ${pagination.page - 1})" ${pagination.page === 1 ? 'disabled' : ''}>Previous</button>
                <span style="padding: 0 10px;">Page ${pagination.page} of ${pagination.total_pages}</span>
                <button class="ml-page-btn" onclick="navigatePage('${type}', ${pagination.page + 1})" ${pagination.page === pagination.total_pages ? 'disabled' : ''}>Next</button>
                <button class="ml-page-btn" onclick="navigatePage('${type}', ${pagination.total_pages})" ${pagination.page === pagination.total_pages ? 'disabled' : ''}>Last</button>
            </div>
        `;

        container.innerHTML = html;
    }

    function navigatePage(type, page) {
        if (type === 'api') loadApiLogs(page);
        if (type === 'sync') loadSyncLogs(page);
        if (type === 'job') loadJobStatus(page);
    }

    // API Log Detail Modal
    function showApiLogDetail(id) {
        jqml.ajax({
            url: window.location.href + '&ml[method]=GetApiLogDetail&ml[ajax]=true&ml[id]=' + id,
            dataType: 'json',
            success: function(data) {
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                const log = data.data;
                const html = `
                    <h3>API Request Details</h3>
                    <p><strong>Time:</strong> ${log.RequestTime}</p>
                    <p><strong>URL:</strong> ${log.URL}</p>
                    <p><strong>Method:</strong> ${log.Method}</p>
                    <p><strong>Request Type:</strong> ${log.RequestType || '-'}</p>
                    <p><strong>Response Code:</strong> ${log.ResponseCode || '-'}</p>
                    <p><strong>Response Time:</strong> ${log.ResponseTime ? (log.ResponseTime * 1000).toFixed(0) + ' ms' : '-'}</p>
                    <p><strong>Cached:</strong> ${log.CachedResponse ? 'Yes' : 'No'}</p>

                    ${log.RequestBody ? '<h4>Request Body:</h4><div class="ml-code-block">' + escapeHtml(log.RequestBody) + '</div>' : ''}
                    ${log.ResponseBody ? '<h4>Response Body:</h4><div class="ml-code-block">' + escapeHtml(formatJson(log.ResponseBody)) + '</div>' : ''}
                    ${log.ErrorMessage ? '<h4>Error:</h4><div class="ml-code-block" style="color: red;">' + escapeHtml(log.ErrorMessage) + '</div>' : ''}
                    ${log.StackTrace ? '<h4>Stack Trace:</h4><div class="ml-code-block">' + escapeHtml(log.StackTrace) + '</div>' : ''}
                `;

                document.getElementById('ml-modal-body').innerHTML = html;
                document.getElementById('ml-detail-modal').style.display = 'block';
            },
            error: function(error) {
                alert('Error loading details: ' + (error.message || error.statusText));
            }
        });
    }

    function closeModal() {
        document.getElementById('ml-detail-modal').style.display = 'none';
    }

    // Filter reset functions
    function resetApiFilters() {
        document.getElementById('api-date-from').value = '';
        document.getElementById('api-date-to').value = '';
        document.getElementById('api-url').value = '';
        document.getElementById('api-method').value = '';
        document.getElementById('api-response-code').value = '';
        document.getElementById('api-request-type').value = '';
        document.getElementById('api-body-search').value = '';
        document.getElementById('api-errors-only').checked = false;
        loadApiLogs();
    }

    function resetSyncFilters() {
        document.getElementById('sync-date-from').value = '';
        document.getElementById('sync-date-to').value = '';
        document.getElementById('sync-entity-type').value = '';
        document.getElementById('sync-search').value = '';
        document.getElementById('sync-cache-type').value = '';
        document.getElementById('sync-status').value = '';
        document.getElementById('sync-errors-only').checked = false;
        loadSyncLogs();
    }

    function resetJobFilters() {
        document.getElementById('job-date-from').value = '';
        document.getElementById('job-date-to').value = '';
        document.getElementById('job-type').value = '';
        document.getElementById('job-status').value = '';
        loadJobStatus();
    }

    // Utility functions
    function truncate(str, length) {
        if (!str) return '-';
        return str.length > length ? str.substring(0, length) + '...' : str;
    }

    function formatTime(seconds) {
        if (!seconds || seconds <= 0) return '-';

        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const secs = Math.floor(seconds % 60);

        if (days > 0) return `${days}d ${hours}h`;
        if (hours > 0) return `${hours}h ${minutes}m`;
        if (minutes > 0) return `${minutes}m ${secs}s`;
        return `${secs}s`;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Clean up old logs
    function cleanupLogs() {
        const messageEl = document.getElementById('cleanup-message');
        const button = event.target;

        messageEl.textContent = 'Cleaning up...';
        messageEl.style.color = '#0066cc';
        button.disabled = true;

        jqml.ajax({
            url: window.location.href + '&ml[method]=CleanupLogs&ml[ajax]=true',
            dataType: 'json',
            success: function(data) {
                button.disabled = false;

                if (data.error) {
                    messageEl.textContent = 'Error: ' + data.error;
                    messageEl.style.color = '#dc3545';
                    return;
                }

                const details = data.details || {};
                messageEl.textContent = `✓ Deleted ${details.total || 0} entries (API: ${details.api_logs || 0}, Sync: ${details.sync_logs || 0}, Jobs: ${details.job_status || 0})`;
                messageEl.style.color = '#28a745';

                // Reload current tab data
                const activeTab = document.querySelector('.ml-tab.active');
                if (activeTab) {
                    const tabName = activeTab.getAttribute('data-tab');
                    if (tabName === 'api-logs') loadApiLogs();
                    if (tabName === 'sync-logs') loadSyncLogs();
                    if (tabName === 'job-status') loadJobStatus();
                }

                // Reload statistics
                loadStatistics();

                // Clear message after 5 seconds
                setTimeout(() => {
                    messageEl.textContent = '';
                }, 5000);
            },
            error: function(error) {
                button.disabled = false;
                messageEl.textContent = 'Error: ' + (error.message || error.statusText || 'Unknown error');
                messageEl.style.color = '#dc3545';
                console.error('Cleanup error:', error);
            }
        });
    }

    function formatJson(str) {
        try {
            return JSON.stringify(JSON.parse(str), null, 2);
        } catch (e) {
            return str;
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('ml-detail-modal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    // Load Logging Settings
    function loadLoggingSettings() {
        document.getElementById('settings-loading').style.display = 'block';
        document.getElementById('settings-content').style.display = 'none';

        // Always fetch fresh settings when explicitly loading settings tab
        jqml.ajax({
            url: window.location.href + '&ml[method]=GetLoggingSettings&ml[ajax]=true',
            dataType: 'json',
            success: function(data) {
                // Update cache
                cachedSettings = data;
                document.getElementById('settings-loading').style.display = 'none';
                document.getElementById('settings-content').style.display = 'block';

                if (data.error) {
                    console.error('Error loading settings:', data.error);
                    alert('Error loading settings: ' + data.error);
                    return;
                }

                const settings = data.data || data;
                document.getElementById('setting-api-logging').checked = settings.api_logging;
                document.getElementById('setting-sync-logging').checked = settings.sync_logging;
                document.getElementById('setting-job-status-logging').checked = settings.job_status_logging;

                const durationSelect = document.getElementById('setting-api-logging-duration');
                if (settings.api_logging_duration) {
                    durationSelect.value = String(settings.api_logging_duration);
                }
                updateApiLoggingExpiresInfo(settings.api_logging ? (settings.api_logging_expires_at || 0) : 0);
            },
            error: function(error) {
                document.getElementById('settings-loading').style.display = 'none';
                document.getElementById('settings-content').style.display = 'block';
                console.error('Error loading settings:', error);
                alert('Error loading settings: ' + (error.message || error.statusText));
            }
        });
    }

    // Save Logging Settings
    function saveLoggingSettings() {
        const apiLogging = document.getElementById('setting-api-logging').checked;
        const syncLogging = document.getElementById('setting-sync-logging').checked;
        const jobStatusLogging = document.getElementById('setting-job-status-logging').checked;
        const apiLoggingDuration = document.getElementById('setting-api-logging-duration').value;

        const messageEl = document.getElementById('settings-save-message');
        messageEl.textContent = 'Saving...';
        messageEl.style.color = '#0066cc';

        const params = new URLSearchParams({
            'ml[api_logging]': apiLogging,
            'ml[api_logging_duration]': apiLoggingDuration,
            'ml[sync_logging]': syncLogging,
            'ml[job_status_logging]': jobStatusLogging
        });

        jqml.ajax({
            url: window.location.href + '&ml[method]=SaveLoggingSettings&ml[ajax]=true&' + params.toString(),
            dataType: 'json',
            success: function(data) {
                if (data.error) {
                    messageEl.textContent = 'Error: ' + data.error;
                    messageEl.style.color = '#dc3545';
                    return;
                }

                messageEl.textContent = '✓ ' + data.message;
                messageEl.style.color = '#28a745';

                updateApiLoggingExpiresInfo(apiLogging ? (data.api_logging_expires_at || 0) : 0);

                // Clear settings cache so it gets reloaded
                cachedSettings = null;

                // Clear message after 3 seconds
                setTimeout(() => {
                    messageEl.textContent = '';
                }, 3000);
            },
            error: function(error) {
                messageEl.textContent = 'Error: ' + (error.message || error.statusText || 'Unknown error');
                messageEl.style.color = '#dc3545';
            }
        });
    }

    // Update the "auto-disables in X" hint next to the duration selector.
    let apiLoggingCountdownTimer = null;
    function updateApiLoggingExpiresInfo(expiresAtUnix) {
        const infoEl = document.getElementById('api-logging-expires-info');
        if (apiLoggingCountdownTimer) {
            clearInterval(apiLoggingCountdownTimer);
            apiLoggingCountdownTimer = null;
        }
        if (!expiresAtUnix || expiresAtUnix <= 0) {
            infoEl.textContent = '';
            return;
        }
        const render = function() {
            const remaining = expiresAtUnix - Math.floor(Date.now() / 1000);
            if (remaining <= 0) {
                infoEl.textContent = 'Auto-disabled — reload to refresh.';
                clearInterval(apiLoggingCountdownTimer);
                apiLoggingCountdownTimer = null;
                return;
            }
            const h = Math.floor(remaining / 3600);
            const m = Math.floor((remaining % 3600) / 60);
            const s = remaining % 60;
            const parts = [];
            if (h > 0) parts.push(h + 'h');
            if (m > 0 || h > 0) parts.push(m + 'm');
            parts.push(s + 's');
            infoEl.textContent = 'Auto-disables in ' + parts.join(' ');
        };
        render();
        apiLoggingCountdownTimer = setInterval(render, 1000);
    }

    // Prevent CMD+R / CTRL+R from reloading the parent page, reload only iframe
    document.addEventListener('keydown', function(event) {
        // Check for CMD+R (Mac) or CTRL+R (Windows/Linux)
        if ((event.metaKey || event.ctrlKey) && event.key === 'r') {
            event.preventDefault();
            event.stopPropagation();

            // Reload only the current iframe content
            window.location.reload();

            return false;
        }
    }, true);
</script>
</body>
</html>
