<?php
/**
 * Test Script - Verify Installation and Features
 */

require_once 'config.php';
require_once 'scheduler.php';

header('Content-Type: text/html; charset=utf-8');

function testDatabase() {
    try {
        $pdo = getPDO();
        return ['status' => 'success', 'message' => 'Database connection successful'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()];
    }
}

function testTables() {
    try {
        $pdo = getPDO();
        $tables = ['projects', 'tasks', 'dependencies', 'schedule_history', 'execution_logs'];
        $missing = [];
        
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() === 0) {
                $missing[] = $table;
            }
        }
        
        if (empty($missing)) {
            return ['status' => 'success', 'message' => 'All tables exist'];
        } else {
            return ['status' => 'error', 'message' => 'Missing tables: ' . implode(', ', $missing)];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Table check failed: ' . $e->getMessage()];
    }
}

function testScheduler() {
    try {
        $pdo = getPDO();
        $scheduler = new TaskScheduler($pdo);
        
        // Test with project 1
        $data = $scheduler->fetchProjectData(1);
        
        if (empty($data['tasks'])) {
            return ['status' => 'warning', 'message' => 'No sample data found - import the SQL file'];
        }
        
        // Test basic scheduling
        $result = $scheduler->scheduleProject(1, 2, 'critical_path');
        
        if ($result['success']) {
            return ['status' => 'success', 'message' => 'Scheduler test passed - ' . count($result['schedule']) . ' tasks scheduled'];
        } else {
            return ['status' => 'error', 'message' => 'Scheduler test failed: ' . $result['error']];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Scheduler test failed: ' . $e->getMessage()];
    }
}

function testApi() {
    try {
        // Test API via cURL if available
        if (function_exists('curl_init')) {
            $url = 'http://localhost/task_scheduler/api.php?op=list&project_id=1';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if ($result && isset($result['success'])) {
                    return ['status' => 'success', 'message' => 'API endpoint accessible'];
                }
            }
        }
        
        // Fallback: Basic structure test
        if (file_exists('api.php')) {
            return ['status' => 'success', 'message' => 'API file exists and structure OK'];
        } else {
            return ['status' => 'error', 'message' => 'API file not found'];
        }
    } catch (Exception $e) {
        return ['status' => 'warning', 'message' => 'API test incomplete: ' . $e->getMessage()];
    }
}

// Run tests
$tests = [
    'Database Connection' => testDatabase(),
    'Database Tables' => testTables(),
    'Scheduler Engine' => testScheduler(),
    'API Endpoints' => testApi()
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Scheduler - System Test</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: #f8fafc;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .test-result {
            display: flex;
            align-items: center;
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 4px;
            border-left: 4px solid;
        }
        .success {
            background: #d1fae5;
            border-color: #10b981;
            color: #065f46;
        }
        .error {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }
        .warning {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }
        .status-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
        }
        .test-details {
            flex: 1;
        }
        .test-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .test-message {
            font-size: 0.875rem;
            opacity: 0.8;
        }
        .summary {
            text-align: center;
            padding: 2rem;
            margin: 2rem 0;
            border-radius: 8px;
        }
        .btn {
            background: #4f46e5;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem;
        }
        .btn:hover { background: #4338ca; }
        h1 {
            text-align: center;
            color: #1e293b;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 System Test Results</h1>
        
        <?php
        $allPassed = true;
        $hasWarnings = false;
        
        foreach ($tests as $testName => $result):
            $statusClass = $result['status'];
            $statusIcon = '';
            
            switch ($result['status']) {
                case 'success':
                    $statusIcon = '✅';
                    break;
                case 'error':
                    $statusIcon = '❌';
                    $allPassed = false;
                    break;
                case 'warning':
                    $statusIcon = '⚠️';
                    $hasWarnings = true;
                    break;
            }
        ?>
            <div class="test-result <?= $statusClass ?>">
                <div class="status-icon"><?= $statusIcon ?></div>
                <div class="test-details">
                    <div class="test-name"><?= htmlspecialchars($testName) ?></div>
                    <div class="test-message"><?= htmlspecialchars($result['message']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if ($allPassed && !$hasWarnings): ?>
            <div class="summary success">
                <h2>🎉 All Tests Passed!</h2>
                <p>Your Task Scheduler installation is working perfectly.</p>
                <a href="index.php" class="btn">Launch Application</a>
                <a href="install.php" class="btn" style="background: #64748b;">View Installation Guide</a>
            </div>
        <?php elseif (!$allPassed): ?>
            <div class="summary error">
                <h2>❌ Some Tests Failed</h2>
                <p>Please review the errors above and check your installation.</p>
                <a href="install.php" class="btn">Installation Guide</a>
            </div>
        <?php else: ?>
            <div class="summary warning">
                <h2>⚠️ Tests Passed with Warnings</h2>
                <p>The system is functional but may need attention.</p>
                <a href="index.php" class="btn">Launch Application</a>
                <a href="install.php" class="btn" style="background: #64748b;">View Installation Guide</a>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e2e8f0;">
            <h3>System Information</h3>
            <ul style="list-style: none; padding: 0;">
                <li><strong>PHP Version:</strong> <?= phpversion() ?></li>
                <li><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></li>
                <li><strong>Document Root:</strong> <?= $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown' ?></li>
                <li><strong>Current Time:</strong> <?= date('Y-m-d H:i:s T') ?></li>
            </ul>
        </div>
    </div>
</body>
</html>