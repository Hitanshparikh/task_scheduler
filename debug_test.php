<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Test - Task Scheduler</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 2rem; }
        .test-section { background: #f5f5f5; padding: 1rem; margin: 1rem 0; border-radius: 4px; }
        .btn { background: #007cba; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; margin: 0.5rem; }
        .btn:hover { background: #005a87; }
        .result { margin: 1rem 0; padding: 1rem; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        pre { background: #f8f9fa; padding: 1rem; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Task Scheduler Debug Test</h1>
    
    <div class="test-section">
        <h3>Data Debug Tests</h3>
        <button class="btn" onclick="testDatabaseData()">🗄️ Test Database Data</button>
        <button class="btn" onclick="testSchedulerAPI()">⚙️ Test Scheduler API</button>
        <button class="btn" onclick="testAnalyticsAPI()">📊 Test Analytics API</button>
        <button class="btn" onclick="clearLog()">🗑️ Clear Log</button>
    </div>
    
    <div class="test-section">
        <h3>Debug Results</h3>
        <div id="log"></div>
    </div>

    <script>
        function log(message, type = 'info') {
            const logDiv = document.getElementById('log');
            const timestamp = new Date().toLocaleTimeString();
            const entry = document.createElement('div');
            entry.className = `result ${type}`;
            entry.innerHTML = `<strong>[${timestamp}]</strong> ${message}`;
            logDiv.appendChild(entry);
            logDiv.scrollTop = logDiv.scrollHeight;
        }

        function clearLog() {
            document.getElementById('log').innerHTML = '';
        }

        async function testDatabaseData() {
            log('Testing database data...', 'info');
            
            try {
                // Test tasks
                const tasksResponse = await fetch('api.php?action=tasks&project_id=1');
                const tasksData = await tasksResponse.json();
                log('Tasks API Response: <pre>' + JSON.stringify(tasksData, null, 2) + '</pre>', 'info');
                
                // Test dependencies
                const depsResponse = await fetch('api.php?action=dependencies&project_id=1');
                const depsData = await depsResponse.json();
                log('Dependencies API Response: <pre>' + JSON.stringify(depsData, null, 2) + '</pre>', 'info');
                
                if (tasksData.success && tasksData.tasks.length > 0) {
                    log('✅ Database has ' + tasksData.tasks.length + ' tasks', 'success');
                } else {
                    log('⚠️ No tasks found in database', 'error');
                }
                
            } catch (error) {
                log('❌ Database test failed: ' + error.message, 'error');
            }
        }

        async function testSchedulerAPI() {
            log('Testing scheduler API...', 'info');
            
            try {
                const formData = new FormData();
                formData.append('project_id', '1');
                formData.append('num_workers', '3');
                formData.append('algorithm', 'critical_path');
                
                const response = await fetch('api.php?action=run_schedule', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                log('Scheduler API Response: <pre>' + JSON.stringify(result, null, 2) + '</pre>', 'info');
                
                if (result.success) {
                    log('✅ Scheduler API working correctly', 'success');
                    log('Schedule contains ' + (result.schedule?.length || 0) + ' tasks', 'info');
                } else {
                    log('❌ Scheduler API failed: ' + (result.error || 'Unknown error'), 'error');
                }
                
            } catch (error) {
                log('❌ Scheduler test failed: ' + error.message, 'error');
            }
        }

        async function testAnalyticsAPI() {
            log('Testing analytics API...', 'info');
            
            try {
                const response = await fetch('api.php?action=analytics&project_id=1');
                const result = await response.json();
                log('Analytics API Response: <pre>' + JSON.stringify(result, null, 2) + '</pre>', 'info');
                
                if (result.success) {
                    log('✅ Analytics API working correctly', 'success');
                } else {
                    log('❌ Analytics API failed: ' + (result.error || 'Unknown error'), 'error');
                }
                
            } catch (error) {
                log('❌ Analytics test failed: ' + error.message, 'error');
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            log('🚀 Debug Test Suite Ready', 'success');
            log('Click buttons above to test different components', 'info');
        });
    </script>
</body>
</html>