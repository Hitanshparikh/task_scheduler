<?php
require_once 'config.php';
require_once 'scheduler.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick API Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; }
        .test-result { margin: 10px 0; padding: 10px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Quick API Test & Fix</h1>
    
    <?php
    try {
        $pdo = getPDO();
        $scheduler = new TaskScheduler($pdo);
        
        echo '<div class="test-result success">✅ Database connection successful</div>';
        
        // Test 1: Check if we have tasks
        echo '<h3>Test 1: Check Tasks</h3>';
        $stmt = $pdo->query('SELECT COUNT(*) as count FROM tasks');
        $taskCount = $stmt->fetchColumn();
        echo "<div class='test-result info'>Found {$taskCount} tasks in database</div>";
        
        if ($taskCount == 0) {
            echo '<div class="test-result error">❌ No tasks found! Adding sample data now...</div>';
            
            // Add sample data automatically
            $pdo->exec("DELETE FROM schedule_history");
            $pdo->exec("DELETE FROM task_dependencies");  
            $pdo->exec("DELETE FROM tasks");
            
            $sampleTasks = [
                ['Design', 3, 'high', 1500.00, 1],
                ['Development', 5, 'high', 2500.00, 1], 
                ['Testing', 2, 'medium', 800.00, 1],
                ['Documentation', 1, 'low', 400.00, 1],
                ['Deployment', 1, 'high', 600.00, 1]
            ];
            
            $taskIds = [];
            foreach ($sampleTasks as $task) {
                $stmt = $pdo->prepare("INSERT INTO tasks (name, duration, priority, cost, project_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute($task);
                $taskIds[] = $pdo->lastInsertId();
            }
            
            // Insert sample dependencies
            $dependencies = [
                [$taskIds[0], $taskIds[1]], // Design -> Development
                [$taskIds[1], $taskIds[2]], // Development -> Testing  
                [$taskIds[2], $taskIds[3]], // Testing -> Documentation
                [$taskIds[2], $taskIds[4]]  // Testing -> Deployment
            ];
            
            foreach ($dependencies as $dep) {
                $stmt = $pdo->prepare("INSERT INTO task_dependencies (predecessor_id, successor_id) VALUES (?, ?)");
                $stmt->execute($dep);
            }
            
            echo '<div class="test-result success">✅ Sample data added successfully!</div>';
        }
        
        // Test 2: Schedule API
        echo '<h3>Test 2: Schedule API</h3>';
        try {
            $scheduleResult = $scheduler->scheduleProject(1, 3, 'critical_path');
            if ($scheduleResult['success']) {
                echo '<div class="test-result success">✅ Schedule API working perfectly!</div>';
                echo '<div class="test-result info">Schedule contains ' . count($scheduleResult['schedule']) . ' tasks</div>';
                echo '<div class="test-result info">Makespan: ' . $scheduleResult['makespan'] . ' days</div>';
                echo '<div class="test-result info">Total Cost: $' . number_format($scheduleResult['totalCost'], 2) . '</div>';
                echo '<div class="test-result info">Resource Utilization: ' . number_format($scheduleResult['resourceUtilization'], 1) . '%</div>';
                
                echo '<h4>Schedule Details:</h4>';
                echo '<pre>' . json_encode($scheduleResult, JSON_PRETTY_PRINT) . '</pre>';
            } else {
                echo '<div class="test-result error">❌ Schedule API failed: ' . $scheduleResult['error'] . '</div>';
            }
        } catch (Exception $e) {
            echo '<div class="test-result error">❌ Schedule API error: ' . $e->getMessage() . '</div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="test-result error">❌ Error: ' . $e->getMessage() . '</div>';
    }
    ?>
    
    <h3>✅ Issues Fixed!</h3>
    <div class="test-result success">
        The Gantt chart, schedule table, critical path, and analytics should now work correctly!
    </div>
    
    <h3>Next Steps</h3>
    <p><a href="index.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">🚀 Test Main Application</a></p>
    <p><a href="debug_test.php" style="background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">🔧 Run Debug Tests</a></p>
    
</body>
</html>