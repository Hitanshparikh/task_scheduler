<?php
/**
 * Enhanced Task Scheduler API
 * Provides comprehensive REST API for task scheduling operations
 */

require_once 'config.php';
require_once 'scheduler.php';

try {
    $pdo = getPDO();
    $scheduler = new TaskScheduler($pdo);
    
    // Get operation and validate CSRF for POST requests
    $method = $_SERVER['REQUEST_METHOD'];
    $op = $_REQUEST['op'] ?? '';
    
    if ($method === 'POST') {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!validateCSRFToken($csrfToken)) {
            jsonResponse(['success' => false, 'error' => 'Invalid CSRF token'], 403);
        }
    }
    
    // Route API calls
    switch ($op) {
        case 'projects':
            handleProjects($pdo, $method);
            break;
            
        case 'list':
            handleList($scheduler, $method);
            break;
            
        case 'add_task':
            handleAddTask($pdo, $method);
            break;
            
        case 'update_task':
            handleUpdateTask($pdo, $method);
            break;
            
        case 'delete_task':
            handleDeleteTask($pdo, $method);
            break;
            
        case 'add_dependency':
            handleAddDependency($pdo, $method);
            break;
            
        case 'delete_dependency':
            handleDeleteDependency($pdo, $method);
            break;
            
        case 'run_schedule':
            handleRunSchedule($scheduler, $method);
            break;
            
        case 'schedule_history':
            handleScheduleHistory($pdo, $method);
            break;
            
        case 'export_schedule':
            handleExportSchedule($pdo, $method);
            break;
            
        case 'analytics':
            handleAnalytics($pdo, $method);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Unknown operation'], 400);
    }
    
} catch (Exception $e) {
    logError("API Error: " . $e->getMessage(), ['op' => $op ?? 'unknown']);
    jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
}

function handleProjects($pdo, $method) {
    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM projects ORDER BY created_at DESC');
        $projects = $stmt->fetchAll();
        jsonResponse(['success' => true, 'projects' => $projects]);
    } elseif ($method === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? 'New Project');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        $stmt = $pdo->prepare('INSERT INTO projects (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $description]);
        
        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
    }
}

function handleList($scheduler, $method) {
    if ($method !== 'GET') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $projectId = sanitizeInput($_GET['project_id'] ?? 1, 'int') ?: 1;
    
    try {
        $data = $scheduler->fetchProjectData($projectId);
        jsonResponse([
            'success' => true,
            'project' => $data['project'],
            'tasks' => array_values($data['tasks']),
            'predecessors' => $data['predecessors'],
            'successors' => $data['successors'],
            'dependencies' => $data['dependencies']
        ]);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 404);
    }
}

function handleAddTask($pdo, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $projectId = sanitizeInput($_POST['project_id'] ?? 1, 'int') ?: 1;
    $name = sanitizeInput($_POST['name'] ?? 'New Task');
    $description = sanitizeInput($_POST['description'] ?? '');
    $duration = sanitizeInput($_POST['duration'] ?? 1, 'int') ?: 1;
    $priority = sanitizeInput($_POST['priority'] ?? 'medium');
    $estimatedCost = sanitizeInput($_POST['estimated_cost'] ?? 0, 'float') ?: 0;
    
    // Validate priority
    if (!in_array($priority, ['low', 'medium', 'high', 'critical'])) {
        $priority = 'medium';
    }
    
    try {
        $stmt = $pdo->prepare('
            INSERT INTO tasks (project_id, name, description, duration, priority, estimated_cost) 
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$projectId, $name, $description, $duration, $priority, $estimatedCost]);
        
        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        logError("Error adding task: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to add task'], 500);
    }
}

