<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Adding Sample Data for Testing</h2>";
    
    // Clear existing data
    $pdo->exec("DELETE FROM schedule_history");
    $pdo->exec("DELETE FROM task_dependencies");  
    $pdo->exec("DELETE FROM tasks");
    
    // Insert sample tasks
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
        echo "✅ Added task: {$task[0]} (ID: " . $pdo->lastInsertId() . ")<br>";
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
        echo "✅ Added dependency: Task {$dep[0]} -> Task {$dep[1]}<br>";
    }
    
    echo "<h3>Sample Data Added Successfully!</h3>";
    echo "<p>Total tasks: " . count($taskIds) . "</p>";
    echo "<p>Total dependencies: " . count($dependencies) . "</p>";
    
    echo "<h3>Test the Application</h3>";
    echo "<a href='index.php' style='display: inline-block; padding: 10px 20px; background: #007cba; color: white; text-decoration: none; border-radius: 4px; margin: 5px;'>Open Main Application</a>";
    echo "<a href='debug_test.php' style='display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; margin: 5px;'>Open Debug Test</a>";
    
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Error: " . $e->getMessage() . "</div>";
}
?>