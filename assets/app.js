/**
 * Advanced Task Scheduler - Modern JavaScript Application
 * Features: Tab management, API integration, data visualization, and more
 */

class TaskSchedulerApp {
    constructor() {
        this.currentProject = 1;
        this.currentData = null;
        this.scheduleData = null;
        this.isDarkMode = localStorage.getItem('darkMode') === 'true';
        
        // Advanced features initialization
        this.isAutoRefreshEnabled = false;
        this.autoRefreshInterval = null;
        this.notificationHistory = [];
        
        // Inject advanced styles
        this.injectAdvancedStyles();
        
        this.init();
    }
    
    async init() {
        this.setupEventListeners();
        this.setupTheme();
        await this.loadProjects();
        await this.refreshData();
        this.updateDashboard();
        this.showTab('dashboard');
        
        // Initialize advanced features
        this.initializeAdvancedFeatures();
    }
    
    setupEventListeners() {
        // Tab navigation
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.showTab(e.target.dataset.tab);
            });
        });
        
        // Sub-tab navigation
        document.querySelectorAll('.sub-tab-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.showSubTab(e.target.dataset.subtab);
            });
        });
        
        // Header actions
        document.getElementById('themeToggle').addEventListener('click', () => this.toggleTheme());
        document.getElementById('helpBtn').addEventListener('click', () => this.showHelp());
        document.getElementById('settingsBtn').addEventListener('click', () => this.showSettings());
        
        // Dashboard actions
        document.getElementById('newProjectBtn').addEventListener('click', () => this.createProject());
        document.getElementById('quickAddTask').addEventListener('click', () => this.quickAddTask());
        document.getElementById('quickRunScheduler').addEventListener('click', () => this.quickRunScheduler());
        document.getElementById('exportData').addEventListener('click', () => this.exportData());
        document.getElementById('importData').addEventListener('click', () => this.importData());
        
        // Task management
        document.getElementById('addTaskBtn').addEventListener('click', () => this.showTaskForm());
        document.getElementById('taskForm').addEventListener('submit', (e) => this.handleTaskSubmit(e));
        document.getElementById('cancelTaskForm').addEventListener('click', () => this.hideTaskForm());
        
        // Dependency management
        document.getElementById('addDependencyBtn').addEventListener('click', () => this.showDependencyForm());
        document.getElementById('dependencyForm').addEventListener('submit', (e) => this.handleDependencySubmit(e));
        document.getElementById('cancelDependencyForm').addEventListener('click', () => this.hideDependencyForm());
        
        // Scheduler
        document.getElementById('schedulerForm').addEventListener('submit', (e) => this.handleSchedulerSubmit(e));
        document.getElementById('clearSchedule').addEventListener('click', () => this.clearScheduleResults());
        
        // Export actions
        document.getElementById('exportScheduleCSV').addEventListener('click', () => this.exportSchedule('csv'));
        document.getElementById('exportScheduleJSON').addEventListener('click', () => this.exportSchedule('json'));
        
        // Filters
        document.getElementById('priorityFilter').addEventListener('change', () => this.filterTasks());
        document.getElementById('searchTasks').addEventListener('input', () => this.filterTasks());
        
        // Project selector
        document.getElementById('currentProject').addEventListener('change', (e) => {
            this.currentProject = parseInt(e.target.value);
            this.refreshData();
        });
        
        // Modal close
        document.querySelector('.modal-close').addEventListener('click', () => this.hideHelp());
        
        // Close modal when clicking outside
        document.getElementById('helpModal').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) this.hideHelp();
        });
        
        // History refresh
        document.getElementById('refreshHistory').addEventListener('click', () => this.loadScheduleHistory());
    }
    
    setupTheme() {
        if (this.isDarkMode) {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.getElementById('themeToggle').textContent = '☀️';
        }
    }
    
    toggleTheme() {
        this.isDarkMode = !this.isDarkMode;
        localStorage.setItem('darkMode', this.isDarkMode);
        
        if (this.isDarkMode) {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.getElementById('themeToggle').textContent = '☀️';
        } else {
            document.documentElement.removeAttribute('data-theme');
            document.getElementById('themeToggle').textContent = '🌙';
        }
        
        this.showToast('Theme updated', 'success');
    }
    
    showTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected tab
        document.getElementById(tabName).classList.add('active');
        
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        
        // Load tab-specific data
        switch (tabName) {
            case 'analytics':
                this.loadAnalytics();
                break;
            case 'history':
                this.loadScheduleHistory();
                break;
        }
    }
    
    showSubTab(tabName) {
        // Hide all sub-tabs
        document.querySelectorAll('.sub-tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected sub-tab
        document.getElementById(tabName).classList.add('active');
        
        // Update sub-tab buttons
        document.querySelectorAll('.sub-tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-subtab="${tabName}"]`).classList.add('active');
    }
    
    getCSRFToken() {
        // Get CSRF token from any form on the page
        const csrfInput = document.querySelector('input[name="csrf_token"]');
        if (csrfInput) {
            return csrfInput.value;
        }
        
        // Fallback: try to get from meta tag if added
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfMeta) {
            return csrfMeta.content;
        }
        
        console.warn('CSRF token not found');
        return '';
    }
    
    async api(operation, data = null, method = 'GET') {
        try {
            this.showLoading();
            
            const url = new URL('api.php', window.location.origin + window.location.pathname);
            url.searchParams.set('op', operation);
            
            const options = {
                method: method
            };
            
            if (data) {
                if (method === 'GET' && !(data instanceof FormData)) {
                    // For GET requests with plain object data, add as URL parameters
                    if (typeof data === 'object') {
                        Object.keys(data).forEach(key => {
                            url.searchParams.set(key, data[key]);
                        });
                    }
                } else {
                    // For POST requests or FormData, add data to body with CSRF token
                    if (data instanceof FormData) {
                        // Add CSRF token if not already present
                        if (!data.has('csrf_token')) {
                            data.append('csrf_token', this.getCSRFToken());
                        }
                        options.body = data;
                    } else {
                        const formData = new FormData();
                        Object.keys(data).forEach(key => {
                            formData.append(key, data[key]);
                        });
                        // Add CSRF token for POST requests
                        formData.append('csrf_token', this.getCSRFToken());
                        options.body = formData;
                    }
                    options.method = 'POST';
                }
            }
            
            const response = await fetch(url, options);
            const result = await response.json();
            
            if (!result.success && result.error) {
                throw new Error(result.error);
            }
            
            return result;
        } catch (error) {
            console.error('API Error:', error);
            this.showToast(error.message || 'An error occurred', 'error');
            throw error;
        } finally {
            this.hideLoading();
        }
    }
    
    async loadProjects() {
        try {
            const result = await this.api('projects', null, 'GET');
            const select = document.getElementById('currentProject');
            select.innerHTML = '';
            
            result.projects.forEach(project => {
                const option = document.createElement('option');
                option.value = project.id;
                option.textContent = project.name;
                option.selected = project.id == this.currentProject;
                select.appendChild(option);
            });
        } catch (error) {
            console.error('Error loading projects:', error);
        }
    }
    
    async refreshData() {
        try {
            const result = await this.api('list', {project_id: this.currentProject}, 'GET');
            this.currentData = result;
            
            this.renderTasksTable();
            this.renderDependenciesTable();
            this.updateTaskSelectors();
            this.updateDashboard();
        } catch (error) {
            console.error('Error refreshing data:', error);
        }
    }
    
    updateDashboard() {
        if (!this.currentData) return;
        
        const tasks = this.currentData.tasks || [];
        const dependencies = this.currentData.dependencies || [];
        
        // Update stats
        document.getElementById('totalTasks').textContent = tasks.length;
        document.getElementById('totalDependencies').textContent = dependencies.length;
        document.getElementById('totalDuration').textContent = tasks.reduce((sum, task) => sum + task.duration, 0);
        document.getElementById('totalCost').textContent = '$' + tasks.reduce((sum, task) => sum + (task.estimated_cost || 0), 0).toFixed(2);
    }
    
    renderTasksTable() {
        const tbody = document.getElementById('tasksTableBody');
        const tasks = this.currentData?.tasks || [];
        
        if (tasks.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="no-data">No tasks found</td></tr>';
            return;
        }
        
        tbody.innerHTML = tasks.map(task => `
            <tr>
                <td>${task.id}</td>
                <td><strong>${this.escapeHtml(task.name)}</strong></td>
                <td>${task.duration} days</td>
                <td><span class="priority-badge priority-${task.priority}">${task.priority}</span></td>
                <td>$${(task.estimated_cost || 0).toFixed(2)}</td>
                <td>${task.status}</td>
                <td>
                    <button class="action-btn edit" onclick="app.editTask(${task.id})" title="Edit Task">✏️</button>
                    <button class="action-btn delete" onclick="app.deleteTask(${task.id})" title="Delete Task">🗑️</button>
                </td>
            </tr>
        `).join('');
    }
    
    renderDependenciesTable() {
        const tbody = document.getElementById('dependenciesTableBody');
        const dependencies = this.currentData?.dependencies || [];
        const tasks = this.currentData?.tasks || [];
        
        if (dependencies.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="no-data">No dependencies found</td></tr>';
            return;
        }
        
        const taskMap = {};
        tasks.forEach(task => taskMap[task.id] = task.name);
        
        tbody.innerHTML = dependencies.map(dep => `
            <tr>
                <td><strong>${this.escapeHtml(taskMap[dep.pred] || 'Unknown')}</strong></td>
                <td>${dep.type.replace('_', ' ')}</td>
                <td><strong>${this.escapeHtml(taskMap[dep.succ] || 'Unknown')}</strong></td>
                <td>${dep.lag} days</td>
                <td>
                    <button class="action-btn delete" onclick="app.deleteDependency(${dep.pred}, ${dep.succ})" title="Delete Dependency">🗑️</button>
                </td>
            </tr>
        `).join('');
    }
    
    updateTaskSelectors() {
        const tasks = this.currentData?.tasks || [];
        const predSelect = document.getElementById('predTask');
        const succSelect = document.getElementById('succTask');
        
        [predSelect, succSelect].forEach(select => {
            select.innerHTML = '<option value="">Select task</option>';
            
            tasks.forEach(task => {
                const option = document.createElement('option');
                option.value = task.id;
                option.textContent = `${task.name} (${task.duration}d)`;
                select.appendChild(option);
            });
        });
    }
    
    showTaskForm(task = null) {
        const container = document.getElementById('taskFormContainer');
        const form = document.getElementById('taskForm');
        
        if (task) {
            // Edit mode
            form.elements.name.value = task.name;
            form.elements.description.value = task.description || '';
            form.elements.duration.value = task.duration;
            form.elements.priority.value = task.priority;
            form.elements.estimated_cost.value = task.estimated_cost || '';
            form.dataset.taskId = task.id;
        } else {
            // Add mode
            form.reset();
            delete form.dataset.taskId;
        }
        
        container.style.display = 'block';
        form.elements.name.focus();
    }
    
    hideTaskForm() {
        document.getElementById('taskFormContainer').style.display = 'none';
        document.getElementById('taskForm').reset();
    }
    
    async handleTaskSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        
        // Validate form data
        const validation = this.validateTaskForm(formData);
        if (!validation.valid) {
            this.showToast('Validation Error: ' + validation.message, 'error');
            return;
        }
        
        try {
            if (form.dataset.taskId) {
                // Update existing task
                formData.append('task_id', form.dataset.taskId);
                await this.api('update_task', formData, 'POST');
                this.showToast('Task updated successfully', 'success');
            } else {
                // Create new task
                await this.api('add_task', formData, 'POST');
                this.showToast('Task added successfully', 'success');
            }
            
            this.hideTaskForm();
            await this.refreshData();
        } catch (error) {
            console.error('Error saving task:', error);
            this.showToast('Error saving task: ' + error.message, 'error');
        }
    }
    
    validateTaskForm(formData) {
        const name = formData.get('name')?.trim();
        const duration = formData.get('duration');
        const estimatedCost = formData.get('estimated_cost');
        
        if (!name || name.length === 0) {
            return { valid: false, message: 'Task name is required' };
        }
        
        if (name.length > 255) {
            return { valid: false, message: 'Task name must be less than 255 characters' };
        }
        
        if (!duration || duration < 1 || duration > 365) {
            return { valid: false, message: 'Duration must be between 1 and 365 days' };
        }
        
        if (estimatedCost && (estimatedCost < 0 || estimatedCost > 1000000)) {
            return { valid: false, message: 'Estimated cost must be between 0 and 1,000,000' };
        }
        
        return { valid: true };
    }
    
    async editTask(taskId) {
        const task = this.currentData?.tasks.find(t => t.id === taskId);
        if (task) {
            this.showTab('tasks');
            this.showTaskForm(task);
        }
    }
    
    async deleteTask(taskId) {
        if (!confirm('Are you sure you want to delete this task? All related dependencies will also be removed.')) {
            return;
        }
        
        try {
            await this.api('delete_task', {task_id: taskId}, 'POST');
            this.showToast('Task deleted successfully', 'success');
            await this.refreshData();
        } catch (error) {
            console.error('Error deleting task:', error);
        }
    }
    
    showDependencyForm() {
        document.getElementById('dependencyFormContainer').style.display = 'block';
        document.getElementById('predTask').focus();
    }
    
    hideDependencyForm() {
        document.getElementById('dependencyFormContainer').style.display = 'none';
        document.getElementById('dependencyForm').reset();
    }
    
    async handleDependencySubmit(e) {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        // Validate dependency form
        const validation = this.validateDependencyForm(formData);
        if (!validation.valid) {
            this.showToast('Validation Error: ' + validation.message, 'error');
            return;
        }
        
        try {
            await this.api('add_dependency', formData, 'POST');
            this.showToast('Dependency added successfully', 'success');
            this.hideDependencyForm();
            await this.refreshData();
        } catch (error) {
            console.error('Error adding dependency:', error);
            this.showToast('Error adding dependency: ' + error.message, 'error');
        }
    }
    
    validateDependencyForm(formData) {
        const predTaskId = formData.get('pred_task_id');
        const succTaskId = formData.get('succ_task_id');
        const lagTime = formData.get('lag_time');
        
        if (!predTaskId || predTaskId === '0') {
            return { valid: false, message: 'Predecessor task is required' };
        }
        
        if (!succTaskId || succTaskId === '0') {
            return { valid: false, message: 'Successor task is required' };
        }
        
        if (predTaskId === succTaskId) {
            return { valid: false, message: 'A task cannot depend on itself' };
        }
        
        if (lagTime && (lagTime < -365 || lagTime > 365)) {
            return { valid: false, message: 'Lag time must be between -365 and 365 days' };
        }
        
        // Check if dependency would create a cycle (basic check)
        if (this.wouldCreateCycle(predTaskId, succTaskId)) {
            return { valid: false, message: 'This dependency would create a cycle' };
        }
        
        return { valid: true };
    }
    
    wouldCreateCycle(predTaskId, succTaskId) {
        // Simple cycle detection - check if succTaskId is already a predecessor of predTaskId
        const dependencies = this.currentData?.dependencies || [];
        
        const findPath = (from, to, visited = new Set()) => {
            if (visited.has(from)) return false;
            if (from === to) return true;
            
            visited.add(from);
            
            const directSuccessors = dependencies
                .filter(dep => dep.pred === parseInt(from))
                .map(dep => dep.succ.toString());
            
            return directSuccessors.some(successor => findPath(successor, to, new Set(visited)));
        };
        
        return findPath(succTaskId, predTaskId);
    }
    
    async deleteDependency(predId, succId) {
        if (!confirm('Are you sure you want to remove this dependency?')) {
            return;
        }
        
        try {
            await this.api('delete_dependency', {pred_task_id: predId, succ_task_id: succId}, 'POST');
            this.showToast('Dependency removed successfully', 'success');
            await this.refreshData();
        } catch (error) {
            console.error('Error deleting dependency:', error);
        }
    }
    
    async handleSchedulerSubmit(e) {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        try {
            console.log('Submitting scheduler request...');
            const result = await this.api('run_schedule', formData, 'POST');
            
            console.log('Scheduler API result:', result);
            
            if (result.success) {
                this.scheduleData = result;
                this.renderScheduleResults(result);
                this.showNotification('Schedule generated successfully', 'success');
            } else {
                console.error('Scheduler failed:', result.error);
                this.showNotification('Failed to generate schedule: ' + (result.error || 'Unknown error'), 'error');
            }
        } catch (error) {
            console.error('Error running scheduler:', error);
            this.showNotification('Failed to generate schedule: ' + error.message, 'error');
        }
    }
    
    renderScheduleResults(result) {
        const container = document.getElementById('scheduleResults');
        container.style.display = 'block';
        
        // Validate result data
        if (!result || !result.schedule || !Array.isArray(result.schedule)) {
            console.error('Invalid schedule result:', result);
            container.innerHTML = '<div class="alert alert-error">Invalid schedule data received</div>';
            return;
        }
        
        console.log('Schedule result:', result); // Debug log
        
        // Update metrics with proper error handling
        const makespanEl = document.getElementById('makespan');
        const totalCostEl = document.getElementById('totalScheduleCost');
        const resourceUtilEl = document.getElementById('resourceUtilization');
        const criticalPathEl = document.getElementById('criticalPathCount');
        
        if (makespanEl) makespanEl.textContent = `${result.makespan || 0} days`;
        if (totalCostEl) totalCostEl.textContent = `$${(result.totalCost || 0).toFixed(2)}`;
        if (resourceUtilEl) resourceUtilEl.textContent = `${(result.resourceUtilization || 0).toFixed(1)}%`;
        if (criticalPathEl) criticalPathEl.textContent = result.cmp?.criticalPath?.length || 0;
        
        // Render schedule table
        this.renderScheduleTable(result.schedule);
        
        // Render Gantt chart
        this.renderGanttChart(result.schedule, result.makespan);
        
        // Render critical path
        if (result.cmp) {
            this.renderCriticalPath(result.cmp);
        }
    }
    
    renderScheduleTable(schedule) {
        const tbody = document.getElementById('scheduleTableBody');
        
        if (!tbody) {
            console.error('Schedule table body not found');
            return;
        }
        
        if (!schedule || !Array.isArray(schedule) || schedule.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center">No schedule data available</td></tr>';
            return;
        }
        
        console.log('Rendering schedule table with data:', schedule);
        
        tbody.innerHTML = schedule.map(task => `
            <tr${task.critical ? ' class="critical-task"' : ''}>
                <td><strong>${this.escapeHtml(task.task_name || task.name || 'Unknown Task')}</strong></td>
                <td>Worker ${task.worker || 'N/A'}</td>
                <td>${task.start || 0}</td>
                <td>${task.finish || 0}</td>
                <td>${task.duration || 0} days</td>
                <td><span class="priority-badge priority-${task.priority || 'medium'}">${task.priority || 'medium'}</span></td>
                <td>$${(task.cost || 0).toFixed(2)}</td>
                <td>${task.critical ? '🔥 Yes' : 'No'}</td>
                <td>${task.slack || 0} days</td>
            </tr>
        `).join('');
    }
    
    renderGanttChart(scheduleData, maxTime = null) {
        const container = document.getElementById('ganttChart');
        
        if (!container) {
            console.error('Gantt chart container not found');
            return;
        }
        
        // Handle both direct array and object with schedule property
        const tasks = Array.isArray(scheduleData) ? scheduleData : (scheduleData?.schedule || []);
        
        console.log('Rendering Gantt chart with tasks:', tasks);
        
        if (!tasks || tasks.length === 0) {
            container.innerHTML = '<div class="no-data">No schedule data to display</div>';
            return;
        }
        
        // Calculate max time if not provided
        const calculatedMaxTime = maxTime || Math.max(...tasks.map(task => task.finish || 0));
        const timeScale = this.generateTimeScale(calculatedMaxTime);
        
        container.innerHTML = `
            <div class="gantt-container">
                <div class="gantt-header">
                    <div class="gantt-labels">
                        <div class="gantt-label-header">Task Name</div>
                        <div class="gantt-label-header">Worker</div>
                        <div class="gantt-label-header">Duration</div>
                    </div>
                    <div class="gantt-timeline-header">
                        <div class="gantt-time-scale">${timeScale}</div>
                    </div>
                </div>
                <div class="gantt-body">
                    ${tasks.map(task => this.renderGanttTask(task, calculatedMaxTime)).join('')}
                </div>
                <div class="gantt-legend">
                    <div class="legend-item">
                        <span class="legend-color critical-task"></span> Critical Path
                    </div>
                    <div class="legend-item">
                        <span class="legend-color normal-task"></span> Normal Task
                    </div>
                    <div class="legend-item">
                        <span class="legend-color" style="background: var(--warning-color);"></span> High Priority
                    </div>
                </div>
            </div>
        `;
    }
    
    renderGanttTask(task, maxTime) {
        // Ensure we have valid data
        const start = task.start || 0;
        const duration = task.duration || 0;
        const finish = task.finish || (start + duration);
        const taskName = task.task_name || task.name || 'Unknown Task';
        const worker = task.worker || 'N/A';
        const cost = task.cost || 0;
        
        const startPercent = maxTime > 0 ? (start / maxTime) * 100 : 0;
        const widthPercent = maxTime > 0 ? (duration / maxTime) * 100 : 0;
        const taskClass = task.critical ? 'critical-task' : 'normal-task';
        const priorityClass = task.priority === 'high' || task.priority === 'critical' ? 'high-priority' : '';
        
        return `
            <div class="gantt-row">
                <div class="gantt-labels">
                    <div class="gantt-task-name" title="${taskName}">
                        ${this.escapeHtml(taskName)}
                    </div>
                    <div class="gantt-worker">Worker ${worker}</div>
                    <div class="gantt-duration">${duration}d</div>
                </div>
                <div class="gantt-timeline">
                    <div class="gantt-bar ${taskClass} ${priorityClass}" 
                         style="left: ${startPercent}%; width: ${widthPercent}%;"
                         title="Start: ${start}, Finish: ${finish}, Cost: $${cost.toFixed(2)}">
                        <span class="gantt-bar-label">${taskName}</span>
                        ${task.critical ? '<span class="critical-indicator">⭐</span>' : ''}
                    </div>
                </div>
            </div>
        `;
    }
    
    generateTimeScale(maxTime) {
        const timeUnits = [];
        const step = Math.max(1, Math.ceil(maxTime / 20)); // Show ~20 time markers
        
        for (let i = 0; i <= maxTime; i += step) {
            const percent = (i / maxTime) * 100;
            timeUnits.push(`
                <div class="time-marker" style="left: ${percent}%;">
                    <div class="time-label">Day ${i}</div>
                    <div class="time-line"></div>
                </div>
            `);
        }
        
        return timeUnits.join('');
    }
    
    getTaskClass(task) {
        if (task.critical) return 'critical';
        switch (task.priority) {
            case 'critical': return 'critical';
            case 'high': return 'high-priority';
            case 'medium': return 'medium-priority';
            case 'low': return 'low-priority';
            default: return 'medium-priority';
        }
    }
    
    renderCriticalPath(cmp) {
        const container = document.getElementById('criticalPathDetails');
        
        if (!container) {
            console.error('Critical path container not found');
            return;
        }
        
        if (!cmp || !cmp.criticalPath) {
            container.innerHTML = '<div class="no-data">No critical path data available</div>';
            return;
        }
        
        console.log('Rendering critical path with data:', cmp);
        
        const tasks = this.currentData?.tasks || [];
        const taskMap = {};
        tasks.forEach(task => taskMap[task.id] = task);
        
        const criticalTasks = cmp.criticalPath.map(id => taskMap[id]).filter(Boolean);
        
        container.innerHTML = `
            <div class="critical-path-info">
                <h3>Critical Path Analysis</h3>
                <p><strong>Project Duration:</strong> ${cmp.projectDuration || 'N/A'} days</p>
                <p><strong>Critical Tasks:</strong> ${criticalTasks.length}</p>
                
                <h4>Critical Path Tasks:</h4>
                <div class="critical-tasks-list">
                    ${criticalTasks.length > 0 ? criticalTasks.map(task => `
                        <div class="critical-task-item">
                            <strong>${this.escapeHtml(task.name || 'Unknown Task')}</strong>
                            <span>Duration: ${task.duration || 0} days</span>
                        </div>
                    `).join('') : '<div class="no-data">No critical tasks found</div>'}
                </div>
                
                <div class="path-metrics">
                    <h4>Path Metrics:</h4>
                    <p>Any delay in critical path tasks will delay the entire project.</p>
                    <p>Focus on these tasks for project acceleration.</p>
                </div>
            </div>
        `;
    }
    
    clearScheduleResults() {
        document.getElementById('scheduleResults').style.display = 'none';
        this.scheduleData = null;
    }
    
    filterTasks() {
        const priority = document.getElementById('priorityFilter').value;
        const search = document.getElementById('searchTasks').value.toLowerCase();
        const rows = document.querySelectorAll('#tasksTableBody tr');
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 2) return; // Skip empty/header rows
            
            const taskName = cells[1].textContent.toLowerCase();
            const taskPriority = cells[3].textContent.toLowerCase();
            
            const matchesPriority = !priority || taskPriority.includes(priority);
            const matchesSearch = !search || taskName.includes(search);
            
            row.style.display = matchesPriority && matchesSearch ? '' : 'none';
        });
    }

    // Real-time monitoring system
    startAutoRefresh() {
        // Auto-refresh every 30 seconds
        this.autoRefreshInterval = setInterval(() => {
            if (this.isAutoRefreshEnabled) {
                this.loadTasks();
                this.updateTaskStatuses();
                this.loadAnalytics();
            }
        }, 30000);
    }

    stopAutoRefresh() {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
            this.autoRefreshInterval = null;
        }
    }

    toggleAutoRefresh() {
        this.isAutoRefreshEnabled = !this.isAutoRefreshEnabled;
        const button = document.getElementById('autoRefreshBtn');
        
        if (this.isAutoRefreshEnabled) {
            button.textContent = 'Auto-Refresh: ON';
            button.classList.add('active');
            this.showNotification('Auto-refresh enabled (30s intervals)', 'success');
        } else {
            button.textContent = 'Auto-Refresh: OFF';
            button.classList.remove('active');
            this.showNotification('Auto-refresh disabled', 'info');
        }
    }

    async updateTaskStatuses() {
        try {
            const response = await fetch('api.php?action=tasks');
            const data = await response.json();
            
            if (data.success) {
                // Update task statuses in real-time
                data.tasks.forEach(task => {
                    const row = document.querySelector(`tr[data-task-id="${task.id}"]`);
                    if (row) {
                        const statusCell = row.cells[4];
                        const progressCell = row.cells[5];
                        
                        if (statusCell) statusCell.textContent = task.status;
                        if (progressCell) progressCell.textContent = task.progress + '%';
                        
                        // Add visual indicators for status changes
                        row.classList.remove('status-updated');
                        setTimeout(() => row.classList.add('status-updated'), 10);
                    }
                });
            }
        } catch (error) {
            console.error('Status update failed:', error);
        }
    }

    // Task execution monitoring
    async monitorTaskExecution(taskId) {
        try {
            const response = await fetch(`api.php?action=monitor&task_id=${taskId}`);
            const data = await response.json();
            
            if (data.success) {
                return {
                    status: data.status,
                    progress: data.progress,
                    startTime: data.start_time,
                    estimatedCompletion: data.estimated_completion,
                    cpuUsage: data.cpu_usage || 0,
                    memoryUsage: data.memory_usage || 0
                };
            }
        } catch (error) {
            console.error('Task monitoring failed:', error);
            return null;
        }
    }

    // Show detailed task monitor
    async showTaskMonitor(taskId) {
        const task = await this.monitorTaskExecution(taskId);
        if (!task) return;

        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content task-monitor">
                <span class="close">&times;</span>
                <h2>Task Monitor - ID: ${taskId}</h2>
                <div class="monitor-grid">
                    <div class="monitor-card">
                        <h3>Status</h3>
                        <div class="status-indicator ${task.status.toLowerCase()}">${task.status}</div>
                    </div>
                    <div class="monitor-card">
                        <h3>Progress</h3>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${task.progress}%"></div>
                        </div>
                        <span>${task.progress}%</span>
                    </div>
                    <div class="monitor-card">
                        <h3>System Resources</h3>
                        <div class="resource-info">
                            <div>CPU: ${task.cpuUsage}%</div>
                            <div>Memory: ${task.memoryUsage}MB</div>
                        </div>
                    </div>
                    <div class="monitor-card">
                        <h3>Timeline</h3>
                        <div class="timeline-info">
                            <div>Started: ${task.startTime || 'Not started'}</div>
                            <div>ETA: ${task.estimatedCompletion || 'Unknown'}</div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        modal.style.display = 'block';

        modal.querySelector('.close').onclick = () => {
            document.body.removeChild(modal);
        };

        // Update monitor every 5 seconds
        const monitorInterval = setInterval(async () => {
            const updatedTask = await this.monitorTaskExecution(taskId);
            if (updatedTask) {
                modal.querySelector('.status-indicator').textContent = updatedTask.status;
                modal.querySelector('.progress-fill').style.width = updatedTask.progress + '%';
                modal.querySelector('.progress-bar + span').textContent = updatedTask.progress + '%';
            }
        }, 5000);

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                clearInterval(monitorInterval);
                document.body.removeChild(modal);
            }
        });
    }
    
    async loadScheduleHistory() {
        try {
            const result = await this.api('schedule_history', {project_id: this.currentProject}, 'GET');
            const tbody = document.getElementById('historyTableBody');
            
            if (result.history.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="no-data">No schedule history found</td></tr>';
                return;
            }
            
            tbody.innerHTML = result.history.map(record => `
                <tr>
                    <td>${new Date(record.created_at).toLocaleString()}</td>
                    <td>${record.algorithm_used.replace('_', ' ')}</td>
                    <td>${record.num_workers}</td>
                    <td>${record.makespan} days</td>
                    <td>${record.schedule_data.length} tasks</td>
                    <td>
                        <button class="action-btn" onclick="app.viewHistoryDetails(${record.id})" title="View Details">👁️</button>
                        <button class="action-btn" onclick="app.exportHistorySchedule(${record.id})" title="Export">📤</button>
                    </td>
                </tr>
            `).join('');
        } catch (error) {
            console.error('Error loading schedule history:', error);
        }
    }
    
    async loadAnalytics() {
        try {
            console.log('Loading analytics for project:', this.currentProject);
            const result = await this.api('analytics', {project_id: this.currentProject}, 'GET');
            
            console.log('Analytics API response:', result);
            
            if (result.success && result.analytics) {
                this.renderAnalyticsCharts(result.analytics);
                this.showNotification('Analytics loaded successfully', 'success');
            } else {
                console.warn('No analytics data available:', result);
                this.renderNoAnalyticsData();
                this.showNotification('No analytics data available', 'warning');
            }
        } catch (error) {
            console.error('Error loading analytics:', error);
            this.renderNoAnalyticsData();
            this.showNotification('Failed to load analytics: ' + error.message, 'error');
        }
    }
    
    renderAnalyticsCharts(analytics) {
        const analyticsContent = document.getElementById('analyticsContent');
        if (!analyticsContent) return;
        
        analyticsContent.innerHTML = `
            <div class="analytics-grid">
                <div class="analytics-card">
                    <h4>📊 Task Distribution</h4>
                    <div id="priorityChart" class="chart-container"></div>
                </div>
                
                <div class="analytics-card">
                    <h4>⏱️ Performance Metrics</h4>
                    <div id="performanceChart" class="chart-container"></div>
                </div>
                
                <div class="analytics-card">
                    <h4>💰 Cost Analysis</h4>
                    <div class="cost-metrics">
                        <div class="metric-item">
                            <span class="metric-label">Total Estimated Cost:</span>
                            <span class="metric-value">$${this.calculateTotalCost()}</span>
                        </div>
                        <div class="metric-item">
                            <span class="metric-label">Average Task Cost:</span>
                            <span class="metric-value">$${this.calculateAverageCost()}</span>
                        </div>
                    </div>
                </div>
                
                <div class="analytics-card">
                    <h4>📈 Project Timeline</h4>
                    <div id="timelineChart" class="chart-container"></div>
                </div>
            </div>
        `;
        
        // Render priority distribution chart
        this.renderPriorityChart(analytics.task_statistics);
        
        // Render performance metrics
        this.renderPerformanceChart(analytics.performance_statistics);
        
        // Render timeline
        this.renderTimelineChart();
    }
    
    renderPriorityChart(taskStats) {
        const container = document.getElementById('priorityChart');
        if (!container || !taskStats) return;
        
        const priorityData = taskStats.reduce((acc, stat) => {
            acc[stat.priority] = stat.count_by_priority;
            return acc;
        }, {});
        
        const colors = {
            low: '#28a745',
            medium: '#ffc107', 
            high: '#fd7e14',
            critical: '#dc3545'
        };
        
        const total = Object.values(priorityData).reduce((sum, count) => sum + parseInt(count), 0);
        
        container.innerHTML = Object.entries(priorityData)
            .map(([priority, count]) => {
                const percentage = total > 0 ? ((count / total) * 100).toFixed(1) : 0;
                return `
                    <div class="priority-bar">
                        <div class="priority-info">
                            <span class="priority-label" style="color: ${colors[priority]}">${priority}</span>
                            <span class="priority-count">${count} (${percentage}%)</span>
                        </div>
                        <div class="priority-progress">
                            <div class="priority-fill" style="width: ${percentage}%; background: ${colors[priority]}"></div>
                        </div>
                    </div>
                `;
            }).join('');
    }
    
    renderPerformanceChart(performanceStats) {
        const container = document.getElementById('performanceChart');
        if (!container || !performanceStats || performanceStats.length === 0) {
            container.innerHTML = '<p>No performance data available</p>';
            return;
        }
        
        container.innerHTML = performanceStats
            .slice(0, 10) // Show last 10 runs
            .map(stat => `
                <div class="performance-item">
                    <div class="performance-header">
                        <strong>${stat.algorithm_used}</strong>
                        <span class="performance-date">${new Date(stat.run_date).toLocaleDateString()}</span>
                    </div>
                    <div class="performance-metrics">
                        <span>Avg Makespan: ${parseFloat(stat.avg_makespan).toFixed(1)}</span>
                        <span>Avg Workers: ${parseFloat(stat.avg_workers).toFixed(1)}</span>
                        <span>Runs: ${stat.run_count}</span>
                    </div>
                </div>
            `).join('');
    }
    
    renderTimelineChart() {
        const container = document.getElementById('timelineChart');
        if (!container) return;
        
        if (this.scheduleData && this.scheduleData.schedule) {
            const schedule = this.scheduleData.schedule;
            const maxFinish = Math.max(...schedule.map(task => task.finish));
            
            container.innerHTML = schedule
                .sort((a, b) => a.start - b.start)
                .slice(0, 10) // Show first 10 tasks
                .map(task => {
                    const width = ((task.finish - task.start) / maxFinish) * 100;
                    const left = (task.start / maxFinish) * 100;
                    
                    return `
                        <div class="timeline-item">
                            <div class="timeline-label">${task.task_name}</div>
                            <div class="timeline-bar-container">
                                <div class="timeline-bar ${task.critical ? 'critical-task' : ''}" 
                                     style="width: ${width}%; left: ${left}%;">
                                    <span class="timeline-duration">${task.duration}d</span>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
        } else {
            container.innerHTML = '<p>Run a schedule to see timeline data</p>';
        }
    }
    
    renderNoAnalyticsData() {
        const analyticsContent = document.getElementById('analyticsContent');
        if (!analyticsContent) return;
        
        analyticsContent.innerHTML = `
            <div class="no-data">
                <h3>📊 No Analytics Data</h3>
                <p>Add some tasks and run the scheduler to see analytics.</p>
                <button class="btn" onclick="app.showTab('tasks')">Add Tasks</button>
                <button class="btn" onclick="app.showTab('scheduler')">Run Scheduler</button>
            </div>
        `;
    }
    
    calculateTotalCost() {
        if (!this.currentData || !this.currentData.tasks) return 0;
        return this.currentData.tasks
            .reduce((total, task) => total + (parseFloat(task.estimated_cost) || 0), 0)
            .toFixed(2);
    }
    
    calculateAverageCost() {
        if (!this.currentData || !this.currentData.tasks || this.currentData.tasks.length === 0) return 0;
        const total = this.calculateTotalCost();
        return (parseFloat(total) / this.currentData.tasks.length).toFixed(2);
    }
    
    async exportSchedule(format) {
        if (!this.scheduleData) {
            this.showToast('No schedule data to export', 'warning');
            return;
        }
        
        try {
            if (format === 'csv') {
                this.downloadCSV(this.scheduleData.schedule, 'schedule.csv');
            } else if (format === 'json') {
                this.downloadJSON(this.scheduleData, 'schedule.json');
            }
            
            this.showToast(`Schedule exported as ${format.toUpperCase()}`, 'success');
        } catch (error) {
            console.error('Export error:', error);
        }
    }
    
    downloadCSV(data, filename) {
        const headers = ['Task ID', 'Task Name', 'Worker', 'Start', 'Finish', 'Duration', 'Priority', 'Cost', 'Critical', 'Slack'];
        const csvContent = [
            headers.join(','),
            ...data.map(row => [
                row.task_id,
                `"${row.task_name}"`,
                row.worker,
                row.start,
                row.finish,
                row.duration,
                row.priority,
                row.cost,
                row.critical ? 'Yes' : 'No',
                row.slack
            ].join(','))
        ].join('\n');
        
        this.downloadFile(csvContent, filename, 'text/csv');
    }
    
    downloadJSON(data, filename) {
        const jsonContent = JSON.stringify(data, null, 2);
        this.downloadFile(jsonContent, filename, 'application/json');
    }
    
    downloadFile(content, filename, mimeType) {
        const blob = new Blob([content], { type: mimeType });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    
    // Quick actions
    quickAddTask() {
        this.showTab('tasks');
        this.showTaskForm();
    }
    
    quickRunScheduler() {
        this.showTab('scheduler');
        document.getElementById('numWorkers').focus();
    }
    
    async createProject() {
        const name = prompt('Enter project name:');
        if (!name) return;
        
        const description = prompt('Enter project description (optional):') || '';
        
        try {
            await this.api('projects', {name, description}, 'POST');
            this.showToast('Project created successfully', 'success');
            await this.loadProjects();
        } catch (error) {
            console.error('Error creating project:', error);
        }
    }
    
    exportData() {
        if (this.currentData) {
            this.downloadJSON(this.currentData, `project_${this.currentProject}_data.json`);
            this.showToast('Project data exported', 'success');
        }
    }
    
    importData() {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = '.json,.csv';
        input.style.display = 'none';
        
        input.addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;
            
            try {
                const text = await file.text();
                let data;
                
                if (file.name.endsWith('.json')) {
                    data = JSON.parse(text);
                    await this.importJSONData(data);
                } else if (file.name.endsWith('.csv')) {
                    data = this.parseCSV(text);
                    await this.importCSVData(data);
                } else {
                    throw new Error('Unsupported file format. Please use JSON or CSV.');
                }
                
                this.showToast('Data imported successfully', 'success');
                await this.refreshData();
            } catch (error) {
                console.error('Import error:', error);
                this.showToast('Import failed: ' + error.message, 'error');
            }
        });
        
        document.body.appendChild(input);
        input.click();
        document.body.removeChild(input);
    }
    
    async importJSONData(data) {
        if (data.tasks && Array.isArray(data.tasks)) {
            for (const task of data.tasks) {
                const formData = new FormData();
                formData.append('csrf_token', this.getCSRFToken());
                formData.append('project_id', this.currentProject);
                formData.append('name', task.name || 'Imported Task');
                formData.append('description', task.description || '');
                formData.append('duration', task.duration || 1);
                formData.append('priority', task.priority || 'medium');
                formData.append('estimated_cost', task.estimated_cost || 0);
                
                await this.api('add_task', formData, 'POST');
            }
        }
        
        if (data.dependencies && Array.isArray(data.dependencies)) {
            for (const dep of data.dependencies) {
                const formData = new FormData();
                formData.append('csrf_token', this.getCSRFToken());
                formData.append('pred_task_id', dep.pred_task_id);
                formData.append('succ_task_id', dep.succ_task_id);
                formData.append('dependency_type', dep.dependency_type || 'finish_to_start');
                formData.append('lag_time', dep.lag_time || 0);
                
                try {
                    await this.api('add_dependency', formData, 'POST');
                } catch (error) {
                    // Ignore duplicate dependency errors
                    if (!error.message.includes('already exists')) {
                        throw error;
                    }
                }
            }
        }
    }
    
    async importCSVData(data) {
        if (data.length === 0) return;
        
        const headers = data[0];
        const rows = data.slice(1);
        
        // Check if it's a tasks CSV
        if (headers.includes('name') && headers.includes('duration')) {
            for (const row of rows) {
                const task = {};
                headers.forEach((header, index) => {
                    task[header] = row[index];
                });
                
                const formData = new FormData();
                formData.append('csrf_token', this.getCSRFToken());
                formData.append('project_id', this.currentProject);
                formData.append('name', task.name || 'Imported Task');
                formData.append('description', task.description || '');
                formData.append('duration', task.duration || 1);
                formData.append('priority', task.priority || 'medium');
                formData.append('estimated_cost', task.estimated_cost || task.cost || 0);
                
                await this.api('add_task', formData, 'POST');
            }
        }
    }
    
    parseCSV(text) {
        const lines = text.split('\n').filter(line => line.trim());
        return lines.map(line => {
            const result = [];
            let current = '';
            let inQuotes = false;
            
            for (let i = 0; i < line.length; i++) {
                const char = line[i];
                
                if (char === '"') {
                    inQuotes = !inQuotes;
                } else if (char === ',' && !inQuotes) {
                    result.push(current.trim());
                    current = '';
                } else {
                    current += char;
                }
            }
            
            result.push(current.trim());
            return result;
        });
    }
    
    // UI helpers
    showLoading() {
        document.getElementById('loadingOverlay').style.display = 'flex';
    }
    
    hideLoading() {
        document.getElementById('loadingOverlay').style.display = 'none';
    }
    
    showToast(message, type = 'info', duration = 3000) {
        // Legacy method - redirect to new notification system
        this.showNotification(message, type, duration);
    }

    showNotification(message, type = 'info', duration = 3000) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        // Create notification with icon and close button
        notification.innerHTML = `
            <div class="notification-icon">${this.getNotificationIcon(type)}</div>
            <div class="notification-content">
                <div class="notification-message">${message}</div>
                <div class="notification-time">${new Date().toLocaleTimeString()}</div>
            </div>
            <button class="notification-close">&times;</button>
        `;
        
        const container = document.getElementById('notificationContainer') || (() => {
            const container = document.createElement('div');
            container.id = 'notificationContainer';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 350px;
            `;
            document.body.appendChild(container);
            return container;
        })();
        
        container.appendChild(notification);
        
        // Close button functionality
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.onclick = () => {
            this.removeNotification(notification);
        };
        
        // Auto remove based on type
        const autoRemoveDuration = type === 'error' ? 5000 : duration;
        setTimeout(() => {
            this.removeNotification(notification);
        }, autoRemoveDuration);
        
        // Add to notification history
        this.addToNotificationHistory(message, type);
        
        // Slide in animation
        setTimeout(() => notification.classList.add('show'), 10);
    }

    getNotificationIcon(type) {
        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ',
            loading: '⟳'
        };
        return icons[type] || icons.info;
    }

    removeNotification(notification) {
        if (notification && notification.parentNode) {
            notification.classList.add('hiding');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }
    }

    addToNotificationHistory(message, type) {
        if (!this.notificationHistory) this.notificationHistory = [];
        
        this.notificationHistory.unshift({
            message,
            type,
            timestamp: new Date().toISOString(),
            time: new Date().toLocaleTimeString()
        });
        
        // Keep only last 50 notifications
        if (this.notificationHistory.length > 50) {
            this.notificationHistory = this.notificationHistory.slice(0, 50);
        }
        
        // Update notification badge
        this.updateNotificationBadge();
    }

    updateNotificationBadge() {
        const badge = document.getElementById('notificationBadge');
        if (badge && this.notificationHistory) {
            const unreadCount = this.notificationHistory.filter(n => !n.read).length;
            badge.textContent = unreadCount > 0 ? unreadCount : '';
            badge.style.display = unreadCount > 0 ? 'inline' : 'none';
        }
    }

    showNotificationHistory() {
        if (!this.notificationHistory || this.notificationHistory.length === 0) {
            this.showNotification('No notifications yet', 'info');
            return;
        }

        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content notification-history">
                <span class="close">&times;</span>
                <h2>Notification History</h2>
                <div class="notification-list">
                    ${this.notificationHistory.map(notification => `
                        <div class="notification-item ${notification.type} ${notification.read ? 'read' : 'unread'}">
                            <div class="notification-icon">${this.getNotificationIcon(notification.type)}</div>
                            <div class="notification-content">
                                <div class="notification-message">${notification.message}</div>
                                <div class="notification-timestamp">${notification.time}</div>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <div class="notification-actions">
                    <button onclick="app.clearNotificationHistory()" class="btn btn-danger">Clear All</button>
                    <button onclick="app.markAllNotificationsRead()" class="btn btn-secondary">Mark All Read</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        modal.style.display = 'block';

        modal.querySelector('.close').onclick = () => {
            document.body.removeChild(modal);
        };

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                document.body.removeChild(modal);
            }
        });

        // Mark notifications as read
        this.markAllNotificationsRead();
    }

    clearNotificationHistory() {
        this.notificationHistory = [];
        this.updateNotificationBadge();
        this.showNotification('Notification history cleared', 'success');
        // Close modal if open
        const modal = document.querySelector('.notification-history');
        if (modal) {
            document.body.removeChild(modal.closest('.modal'));
        }
    }
    
    markAllNotificationsRead() {
        if (this.notificationHistory) {
            this.notificationHistory.forEach(n => n.read = true);
            this.updateNotificationBadge();
        }
    }

    // Initialize all new features
    initializeAdvancedFeatures() {
        // Set default values
        this.isAutoRefreshEnabled = false;
        this.autoRefreshInterval = null;
        this.notificationHistory = [];
        
        // Start auto-refresh if needed
        if (this.isAutoRefreshEnabled) {
            this.startAutoRefresh();
        }
        
        // Initialize notification system
        this.updateNotificationBadge();
        
        // Show welcome notification
        setTimeout(() => {
            this.showNotification('Task Scheduler loaded successfully!', 'success');
        }, 1000);
    }
    
    // Add comprehensive CSS for new features
    injectAdvancedStyles() {
        if (document.getElementById('advanced-styles')) return; // Already injected
        
        const styles = document.createElement('style');
        styles.id = 'advanced-styles';
        styles.textContent = `
            /* Advanced Notification System Styles */
            .notification {
                display: flex;
                align-items: center;
                background: var(--bg-primary, white);
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                margin-bottom: 8px;
                padding: 12px;
                max-width: 350px;
                border-left: 4px solid var(--primary-color, #007cba);
                transform: translateX(100%);
                transition: all 0.3s ease;
                opacity: 0;
            }
            
            .notification.show {
                transform: translateX(0);
                opacity: 1;
            }
            
            .notification.hiding {
                transform: translateX(100%);
                opacity: 0;
            }
            
            .notification.success { border-left-color: #28a745; }
            .notification.error { border-left-color: #dc3545; }
            .notification.warning { border-left-color: #ffc107; }
            .notification.info { border-left-color: #17a2b8; }
            .notification.loading { border-left-color: #6c757d; }
            
            .notification-icon {
                font-size: 18px;
                margin-right: 12px;
                font-weight: bold;
            }
            
            .notification.success .notification-icon { color: #28a745; }
            .notification.error .notification-icon { color: #dc3545; }
            .notification.warning .notification-icon { color: #ffc107; }
            .notification.info .notification-icon { color: #17a2b8; }
            .notification.loading .notification-icon { color: #6c757d; animation: spin 1s linear infinite; }
            
            .notification-content {
                flex: 1;
            }
            
            .notification-message {
                font-weight: 500;
                margin-bottom: 4px;
            }
            
            .notification-time {
                font-size: 12px;
                color: var(--text-secondary, #666);
            }
            
            .notification-close {
                background: none;
                border: none;
                font-size: 18px;
                cursor: pointer;
                color: var(--text-secondary, #666);
                margin-left: 8px;
                padding: 0;
                width: 20px;
                height: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .notification-close:hover {
                color: var(--text-primary, #333);
            }
            
            /* Notification History Modal */
            .notification-history {
                max-width: 600px;
                max-height: 80vh;
                overflow-y: auto;
            }
            
            .notification-list {
                max-height: 400px;
                overflow-y: auto;
                margin: 20px 0;
                border: 1px solid var(--border-color, #ddd);
                border-radius: 4px;
            }
            
            .notification-item {
                display: flex;
                align-items: center;
                padding: 12px;
                border-bottom: 1px solid var(--border-color, #eee);
                transition: background-color 0.2s;
            }
            
            .notification-item:hover {
                background-color: var(--bg-secondary, #f8f9fa);
            }
            
            .notification-item.unread {
                background-color: rgba(0,123,255,0.05);
                border-left: 3px solid var(--primary-color, #007cba);
            }
            
            .notification-item .notification-icon {
                margin-right: 12px;
                font-size: 16px;
            }
            
            .notification-item .notification-content {
                flex: 1;
            }
            
            .notification-item .notification-timestamp {
                font-size: 11px;
                color: var(--text-secondary, #666);
                margin-top: 2px;
            }
            
            .notification-actions {
                display: flex;
                gap: 10px;
                justify-content: flex-end;
                margin-top: 20px;
            }
            
            /* Task Monitor Styles */
            .task-monitor {
                max-width: 800px;
            }
            
            .monitor-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            
            .monitor-card {
                background: var(--bg-secondary, #f8f9fa);
                padding: 20px;
                border-radius: 8px;
                border: 1px solid var(--border-color, #ddd);
            }
            
            .monitor-card h3 {
                margin: 0 0 15px 0;
                color: var(--text-primary, #333);
                font-size: 16px;
            }
            
            .status-indicator {
                padding: 8px 16px;
                border-radius: 20px;
                font-weight: bold;
                text-align: center;
                text-transform: uppercase;
                font-size: 12px;
            }
            
            .status-indicator.pending {
                background: #fff3cd;
                color: #856404;
                border: 1px solid #ffeaa7;
            }
            
            .status-indicator.running {
                background: #d1ecf1;
                color: #0c5460;
                border: 1px solid #bee5eb;
            }
            
            .status-indicator.completed {
                background: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }
            
            .status-indicator.failed {
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }
            
            .progress-bar {
                background: #e9ecef;
                border-radius: 10px;
                height: 20px;
                overflow: hidden;
                margin-bottom: 8px;
            }
            
            .progress-fill {
                background: linear-gradient(90deg, #007cba, #28a745);
                height: 100%;
                transition: width 0.3s ease;
                border-radius: 10px;
            }
            
            .resource-info, .timeline-info {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            
            .resource-info div, .timeline-info div {
                padding: 6px 12px;
                background: var(--bg-primary, white);
                border-radius: 4px;
                border: 1px solid var(--border-color, #ddd);
                font-size: 14px;
            }
            
            /* Auto-refresh button styles */
            .auto-refresh-btn {
                background: var(--bg-secondary, #f8f9fa);
                border: 2px solid var(--border-color, #ddd);
                transition: all 0.3s ease;
            }
            
            .auto-refresh-btn.active {
                background: var(--success-color, #28a745);
                color: white;
                border-color: var(--success-color, #28a745);
            }
            
            /* Status update animation */
            .status-updated {
                animation: highlightUpdate 1s ease-out;
            }
            
            @keyframes highlightUpdate {
                0% { background-color: rgba(40, 167, 69, 0.3); }
                100% { background-color: transparent; }
            }
            
            /* Analytics Enhancement Styles */
            .analytics-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            
            .analytics-card {
                background: var(--bg-primary, white);
                border: 1px solid var(--border-color, #ddd);
                border-radius: 8px;
                padding: 20px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .analytics-card h3 {
                margin: 0 0 15px 0;
                color: var(--text-primary, #333);
                border-bottom: 2px solid var(--primary-color, #007cba);
                padding-bottom: 8px;
            }
            
            .chart-container {
                height: 200px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--bg-secondary, #f8f9fa);
                border-radius: 4px;
                border: 1px solid var(--border-color, #ddd);
            }
            
            .stat-value {
                font-size: 24px;
                font-weight: bold;
                color: var(--primary-color, #007cba);
                text-align: center;
                margin: 10px 0;
            }
            
            .stat-label {
                font-size: 14px;
                color: var(--text-secondary, #666);
                text-align: center;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            /* Enhanced Gantt Chart Styles */
            .gantt-timeline {
                display: flex;
                align-items: center;
                height: 40px;
                margin: 2px 0;
                padding: 0 10px;
                background: var(--bg-secondary, #f8f9fa);
                border-radius: 4px;
                position: relative;
            }
            
            .gantt-task-bar {
                height: 20px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-size: 12px;
                font-weight: bold;
                position: absolute;
                transition: all 0.3s ease;
            }
            
            .gantt-task-bar:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }
            
            .gantt-task-bar.high-priority {
                background: linear-gradient(45deg, #dc3545, #c82333);
            }
            
            .gantt-task-bar.medium-priority {
                background: linear-gradient(45deg, #ffc107, #e0a800);
            }
            
            .gantt-task-bar.low-priority {
                background: linear-gradient(45deg, #28a745, #1e7e34);
            }
            
            .gantt-time-scale {
                display: flex;
                background: var(--bg-primary, white);
                border-bottom: 2px solid var(--primary-color, #007cba);
                padding: 8px 10px;
                font-weight: bold;
                font-size: 12px;
            }
            
            .gantt-time-marker {
                flex: 1;
                text-align: center;
                color: var(--text-secondary, #666);
            }
            
            /* Import/Export Enhancement Styles */
            .import-drop-zone {
                border: 2px dashed var(--border-color, #ddd);
                border-radius: 8px;
                padding: 40px;
                text-align: center;
                margin: 20px 0;
                transition: all 0.3s ease;
                cursor: pointer;
            }
            
            .import-drop-zone:hover,
            .import-drop-zone.dragover {
                border-color: var(--primary-color, #007cba);
                background: rgba(0, 123, 186, 0.05);
            }
            
            .import-drop-zone.dragover {
                transform: scale(1.02);
            }
            
            .file-input-label {
                display: inline-block;
                padding: 12px 24px;
                background: var(--primary-color, #007cba);
                color: white;
                border-radius: 4px;
                cursor: pointer;
                transition: background-color 0.3s;
                margin: 10px;
            }
            
            .file-input-label:hover {
                background: var(--primary-hover, #005a87);
            }
            
            /* Settings Panel Enhancement */
            .settings-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            
            .settings-section {
                background: var(--bg-secondary, #f8f9fa);
                padding: 20px;
                border-radius: 8px;
                border: 1px solid var(--border-color, #ddd);
            }
            
            .settings-section h4 {
                margin: 0 0 15px 0;
                color: var(--text-primary, #333);
                border-bottom: 1px solid var(--border-color, #ddd);
                padding-bottom: 8px;
            }
            
            .settings-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin: 12px 0;
                padding: 8px 0;
            }
            
            .settings-label {
                font-weight: 500;
                color: var(--text-primary, #333);
            }
            
            .settings-control input,
            .settings-control select {
                padding: 6px 12px;
                border: 1px solid var(--border-color, #ddd);
                border-radius: 4px;
                background: var(--bg-primary, white);
            }
            
            /* Responsive Design Enhancements */
            @media (max-width: 768px) {
                .notification {
                    max-width: calc(100vw - 40px);
                    margin: 0 20px 8px 20px;
                }
                
                .monitor-grid {
                    grid-template-columns: 1fr;
                }
                
                .analytics-grid {
                    grid-template-columns: 1fr;
                }
                
                .settings-grid {
                    grid-template-columns: 1fr;
                }
                
                .gantt-task-bar {
                    font-size: 10px;
                }
            }
            
            /* Animation utilities */
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.5; }
            }
            
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            /* Dark theme support for new features */
            [data-theme="dark"] .notification {
                background: #2d3748;
                color: #e2e8f0;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            }
            
            [data-theme="dark"] .monitor-card,
            [data-theme="dark"] .analytics-card,
            [data-theme="dark"] .settings-section {
                background: #2d3748;
                border-color: #4a5568;
            }
            
            [data-theme="dark"] .notification-item:hover {
                background-color: #4a5568;
            }
            
            [data-theme="dark"] .gantt-timeline {
                background: #2d3748;
            }
            
            [data-theme="dark"] .gantt-time-scale {
                background: #1a202c;
                border-color: #4a5568;
            }
        `;
        
        document.head.appendChild(styles);
    }    showHelp() {
        document.getElementById('helpModal').style.display = 'block';
    }
    
    hideHelp() {
        document.getElementById('helpModal').style.display = 'none';
    }
    
    showSettings() {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.id = 'settingsModal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>⚙️ Settings</h3>
                    <button class="modal-close" onclick="this.closest('.modal').remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="settings-section">
                        <h4>🎨 Appearance</h4>
                        <div class="setting-item">
                            <label>
                                <input type="checkbox" id="darkModeToggle" ${this.isDarkMode ? 'checked' : ''}> 
                                Dark Mode
                            </label>
                        </div>
                        <div class="setting-item">
                            <label>
                                Auto-save changes
                                <input type="checkbox" id="autoSave" checked>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4>📊 Default Values</h4>
                        <div class="setting-item">
                            <label>
                                Default Workers:
                                <input type="number" id="defaultWorkers" value="3" min="1" max="50">
                            </label>
                        </div>
                        <div class="setting-item">
                            <label>
                                Default Algorithm:
                                <select id="defaultAlgorithm">
                                    <option value="critical_path">Critical Path Method</option>
                                    <option value="priority_based">Priority Based</option>
                                    <option value="resource_leveling">Resource Leveling</option>
                                    <option value="shortest_processing_time">Shortest Processing Time</option>
                                </select>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4>🔧 System</h4>
                        <div class="setting-item">
                            <label>
                                Session timeout (minutes):
                                <input type="number" id="sessionTimeout" value="60" min="15" max="480">
                            </label>
                        </div>
                        <div class="setting-item">
                            <label>
                                <input type="checkbox" id="enableLogging" checked>
                                Enable error logging
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4>💾 Data Management</h4>
                        <div class="setting-item">
                            <button class="btn" onclick="app.exportAllData()">📤 Export All Data</button>
                            <button class="btn" onclick="app.clearAllData()" style="background: #dc3545;">🗑️ Clear All Data</button>
                        </div>
                        <div class="setting-item">
                            <button class="btn" onclick="app.resetToDefaults()">🔄 Reset to Defaults</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn" onclick="app.saveSettings()">💾 Save Settings</button>
                    <button class="btn secondary" onclick="this.closest('.modal').remove()">Cancel</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('#darkModeToggle').addEventListener('change', (e) => {
            if (e.target.checked !== this.isDarkMode) {
                this.toggleTheme();
            }
        });
        
        // Load current settings
        this.loadSettings();
    }
    
    saveSettings() {
        const settings = {
            defaultWorkers: document.getElementById('defaultWorkers').value,
            defaultAlgorithm: document.getElementById('defaultAlgorithm').value,
            sessionTimeout: document.getElementById('sessionTimeout').value,
            autoSave: document.getElementById('autoSave').checked,
            enableLogging: document.getElementById('enableLogging').checked
        };
        
        localStorage.setItem('taskSchedulerSettings', JSON.stringify(settings));
        this.showToast('Settings saved successfully', 'success');
        document.getElementById('settingsModal').remove();
    }
    
    loadSettings() {
        const savedSettings = localStorage.getItem('taskSchedulerSettings');
        if (savedSettings) {
            const settings = JSON.parse(savedSettings);
            
            if (document.getElementById('defaultWorkers')) {
                document.getElementById('defaultWorkers').value = settings.defaultWorkers || 3;
            }
            if (document.getElementById('defaultAlgorithm')) {
                document.getElementById('defaultAlgorithm').value = settings.defaultAlgorithm || 'critical_path';
            }
            if (document.getElementById('sessionTimeout')) {
                document.getElementById('sessionTimeout').value = settings.sessionTimeout || 60;
            }
            if (document.getElementById('autoSave')) {
                document.getElementById('autoSave').checked = settings.autoSave !== false;
            }
            if (document.getElementById('enableLogging')) {
                document.getElementById('enableLogging').checked = settings.enableLogging !== false;
            }
        }
    }
    
    async exportAllData() {
        try {
            const result = await this.api('list', {project_id: this.currentProject}, 'GET');
            const exportData = {
                project: result.project,
                tasks: result.tasks,
                dependencies: result.dependencies,
                exported_at: new Date().toISOString(),
                version: '2.0.0'
            };
            
            const blob = new Blob([JSON.stringify(exportData, null, 2)], {type: 'application/json'});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `project_${this.currentProject}_export_${new Date().toISOString().split('T')[0]}.json`;
            a.click();
            URL.revokeObjectURL(url);
            
            this.showToast('All data exported successfully', 'success');
        } catch (error) {
            this.showToast('Export failed: ' + error.message, 'error');
        }
    }
    
    async clearAllData() {
        if (!confirm('Are you sure you want to clear all data? This cannot be undone.')) {
            return;
        }
        
        try {
            // This would require a new API endpoint to clear all data
            this.showToast('Clear all data functionality requires backend implementation', 'warning');
        } catch (error) {
            this.showToast('Failed to clear data: ' + error.message, 'error');
        }
    }
    
    resetToDefaults() {
        localStorage.removeItem('taskSchedulerSettings');
        localStorage.removeItem('darkMode');
        this.showToast('Settings reset to defaults', 'success');
        location.reload();
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize the application when the DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.app = new TaskSchedulerApp();
});

// Add some CSS for critical tasks in schedule table
const style = document.createElement('style');
style.textContent = `
    .critical-task {
        background-color: rgba(239, 68, 68, 0.1) !important;
        border-left: 4px solid var(--danger-color) !important;
    }
    
    .critical-path-info {
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--border-radius);
        border: 1px solid var(--border-color);
    }
    
    .critical-tasks-list {
        display: grid;
        gap: 0.5rem;
        margin: 1rem 0;
    }
    
    .critical-task-item {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem;
        background: var(--bg-primary);
        border-radius: 4px;
        border-left: 3px solid var(--danger-color);
    }
    
    .path-metrics {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border-color);
    }
    
    .gantt-time-scale {
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.5rem;
    }
    
    /* Analytics Styles */
    .analytics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin: 1rem 0;
    }
    
    .analytics-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 1.5rem;
    }
    
    .analytics-card h4 {
        margin: 0 0 1rem 0;
        color: var(--text-primary);
    }
    
    .chart-container {
        min-height: 200px;
    }
    
    .priority-bar {
        margin: 0.5rem 0;
    }
    
    .priority-info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.25rem;
        font-size: 0.9rem;
    }
    
    .priority-progress {
        height: 20px;
        background: var(--bg-secondary);
        border-radius: 10px;
        overflow: hidden;
    }
    
    .priority-fill {
        height: 100%;
        transition: width 0.3s ease;
    }
    
    .performance-item {
        padding: 0.75rem;
        margin: 0.5rem 0;
        background: var(--bg-secondary);
        border-radius: 4px;
    }
    
    .performance-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }
    
    .performance-metrics {
        display: flex;
        gap: 1rem;
        font-size: 0.85rem;
        color: var(--text-secondary);
    }
    
    .cost-metrics {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .metric-item {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem;
        background: var(--bg-secondary);
        border-radius: 4px;
    }
    
    .metric-value {
        font-weight: bold;
        color: var(--primary-color);
    }
    
    .timeline-item {
        margin: 0.75rem 0;
    }
    
    .timeline-label {
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
        color: var(--text-primary);
    }
    
    .timeline-bar-container {
        position: relative;
        height: 24px;
        background: var(--bg-secondary);
        border-radius: 4px;
    }
    
    .timeline-bar {
        position: absolute;
        height: 100%;
        background: var(--primary-color);
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.8rem;
    }
    
    /* Settings Modal Styles */
    .settings-section {
        margin: 1.5rem 0;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border-color);
    }
    
    .settings-section:last-child {
        border-bottom: none;
    }
    
    .settings-section h4 {
        margin: 0 0 1rem 0;
        color: var(--text-primary);
    }
    
    .setting-item {
        margin: 0.75rem 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .setting-item label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .setting-item input, .setting-item select {
        padding: 0.5rem;
        border: 1px solid var(--border-color);
        border-radius: 4px;
        background: var(--bg-primary);
        color: var(--text-primary);
    }
    
    /* Enhanced Gantt Chart Styles */
    .gantt-container {
        border: 1px solid var(--border-color);
        border-radius: 8px;
        overflow: hidden;
        background: var(--bg-primary);
    }
    
    .gantt-header {
        display: flex;
        background: var(--bg-secondary);
        border-bottom: 2px solid var(--border-color);
    }
    
    .gantt-labels {
        width: 250px;
        display: flex;
        border-right: 1px solid var(--border-color);
    }
    
    .gantt-label-header {
        flex: 1;
        padding: 0.75rem 0.5rem;
        font-weight: bold;
        text-align: center;
        border-right: 1px solid var(--border-color);
    }
    
    .gantt-label-header:last-child {
        border-right: none;
    }
    
    .gantt-timeline-header {
        flex: 1;
        position: relative;
    }
    
    .gantt-time-scale {
        position: relative;
        height: 40px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .time-marker {
        position: absolute;
        top: 0;
        bottom: 0;
    }
    
    .time-label {
        font-size: 0.8rem;
        text-align: center;
        padding: 0.5rem;
        color: var(--text-secondary);
    }
    
    .time-line {
        position: absolute;
        left: 0;
        top: 30px;
        bottom: 0;
        width: 1px;
        background: var(--border-color);
    }
    
    .gantt-row {
        display: flex;
        border-bottom: 1px solid var(--border-color);
        min-height: 40px;
    }
    
    .gantt-row:hover {
        background: var(--bg-secondary);
    }
    
    .gantt-task-name {
        flex: 2;
        padding: 0.5rem;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .gantt-worker, .gantt-duration {
        flex: 1;
        padding: 0.5rem;
        text-align: center;
        font-size: 0.9rem;
        color: var(--text-secondary);
        border-right: 1px solid var(--border-color);
    }
    
    .gantt-timeline {
        flex: 1;
        position: relative;
        padding: 0.25rem 0;
    }
    
    .gantt-bar {
        position: absolute;
        height: 30px;
        border-radius: 4px;
        display: flex;
        align-items: center;
        padding: 0 0.5rem;
        color: white;
        font-size: 0.8rem;
        font-weight: 500;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: all 0.2s ease;
    }
    
    .gantt-bar:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    
    .gantt-bar.normal-task {
        background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
    }
    
    .gantt-bar.critical-task {
        background: linear-gradient(45deg, var(--danger-color), #ff6b6b);
    }
    
    .gantt-bar.high-priority {
        background: linear-gradient(45deg, var(--warning-color), #ffa726);
    }
    
    .gantt-bar-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 1;
    }
    
    .critical-indicator {
        margin-left: 0.5rem;
        font-size: 1rem;
    }
    
    .gantt-legend {
        display: flex;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-top: 1px solid var(--border-color);
    }
    
    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
    }
    
    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 3px;
    }
    
    .legend-color.normal-task {
        background: var(--primary-color);
    }
    
    .legend-color.critical-task {
        background: var(--danger-color);
    }
`;
document.head.appendChild(style);