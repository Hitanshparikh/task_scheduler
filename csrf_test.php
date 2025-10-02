<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSRF Test</title>
    <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 2rem; }
        .test-section { background: #f5f5f5; padding: 1rem; margin: 1rem 0; border-radius: 4px; }
        .btn { background: #007cba; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; margin: 0.5rem; }
        .btn:hover { background: #005a87; }
        .result { margin: 1rem 0; padding: 1rem; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        #log { background: #fff; border: 1px solid #ddd; padding: 1rem; height: 200px; overflow-y: auto; font-family: monospace; }
    </style>
</head>
<body>
    <h1>🔒 CSRF Token Test</h1>
    
    <div class="test-section">
        <h3>Current CSRF Token</h3>
        <p><strong>Token:</strong> <code><?= generateCSRFToken() ?></code></p>
        <p><strong>Session ID:</strong> <code><?= session_id() ?></code></p>
    </div>
    
    <div class="test-section">
        <h3>API Tests</h3>
        <button class="btn" onclick="testGetRequest()">Test GET Request (No CSRF)</button>
        <button class="btn" onclick="testPostWithCSRF()">Test POST with CSRF</button>
        <button class="btn" onclick="testPostWithoutCSRF()">Test POST without CSRF</button>
        <button class="btn" onclick="testAddTask()">Test Add Task</button>
        <button class="btn" onclick="clearLog()">Clear Log</button>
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

        async function testGetRequest() {
            log('Testing GET request (list tasks)...', 'info');
            try {
                const response = await fetch('api.php?op=list&project_id=1');
                const result = await response.json();
                
                if (result.success) {
                    log('✅ GET request successful - found ' + result.tasks.length + ' tasks', 'success');
                } else {
                    log('❌ GET request failed: ' + result.error, 'error');
                }
            } catch (error) {
                log('❌ GET request error: ' + error.message, 'error');
            }
        }

        async function testPostWithCSRF() {
            log('Testing POST request with valid CSRF token...', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('project_id', '1');
                
                const response = await fetch('api.php?op=projects', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    log('✅ POST with CSRF successful', 'success');
                } else {
                    log('❌ POST with CSRF failed: ' + result.error, 'error');
                }
            } catch (error) {
                log('❌ POST with CSRF error: ' + error.message, 'error');
            }
        }

        async function testPostWithoutCSRF() {
            log('Testing POST request without CSRF token...', 'info');
            try {
                const formData = new FormData();
                formData.append('project_id', '1');
                
                const response = await fetch('api.php?op=projects', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    log('❌ POST without CSRF unexpectedly succeeded', 'error');
                } else {
                    log('✅ POST without CSRF correctly blocked: ' + result.error, 'success');
                }
            } catch (error) {
                log('❌ POST without CSRF error: ' + error.message, 'error');
            }
        }

        async function testAddTask() {
            log('Testing add task with CSRF...', 'info');
            try {
                const formData = new FormData();
                formData.append('csrf_token', getCSRFToken());
                formData.append('project_id', '1');
                formData.append('name', 'Test Task ' + Date.now());
                formData.append('description', 'Test task created via CSRF test');
                formData.append('duration', '2');
                formData.append('priority', 'medium');
                formData.append('estimated_cost', '100');
                
                const response = await fetch('api.php?op=add_task', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    log('✅ Add task successful - ID: ' + result.id, 'success');
                } else {
                    log('❌ Add task failed: ' + result.error, 'error');
                }
            } catch (error) {
                log('❌ Add task error: ' + error.message, 'error');
            }
        }

        // Run initial test
        log('CSRF Test Page Loaded', 'info');
        log('CSRF Token: ' + getCSRFToken(), 'info');
    </script>
</body>
</html>