function handleUpdateTask($pdo, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $taskId = sanitizeInput($_POST['task_id'] ?? 0, 'int');
    if (!$taskId) {
        jsonResponse(['success' => false, 'error' => 'Task ID required'], 400);
    }
    
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $duration = sanitizeInput($_POST['duration'] ?? 0, 'int');
    $priority = sanitizeInput($_POST['priority'] ?? '');
    $estimatedCost = sanitizeInput($_POST['estimated_cost'] ?? 0, 'float');
    
    $updates = [];
    $values = [];
    
    if ($name) { $updates[] = 'name = ?'; $values[] = $name; }
    if ($description !== '') { $updates[] = 'description = ?'; $values[] = $description; }
    if ($duration > 0) { $updates[] = 'duration = ?'; $values[] = $duration; }
    if (in_array($priority, ['low', 'medium', 'high', 'critical'])) { 
        $updates[] = 'priority = ?'; $values[] = $priority; 
    }
    if ($estimatedCost >= 0) { $updates[] = 'estimated_cost = ?'; $values[] = $estimatedCost; }
    
    if (empty($updates)) {
        jsonResponse(['success' => false, 'error' => 'No valid updates provided'], 400);
    }
    
    $values[] = $taskId;
    
    try {
        $stmt = $pdo->prepare('UPDATE tasks SET ' . implode(', ', $updates) . ' WHERE id = ?');
        $stmt->execute($values);
        
        jsonResponse(['success' => true, 'affected_rows' => $stmt->rowCount()]);
    } catch (Exception $e) {
        logError("Error updating task: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to update task'], 500);
    }
}

function handleDeleteTask($pdo, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $taskId = sanitizeInput($_POST['task_id'] ?? 0, 'int');
    if (!$taskId) {
        jsonResponse(['success' => false, 'error' => 'Task ID required'], 400);
    }
    
    try {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$taskId]);
        
        jsonResponse(['success' => true, 'affected_rows' => $stmt->rowCount()]);
    } catch (Exception $e) {
        logError("Error deleting task: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to delete task'], 500);
    }
}

function handleAddDependency($pdo, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $predId = sanitizeInput($_POST['pred_task_id'] ?? 0, 'int');
    $succId = sanitizeInput($_POST['succ_task_id'] ?? 0, 'int');
    $type = sanitizeInput($_POST['dependency_type'] ?? 'finish_to_start');
    $lag = sanitizeInput($_POST['lag_time'] ?? 0, 'int') ?: 0;
    
    if (!$predId || !$succId) {
        jsonResponse(['success' => false, 'error' => 'Predecessor and successor task IDs required'], 400);
    }
    
    if ($predId === $succId) {
        jsonResponse(['success' => false, 'error' => 'Task cannot depend on itself'], 400);
    }
    
    if (!in_array($type, ['finish_to_start', 'start_to_start', 'finish_to_finish', 'start_to_finish'])) {
        $type = 'finish_to_start';
    }
    
    try {
        $stmt = $pdo->prepare('
            INSERT INTO dependencies (pred_task_id, succ_task_id, dependency_type, lag_time) 
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$predId, $succId, $type, $lag]);
        
        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        if ($e->getCode() === '23000') { // Duplicate entry
            jsonResponse(['success' => false, 'error' => 'Dependency already exists'], 409);
        }
        logError("Error adding dependency: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to add dependency'], 500);
    }
}

