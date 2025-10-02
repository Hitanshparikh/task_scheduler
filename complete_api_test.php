<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete API Method Test</title>
    <meta name="csrf-token" content="<?php require_once 'config.php'; echo generateCSRFToken(); ?>">
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 2rem auto; padding: 2rem; }
        .test-section { background: #f5f5f5; padding: 1rem; margin: 1rem 0; border-radius: 4px; }
        .btn { background: #007cba; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; margin: 0.25rem; }
        .btn:hover { background: #005a87; }
        .btn.get { background: #28a745; }
        .btn.post { background: #dc3545; }
        .result { margin: 1rem 0; padding: 1rem; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        #log { background: #fff; border: 1px solid #ddd; padding: 1rem; height: 400px; overflow-y: auto; font-family: monospace; font-size: 12px; }
        .method-label { font-size: 10px; opacity: 0.8; }
    </style>
</head>
<body>
    <h1>🔧 Complete API Method Test</h1>
    
    <div class="test-section">
        <h3>GET Requests (Read Operations)</h3>
        <button class="btn get" onclick="testGetList()">GET list <span class="method-label">(GET)</span></button>
        <button class="btn get" onclick="testGetProjects()">GET projects <span class="method-label">(GET)</span></button>
        <button class="btn get" onclick="testGetHistory()">GET history <span class="method-label">(GET)</span></button>
        <button class="btn get" onclick="testGetAnalytics()">GET analytics <span class="method-label">(GET)</span></button>
    </div>

    <div class="test-section">
        <h3>POST Requests (Write Operations)</h3>
        <button class="btn post" onclick="testPostAddTask()">POST add_task <span class="method-label">(POST)</span></button>
        <button class="btn post" onclick="testPostUpdateTask()">POST update_task <span class="method-label">(POST)</span></button>
        <button class="btn post" onclick="testPostDeleteTask()">POST delete_task <span class="method-label">(POST)</span></button>
        <button class="btn post" onclick="testPostAddDependency()">POST add_dependency <span class="method-label">(POST)</span></button>
        <button class="btn post" onclick="testPostDeleteDependency()">POST delete_dependency <span class="method-label">(POST)</span></button>
        <button class="btn post" onclick="testPostRunSchedule()">POST run_schedule <span class="method-label">(POST)</span></button>
    </div>

    <div class="test-section">
        <h3>Test Controls</h3>
        <button class="btn" onclick="runAllTests()">🧪 Run All Tests</button>
        <button class="btn" onclick="clearLog()">🗑️ Clear Log</button>
    </div>
    
    <div class="test-section">
        <h3>Test Results</h3>
        <div id="log"></div>
    </div>

    <script>
        function log(message, type = 'info') {
            const logDiv = document.getElementById('log');
            const timestamp = new Date().toLocaleTimeString();
            const entry = document.createElement('div');
            entry.className = type;
            entry.innerHTML = `[${timestamp}] ${message}`;
            logDiv.appendChild(entry);
            logDiv.scrollTop = logDiv.scrollHeight;
        }

        function clearLog() {
            document.getElementById('log').innerHTML = '';
        }

        function getCSRFToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.content : '';
        }

        // GET requests
        async function testGetList() {
            log('🔍 Testing GET /api.php?op=list&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=list&project_id=1');
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ GET list: SUCCESS - ${result.tasks?.length || 0} tasks found`, 'success');
                } else {
                    log(`❌ GET list: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ GET list: ERROR - ${error.message}`, 'error');
            }
        }

        async function testGetProjects() {
            log('🔍 Testing GET /api.php?op=projects', 'info');
            try {
                const response = await fetch('api.php?op=projects');
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ GET projects: SUCCESS - ${result.projects?.length || 0} projects found`, 'success');
                } else {
                    log(`❌ GET projects: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ GET projects: ERROR - ${error.message}`, 'error');
            }
        }

        async function testGetHistory() {
            log('🔍 Testing GET /api.php?op=schedule_history&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=schedule_history&project_id=1');
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ GET history: SUCCESS - ${result.history?.length || 0} records found`, 'success');
                } else {
                    log(`❌ GET history: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ GET history: ERROR - ${error.message}`, 'error');
            }
        }

        async function testGetAnalytics() {
            log('🔍 Testing GET /api.php?op=analytics&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=analytics&project_id=1');
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ GET analytics: SUCCESS - Analytics data loaded`, 'success');
                } else {
                    log(`❌ GET analytics: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ GET analytics: ERROR - ${error.message}`, 'error');
            }
        }

        // POST requests
        async function testPostAddTask() {
            log('📝 Testing POST /api.php?op=add_task', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('project_id', '1');
                formData.append('name', 'Test Task ' + Date.now());
                formData.append('description', 'Test task for API testing');
                formData.append('duration', '3');
                formData.append('priority', 'medium');
                formData.append('estimated_cost', '150');

                const response = await fetch('api.php?op=add_task', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST add_task: SUCCESS - Task created with ID ${result.id}`, 'success');
                    window.lastTaskId = result.id; // Store for update/delete tests
                } else {
                    log(`❌ POST add_task: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST add_task: ERROR - ${error.message}`, 'error');
            }
        }

        async function testPostUpdateTask() {
            log('📝 Testing POST /api.php?op=update_task', 'info');
            if (!window.lastTaskId) {
                log('⚠️ No task ID available - run add_task test first', 'error');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('task_id', window.lastTaskId);
                formData.append('name', 'Updated Test Task ' + Date.now());
                formData.append('description', 'Updated test task');
                formData.append('priority', 'high');

                const response = await fetch('api.php?op=update_task', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST update_task: SUCCESS - Updated ${result.affected_rows} task(s)`, 'success');
                } else {
                    log(`❌ POST update_task: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST update_task: ERROR - ${error.message}`, 'error');
            }
        }

        async function testPostDeleteTask() {
            log('🗑️ Testing POST /api.php?op=delete_task', 'info');
            if (!window.lastTaskId) {
                log('⚠️ No task ID available - run add_task test first', 'error');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('task_id', window.lastTaskId);

                const response = await fetch('api.php?op=delete_task', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST delete_task: SUCCESS - Deleted ${result.affected_rows} task(s)`, 'success');
                    window.lastTaskId = null; // Clear the stored ID
                } else {
                    log(`❌ POST delete_task: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST delete_task: ERROR - ${error.message}`, 'error');
            }
        }

        async function testPostAddDependency() {
            log('🔗 Testing POST /api.php?op=add_dependency', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('pred_task_id', '1');
                formData.append('succ_task_id', '2');
                formData.append('dependency_type', 'finish_to_start');
                formData.append('lag_time', '0');

                const response = await fetch('api.php?op=add_dependency', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST add_dependency: SUCCESS - Dependency created with ID ${result.id}`, 'success');
                } else if (result.error && result.error.includes('already exists')) {
                    log(`✅ POST add_dependency: SUCCESS - Dependency already exists (expected)`, 'success');
                } else {
                    log(`❌ POST add_dependency: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST add_dependency: ERROR - ${error.message}`, 'error');
            }
        }

        async function testPostDeleteDependency() {
            log('🗑️ Testing POST /api.php?op=delete_dependency', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('pred_task_id', '1');
                formData.append('succ_task_id', '2');

                const response = await fetch('api.php?op=delete_dependency', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST delete_dependency: SUCCESS - Deleted ${result.affected_rows} dependency(s)`, 'success');
                } else {
                    log(`❌ POST delete_dependency: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST delete_dependency: ERROR - ${error.message}`, 'error');
            }
        }

        async function testPostRunSchedule() {
            log('⚡ Testing POST /api.php?op=run_schedule', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('project_id', '1');
                formData.append('num_workers', '3');
                formData.append('algorithm', 'critical_path');

                const response = await fetch('api.php?op=run_schedule', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (response.ok && result.success) {
                    log(`✅ POST run_schedule: SUCCESS - Scheduled ${result.schedule?.length || 0} tasks, makespan: ${result.makespan}`, 'success');
                } else {
                    log(`❌ POST run_schedule: FAILED - ${response.status} ${result.error || response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ POST run_schedule: ERROR - ${error.message}`, 'error');
            }
        }

        async function runAllTests() {
            clearLog();
            log('🚀 Running comprehensive API test suite...', 'info');
            
            // Test GET requests first
            await testGetList();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testGetProjects();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testGetHistory();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testGetAnalytics();
            await new Promise(resolve => setTimeout(resolve, 500));
            
            // Test POST requests
            await testPostAddTask();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testPostUpdateTask();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testPostAddDependency();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testPostRunSchedule();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testPostDeleteDependency();
            await new Promise(resolve => setTimeout(resolve, 500));
            await testPostDeleteTask();
            
            log('🏁 Test suite completed!', 'info');
        }

        // Initialize
        log('🔧 Complete API Method Test loaded', 'info');
        log('CSRF Token: ' + getCSRFToken().substring(0, 10) + '...', 'info');
    </script>
</body>
</html>