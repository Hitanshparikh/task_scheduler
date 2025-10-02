<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Project Management & Task Scheduling</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
    <meta name="description" content="Advanced task scheduler with critical path analysis, resource optimization, and project management features">
</head>
<body>
    <!-- Header -->
    <header class="app-header">
        <div class="header-content">
            <div class="logo-section">
                <h1 class="app-title">
                    <span class="logo-icon">📊</span>
                    <?= APP_NAME ?>
                </h1>
                <span class="version-badge">v<?= APP_VERSION ?></span>
            </div>
            <div class="header-actions">
                <button id="themeToggle" class="icon-btn" title="Toggle Dark Mode">🌙</button>
                <button id="helpBtn" class="icon-btn" title="Help & Documentation">❓</button>
                <button id="settingsBtn" class="icon-btn" title="Settings">⚙️</button>
            </div>
        </div>
    </header>

    <!-- Navigation Tabs -->
    <nav class="tab-navigation">
        <button class="tab-btn active" data-tab="dashboard">📈 Dashboard</button>
        <button class="tab-btn" data-tab="tasks">📋 Tasks</button>
        <button class="tab-btn" data-tab="dependencies">🔗 Dependencies</button>
        <button class="tab-btn" data-tab="scheduler">⚡ Scheduler</button>
        <button class="tab-btn" data-tab="analytics">📊 Analytics</button>
        <button class="tab-btn" data-tab="history">📜 History</button>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Dashboard Tab -->
        <div id="dashboard" class="tab-content active">
            <div class="dashboard-grid">
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-details">
                            <h3 id="totalTasks">0</h3>
                            <p>Total Tasks</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🔗</div>
                        <div class="stat-details">
                            <h3 id="totalDependencies">0</h3>
                            <p>Dependencies</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">⏱️</div>
                        <div class="stat-details">
                            <h3 id="totalDuration">0</h3>
                            <p>Total Duration</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-details">
                            <h3 id="totalCost">$0</h3>
                            <p>Estimated Cost</p>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-panels">
                    <div class="panel">
                        <h2>Project Overview</h2>
                        <div id="projectInfo">
                            <div class="project-selector">
                                <label for="currentProject">Current Project:</label>
                                <select id="currentProject">
                                    <option value="1">Loading projects...</option>
                                </select>
                                <button id="newProjectBtn" class="btn btn-outline">+ New Project</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="panel">
                        <h2>Quick Actions</h2>
                        <div class="quick-actions">
                            <button id="quickAddTask" class="btn btn-primary">➕ Add Task</button>
                            <button id="quickRunScheduler" class="btn btn-success">⚡ Run Scheduler</button>
                            <button id="exportData" class="btn btn-outline">📤 Export Data</button>
                            <button id="importData" class="btn btn-outline">📥 Import Data</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tasks Tab -->
        <div id="tasks" class="tab-content">
            <div class="tasks-container">
                <div class="panel">
                    <div class="panel-header">
                        <h2>Task Management</h2>
                        <button id="addTaskBtn" class="btn btn-primary">+ Add New Task</button>
                    </div>
                    
                    <div class="task-form-container" id="taskFormContainer" style="display: none;">
                        <form id="taskForm" class="modern-form">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="project_id" value="1">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="taskName">Task Name *</label>
                                    <input type="text" id="taskName" name="name" required placeholder="Enter task name">
                                </div>
                                <div class="form-group">
                                    <label for="taskDuration">Duration (days) *</label>
                                    <input type="number" id="taskDuration" name="duration" min="1" value="1" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="taskPriority">Priority</label>
                                    <select id="taskPriority" name="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="taskCost">Estimated Cost ($)</label>
                                    <input type="number" id="taskCost" name="estimated_cost" min="0" step="0.01" placeholder="0.00">
                                </div>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="taskDescription">Description</label>
                                <textarea id="taskDescription" name="description" rows="3" placeholder="Enter task description (optional)"></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Save Task</button>
                                <button type="button" id="cancelTaskForm" class="btn btn-secondary">Cancel</button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="task-filters">
                        <div class="filter-group">
                            <label for="priorityFilter">Filter by Priority:</label>
                            <select id="priorityFilter">
                                <option value="">All Priorities</option>
                                <option value="critical">Critical</option>
                                <option value="high">High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="searchTasks">Search Tasks:</label>
                            <input type="text" id="searchTasks" placeholder="Search by name or description">
                        </div>
                    </div>
                    
                    <div id="tasksTable" class="tasks-table-container">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Duration</th>
                                    <th>Priority</th>
                                    <th>Cost</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="tasksTableBody">
                                <tr>
                                    <td colspan="7" class="no-data">Loading tasks...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dependencies Tab -->
        <div id="dependencies" class="tab-content">
            <div class="dependencies-container">
                <div class="panel">
                    <div class="panel-header">
                        <h2>Task Dependencies</h2>
                        <button id="addDependencyBtn" class="btn btn-primary">+ Add Dependency</button>
                    </div>
                    
                    <div class="dependency-form-container" id="dependencyFormContainer" style="display: none;">
                        <form id="dependencyForm" class="modern-form">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="predTask">Predecessor Task *</label>
                                    <select id="predTask" name="pred_task_id" required>
                                        <option value="">Select predecessor task</option>
                                    </select>
                                </div>
                                <div class="dependency-arrow">→</div>
                                <div class="form-group">
                                    <label for="succTask">Successor Task *</label>
                                    <select id="succTask" name="succ_task_id" required>
                                        <option value="">Select successor task</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="dependencyType">Dependency Type</label>
                                    <select id="dependencyType" name="dependency_type">
                                        <option value="finish_to_start" selected>Finish to Start</option>
                                        <option value="start_to_start">Start to Start</option>
                                        <option value="finish_to_finish">Finish to Finish</option>
                                        <option value="start_to_finish">Start to Finish</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="lagTime">Lag Time (days)</label>
                                    <input type="number" id="lagTime" name="lag_time" value="0" min="0">
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Add Dependency</button>
                                <button type="button" id="cancelDependencyForm" class="btn btn-secondary">Cancel</button>
                            </div>
                        </form>
                    </div>
                    
                    <div id="dependenciesTable" class="dependencies-table-container">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Predecessor</th>
                                    <th>Type</th>
                                    <th>Successor</th>
                                    <th>Lag Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="dependenciesTableBody">
                                <tr>
                                    <td colspan="5" class="no-data">Loading dependencies...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="panel">
                    <h2>Dependency Visualization</h2>
                    <div id="dependencyGraph" class="graph-container">
                        <p class="graph-placeholder">Dependency graph will appear here</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scheduler Tab -->
        <div id="scheduler" class="tab-content">
            <div class="scheduler-container">
                <div class="panel">
                    <h2>Schedule Configuration</h2>
                    <form id="schedulerForm" class="modern-form">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="project_id" value="1">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="numWorkers">Number of Workers</label>
                                <input type="number" id="numWorkers" name="num_workers" min="1" max="<?= MAX_WORKERS ?>" value="<?= DEFAULT_WORKERS ?>">
                                <small>Available workers: 1 - <?= MAX_WORKERS ?></small>
                            </div>
                            <div class="form-group">
                                <label for="algorithm">Scheduling Algorithm</label>
                                <select id="algorithm" name="algorithm">
                                    <option value="critical_path" selected>Critical Path Method</option>
                                    <option value="priority_based">Priority-Based Scheduling</option>
                                    <option value="resource_leveling">Resource Leveling</option>
                                    <option value="shortest_processing_time">Shortest Processing Time</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-large">
                                <span class="btn-text">Run Scheduler</span>
                                <span class="btn-loader" style="display: none;">⏳</span>
                            </button>
                            <button type="button" id="clearSchedule" class="btn btn-outline">Clear Results</button>
                        </div>
                    </form>
                </div>
                
                <div id="scheduleResults" class="panel" style="display: none;">
                    <div class="panel-header">
                        <h2>Schedule Results</h2>
                        <div class="result-actions">
                            <button id="exportScheduleCSV" class="btn btn-outline">📊 Export CSV</button>
                            <button id="exportScheduleJSON" class="btn btn-outline">📄 Export JSON</button>
                        </div>
                    </div>
                    
                    <div class="schedule-metrics">
                        <div class="metric-card">
                            <span class="metric-label">Makespan</span>
                            <span id="makespan" class="metric-value">-</span>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">Total Cost</span>
                            <span id="totalScheduleCost" class="metric-value">-</span>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">Resource Utilization</span>
                            <span id="resourceUtilization" class="metric-value">-</span>
                        </div>
                        <div class="metric-card">
                            <span class="metric-label">Critical Path Tasks</span>
                            <span id="criticalPathCount" class="metric-value">-</span>
                        </div>
                    </div>
                    
                    <div class="tabs-container">
                        <div class="sub-tabs">
                            <button class="sub-tab-btn active" data-subtab="gantt">📊 Gantt Chart</button>
                            <button class="sub-tab-btn" data-subtab="table">📋 Schedule Table</button>
                            <button class="sub-tab-btn" data-subtab="critical">🔥 Critical Path</button>
                        </div>
                        
                        <div id="gantt" class="sub-tab-content active">
                            <div id="ganttChart" class="gantt-container">
                                <div class="gantt-placeholder">Schedule results will appear here</div>
                            </div>
                        </div>
                        
                        <div id="table" class="sub-tab-content">
                            <div id="scheduleTable" class="schedule-table-container">
                                <table class="modern-table">
                                    <thead>
                                        <tr>
                                            <th>Task</th>
                                            <th>Worker</th>
                                            <th>Start</th>
                                            <th>Finish</th>
                                            <th>Duration</th>
                                            <th>Priority</th>
                                            <th>Cost</th>
                                            <th>Critical</th>
                                            <th>Slack</th>
                                        </tr>
                                    </thead>
                                    <tbody id="scheduleTableBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div id="critical" class="sub-tab-content">
                            <div id="criticalPathDetails" class="critical-path-container">
                                <p class="critical-path-placeholder">Critical path analysis will appear here</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analytics Tab -->
        <div id="analytics" class="tab-content">
            <div class="analytics-container">
                <div class="panel">
                    <h2>Project Analytics</h2>
                    <div id="analyticsData" class="analytics-grid">
                        <div class="chart-container">
                            <h3>Task Distribution by Priority</h3>
                            <canvas id="priorityChart"></canvas>
                        </div>
                        <div class="chart-container">
                            <h3>Schedule Performance Over Time</h3>
                            <canvas id="performanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- History Tab -->
        <div id="history" class="tab-content">
            <div class="history-container">
                <div class="panel">
                    <div class="panel-header">
                        <h2>Schedule History</h2>
                        <button id="refreshHistory" class="btn btn-outline">🔄 Refresh</button>
                    </div>
                    
                    <div id="historyTable" class="history-table-container">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Algorithm</th>
                                    <th>Workers</th>
                                    <th>Makespan</th>
                                    <th>Tasks</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                <tr>
                                    <td colspan="6" class="no-data">Loading history...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Modals -->
    <div id="helpModal" class="modal">
        <div class="modal-content">
            <span class="modal-close">&times;</span>
            <h2>Help & Documentation</h2>
            <div class="help-content">
                <h3>Getting Started</h3>
                <p>This advanced task scheduler helps you manage complex projects with dependencies and resource constraints.</p>
                
                <h3>Features</h3>
                <ul>
                    <li><strong>Task Management:</strong> Create, edit, and organize tasks with priorities and costs</li>
                    <li><strong>Dependencies:</strong> Define relationships between tasks with different dependency types</li>
                    <li><strong>Scheduling Algorithms:</strong> Choose from multiple scheduling algorithms</li>
                    <li><strong>Critical Path Analysis:</strong> Identify critical tasks and project bottlenecks</li>
                    <li><strong>Resource Optimization:</strong> Optimize worker allocation and utilization</li>
                    <li><strong>Analytics:</strong> View project metrics and performance analytics</li>
                </ul>
                
                <h3>Scheduling Algorithms</h3>
                <ul>
                    <li><strong>Critical Path Method:</strong> Prioritizes tasks on the critical path</li>
                    <li><strong>Priority-Based:</strong> Schedules high-priority tasks first</li>
                    <li><strong>Resource Leveling:</strong> Balances resource utilization</li>
                    <li><strong>Shortest Processing Time:</strong> Schedules shortest tasks first</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay" style="display: none;">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>Processing...</p>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Scripts -->
    <script src="assets/app.js"></script>
</body>
</html>