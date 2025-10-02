<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Method Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 2rem; }
        .test-section { background: #f5f5f5; padding: 1rem; margin: 1rem 0; border-radius: 4px; }
        .btn { background: #007cba; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; margin: 0.5rem; }
        .btn:hover { background: #005a87; }
        .result { margin: 1rem 0; padding: 1rem; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        #log { background: #fff; border: 1px solid #ddd; padding: 1rem; height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body>
    <h1>🔧 API Method Test (405 Error Fix)</h1>
    
    <div class="test-section">
        <h3>Test HTTP Methods</h3>
        <button class="btn" onclick="testGetList()">Test GET /api.php?op=list</button>
        <button class="btn" onclick="testGetProjects()">Test GET /api.php?op=projects</button>
        <button class="btn" onclick="testGetHistory()">Test GET /api.php?op=schedule_history</button>
        <button class="btn" onclick="testGetAnalytics()">Test GET /api.php?op=analytics</button>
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

        async function testGetList() {
            log('Testing GET request: /api.php?op=list&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=list&project_id=1', {
                    method: 'GET'
                });
                
                log(`Response status: ${response.status} ${response.statusText}`, response.ok ? 'success' : 'error');
                
                if (response.ok) {
                    const result = await response.json();
                    log(`✅ SUCCESS: Found ${result.tasks?.length || 0} tasks`, 'success');
                } else {
                    log(`❌ ERROR: ${response.status} ${response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ FETCH ERROR: ${error.message}`, 'error');
            }
        }

        async function testGetProjects() {
            log('Testing GET request: /api.php?op=projects', 'info');
            try {
                const response = await fetch('api.php?op=projects', {
                    method: 'GET'
                });
                
                log(`Response status: ${response.status} ${response.statusText}`, response.ok ? 'success' : 'error');
                
                if (response.ok) {
                    const result = await response.json();
                    log(`✅ SUCCESS: Found ${result.projects?.length || 0} projects`, 'success');
                } else {
                    log(`❌ ERROR: ${response.status} ${response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ FETCH ERROR: ${error.message}`, 'error');
            }
        }

        async function testGetHistory() {
            log('Testing GET request: /api.php?op=schedule_history&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=schedule_history&project_id=1', {
                    method: 'GET'
                });
                
                log(`Response status: ${response.status} ${response.statusText}`, response.ok ? 'success' : 'error');
                
                if (response.ok) {
                    const result = await response.json();
                    log(`✅ SUCCESS: Found ${result.history?.length || 0} history records`, 'success');
                } else {
                    log(`❌ ERROR: ${response.status} ${response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ FETCH ERROR: ${error.message}`, 'error');
            }
        }

        async function testGetAnalytics() {
            log('Testing GET request: /api.php?op=analytics&project_id=1', 'info');
            try {
                const response = await fetch('api.php?op=analytics&project_id=1', {
                    method: 'GET'
                });
                
                log(`Response status: ${response.status} ${response.statusText}`, response.ok ? 'success' : 'error');
                
                if (response.ok) {
                    const result = await response.json();
                    log(`✅ SUCCESS: Analytics loaded`, 'success');
                } else {
                    log(`❌ ERROR: ${response.status} ${response.statusText}`, 'error');
                }
            } catch (error) {
                log(`❌ FETCH ERROR: ${error.message}`, 'error');
            }
        }

        // Run initial test
        log('API Method Test Page Loaded - Testing 405 Error Fix', 'info');
        log('Click buttons above to test different API endpoints', 'info');
    </script>
</body>
</html>