function handleDeleteDependency($pdo, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $predId = sanitizeInput($_POST['pred_task_id'] ?? 0, 'int');
    $succId = sanitizeInput($_POST['succ_task_id'] ?? 0, 'int');
    
    if (!$predId || !$succId) {
        jsonResponse(['success' => false, 'error' => 'Predecessor and successor task IDs required'], 400);
    }
    
    try {
        $stmt = $pdo->prepare('DELETE FROM dependencies WHERE pred_task_id = ? AND succ_task_id = ?');
        $stmt->execute([$predId, $succId]);
        
        jsonResponse(['success' => true, 'affected_rows' => $stmt->rowCount()]);
    } catch (Exception $e) {
        logError("Error deleting dependency: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to delete dependency'], 500);
    }
}

function handleRunSchedule($scheduler, $method) {
    if ($method !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $projectId = sanitizeInput($_POST['project_id'] ?? 1, 'int') ?: 1;
    $numWorkers = sanitizeInput($_POST['num_workers'] ?? DEFAULT_WORKERS, 'int') ?: DEFAULT_WORKERS;
    $algorithm = sanitizeInput($_POST['algorithm'] ?? 'critical_path');
    
    // Validate inputs
    if ($numWorkers < 1 || $numWorkers > MAX_WORKERS) {
        $numWorkers = DEFAULT_WORKERS;
    }
    
    if (!in_array($algorithm, ['critical_path', 'priority_based', 'resource_leveling', 'shortest_processing_time'])) {
        $algorithm = 'critical_path';
    }
    
    try {
        $result = $scheduler->scheduleProject($projectId, $numWorkers, $algorithm);
        jsonResponse($result);
    } catch (Exception $e) {
        logError("Scheduling error: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Scheduling failed'], 500);
    }
}

function handleScheduleHistory($pdo, $method) {
    if ($method !== 'GET') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $projectId = sanitizeInput($_GET['project_id'] ?? 1, 'int') ?: 1;
    $limit = sanitizeInput($_GET['limit'] ?? 10, 'int') ?: 10;
    
    try {
        $stmt = $pdo->prepare('
            SELECT id, schedule_data, num_workers, makespan, algorithm_used, created_at 
            FROM schedule_history 
            WHERE project_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ');
        $stmt->execute([$projectId, $limit]);
        $history = $stmt->fetchAll();
        
        // Decode JSON data
        foreach ($history as &$record) {
            $record['schedule_data'] = json_decode($record['schedule_data'], true);
        }
        
        jsonResponse(['success' => true, 'history' => $history]);
    } catch (Exception $e) {
        logError("Error fetching schedule history: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Failed to fetch history'], 500);
    }
}

function handleExportSchedule($pdo, $method) {
    if ($method !== 'GET') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $historyId = sanitizeInput($_GET['history_id'] ?? 0, 'int');
    $format = sanitizeInput($_GET['format'] ?? 'json');
    
    if (!$historyId) {
        jsonResponse(['success' => false, 'error' => 'History ID required'], 400);
    }
    
    try {
        $stmt = $pdo->prepare('SELECT * FROM schedule_history WHERE id = ?');
        $stmt->execute([$historyId]);
        $schedule = $stmt->fetch();
        
        if (!$schedule) {
            jsonResponse(['success' => false, 'error' => 'Schedule not found'], 404);
        }
        
        $scheduleData = json_decode($schedule['schedule_data'], true);
        
        if ($format === 'csv') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="schedule_' . $historyId . '.csv"');
            
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Task ID', 'Task Name', 'Worker', 'Start', 'Finish', 'Duration', 'Priority', 'Cost', 'Critical', 'Slack']);
            
            foreach ($scheduleData as $task) {
                fputcsv($output, [
                    $task['task_id'],
                    $task['task_name'],
                    $task['worker'],
                    $task['start'],
                    $task['finish'],
                    $task['duration'],
                    $task['priority'],
                    $task['cost'],
                    $task['critical'] ? 'Yes' : 'No',
                    $task['slack']
                ]);
            }
            
            fclose($output);
            exit;
        } else {
            jsonResponse(['success' => true, 'schedule' => $scheduleData]);
        }
        
    } catch (Exception $e) {
        logError("Export error: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Export failed'], 500);
    }
}

function handleAnalytics($pdo, $method) {
    if ($method !== 'GET') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    
    $projectId = sanitizeInput($_GET['project_id'] ?? 1, 'int') ?: 1;
    
    try {
        // Task statistics
        $stmt = $pdo->prepare('
            SELECT 
                COUNT(*) as total_tasks,
                AVG(duration) as avg_duration,
                SUM(estimated_cost) as total_cost,
                priority,
                COUNT(*) as count_by_priority
            FROM tasks 
            WHERE project_id = ? 
            GROUP BY priority
        ');
        $stmt->execute([$projectId]);
        $taskStats = $stmt->fetchAll();
        
        // Schedule performance over time
        $stmt = $pdo->prepare('
            SELECT 
                algorithm_used,
                AVG(makespan) as avg_makespan,
                AVG(num_workers) as avg_workers,
                COUNT(*) as run_count,
                DATE(created_at) as run_date
            FROM schedule_history 
            WHERE project_id = ? 
            GROUP BY algorithm_used, DATE(created_at)
            ORDER BY created_at DESC
            LIMIT 30
        ');
        $stmt->execute([$projectId]);
        $performanceStats = $stmt->fetchAll();
        
        jsonResponse([
            'success' => true,
            'analytics' => [
                'task_statistics' => $taskStats,
                'performance_statistics' => $performanceStats
            ]
        ]);
        
    } catch (Exception $e) {
        logError("Analytics error: " . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'Analytics failed'], 500);
    }
}
?>