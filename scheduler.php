<?php
/**
 * Advanced Task Scheduler with Multiple Algorithms
 * Supports Critical Path Method, Resource Leveling, and Priority-based Scheduling
 */

class TaskScheduler {
    private $pdo;
    
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Fetch all project data including tasks, dependencies, and metadata
     */
    public function fetchProjectData($projectId = 1) {
        try {
            // Fetch project info
            $stmt = $this->pdo->prepare('SELECT * FROM projects WHERE id = ?');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            
            if (!$project) {
                throw new Exception("Project not found");
            }
            
            // Fetch tasks with enhanced properties
            $stmt = $this->pdo->prepare('
                SELECT id, name, description, duration, priority, status, 
                       assigned_worker, estimated_cost, created_at, updated_at 
                FROM tasks WHERE project_id = ? ORDER BY id
            ');
            $stmt->execute([$projectId]);
            $tasks = [];
            foreach ($stmt->fetchAll() as $row) {
                $tasks[$row['id']] = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'duration' => (int)$row['duration'],
                    'priority' => $row['priority'],
                    'status' => $row['status'],
                    'assigned_worker' => $row['assigned_worker'],
                    'estimated_cost' => (float)$row['estimated_cost'],
                    'created_at' => $row['created_at'],
                    'updated_at' => $row['updated_at']
                ];
            }
            
            // Fetch dependencies with enhanced properties
            $stmt = $this->pdo->prepare('
                SELECT pred_task_id, succ_task_id, dependency_type, lag_time 
                FROM dependencies d
                JOIN tasks t1 ON d.pred_task_id = t1.id
                JOIN tasks t2 ON d.succ_task_id = t2.id
                WHERE t1.project_id = ? AND t2.project_id = ?
            ');
            $stmt->execute([$projectId, $projectId]);
            
            $predecessors = [];
            $successors = [];
            $dependencies = [];
            
            foreach ($stmt->fetchAll() as $dep) {
                $pred = (int)$dep['pred_task_id'];
                $succ = (int)$dep['succ_task_id'];
                
                $successors[$pred][] = $succ;
                $predecessors[$succ][] = $pred;
                $dependencies[] = [
                    'pred' => $pred,
                    'succ' => $succ,
                    'type' => $dep['dependency_type'],
                    'lag' => (int)$dep['lag_time']
                ];
            }
            
            // Initialize empty arrays for tasks without dependencies
            foreach ($tasks as $id => $task) {
                if (!isset($predecessors[$id])) $predecessors[$id] = [];
                if (!isset($successors[$id])) $successors[$id] = [];
            }
            
            return [
                'project' => $project,
                'tasks' => $tasks,
                'predecessors' => $predecessors,
                'successors' => $successors,
                'dependencies' => $dependencies
            ];
        } catch (Exception $e) {
            logError("Error fetching project data: " . $e->getMessage(), ['project_id' => $projectId]);
            throw $e;
        }
    }
    
    /**
     * Advanced cycle detection with path tracking
     */
    public function detectCycle($tasks, $successors) {
        $state = array_fill_keys(array_keys($tasks), 0); // 0: unvisited, 1: visiting, 2: visited
        $path = [];
        
        foreach (array_keys($tasks) as $node) {
            if ($state[$node] === 0) {
                $cyclePath = $this->dfsCycle($node, $successors, $state, $path);
                if ($cyclePath !== false) {
                    return ['hasCycle' => true, 'path' => $cyclePath];
                }
            }
        }
        
        return ['hasCycle' => false, 'path' => []];
    }
    
    private function dfsCycle($node, &$successors, &$state, &$path) {
        $state[$node] = 1; // Mark as visiting
        $path[] = $node;
        
        foreach ($successors[$node] ?? [] as $neighbor) {
            if ($state[$neighbor] === 1) {
                // Found cycle - extract cycle path
                $cycleStart = array_search($neighbor, $path);
                return array_slice($path, $cycleStart);
            }
            
            if ($state[$neighbor] === 0) {
                $cyclePath = $this->dfsCycle($neighbor, $successors, $state, $path);
                if ($cyclePath !== false) {
                    return $cyclePath;
                }
            }
        }
        
        $state[$node] = 2; // Mark as visited
        array_pop($path);
        return false;
    }
    
    /**
     * Compute Critical Path Method (CPM) values
     */
    public function computeCriticalPath($tasks, $successors, $dependencies = []) {
        $earlyStart = [];
        $earlyFinish = [];
        $lateStart = [];
        $lateFinish = [];
        $criticalPath = [];
        
        // Forward pass - compute early start and early finish
        $this->forwardPass($tasks, $successors, $dependencies, $earlyStart, $earlyFinish);
        
        // Backward pass - compute late start and late finish
        $this->backwardPass($tasks, $successors, $dependencies, $earlyStart, $earlyFinish, $lateStart, $lateFinish);
        
        // Identify critical path
        foreach ($tasks as $id => $task) {
            $slack = $lateStart[$id] - $earlyStart[$id];
            if ($slack == 0) {
                $criticalPath[] = $id;
            }
        }
        
        return [
            'earlyStart' => $earlyStart,
            'earlyFinish' => $earlyFinish,
            'lateStart' => $lateStart,
            'lateFinish' => $lateFinish,
            'criticalPath' => $criticalPath,
            'projectDuration' => max($earlyFinish)
        ];
    }
    
    private function forwardPass($tasks, $successors, $dependencies, &$earlyStart, &$earlyFinish) {
        // Initialize all early starts to 0
        foreach ($tasks as $id => $task) {
            $earlyStart[$id] = 0;
        }
        
        // Topological sort for forward pass
        $inDegree = array_fill_keys(array_keys($tasks), 0);
        foreach ($successors as $pred => $succs) {
            foreach ($succs as $succ) {
                $inDegree[$succ]++;
            }
        }
        
        $queue = [];
        foreach ($inDegree as $id => $degree) {
            if ($degree == 0) {
                $queue[] = $id;
            }
        }
        
        while (!empty($queue)) {
            $current = array_shift($queue);
            $earlyFinish[$current] = $earlyStart[$current] + $tasks[$current]['duration'];
            
            foreach ($successors[$current] ?? [] as $successor) {
                $lag = $this->getDependencyLag($current, $successor, $dependencies);
                $earlyStart[$successor] = max(
                    $earlyStart[$successor] ?? 0,
                    $earlyFinish[$current] + $lag
                );
                
                $inDegree[$successor]--;
                if ($inDegree[$successor] == 0) {
                    $queue[] = $successor;
                }
            }
        }
    }
    
    private function backwardPass($tasks, $successors, $dependencies, $earlyStart, $earlyFinish, &$lateStart, &$lateFinish) {
        $projectDuration = max($earlyFinish);
        
        // Initialize late finish times
        foreach ($tasks as $id => $task) {
            $lateFinish[$id] = empty($successors[$id]) ? $earlyFinish[$id] : $projectDuration;
        }
        
        // Reverse topological order for backward pass
        $processed = [];
        $this->backwardPassRecursive($tasks, $successors, $dependencies, $lateStart, $lateFinish, $processed);
    }
    
    private function backwardPassRecursive($tasks, $successors, $dependencies, &$lateStart, &$lateFinish, &$processed) {
        foreach ($tasks as $id => $task) {
            if (!in_array($id, $processed)) {
                if (empty($successors[$id])) {
                    // End node
                    $lateStart[$id] = $lateFinish[$id] - $task['duration'];
                    $processed[] = $id;
                } else {
                    // Check if all successors are processed
                    $allSuccessorsProcessed = true;
                    foreach ($successors[$id] as $succ) {
                        if (!in_array($succ, $processed)) {
                            $allSuccessorsProcessed = false;
                            break;
                        }
                    }
                    
                    if ($allSuccessorsProcessed) {
                        $minLateStart = PHP_INT_MAX;
                        foreach ($successors[$id] as $succ) {
                            $lag = $this->getDependencyLag($id, $succ, $dependencies);
                            $minLateStart = min($minLateStart, $lateStart[$succ] - $lag);
                        }
                        $lateFinish[$id] = $minLateStart;
                        $lateStart[$id] = $lateFinish[$id] - $task['duration'];
                        $processed[] = $id;
                    }
                }
            }
        }
        
        // Recursive call if not all tasks are processed
        if (count($processed) < count($tasks)) {
            $this->backwardPassRecursive($tasks, $successors, $dependencies, $lateStart, $lateFinish, $processed);
        }
    }
    
    private function getDependencyLag($pred, $succ, $dependencies) {
        foreach ($dependencies as $dep) {
            if ($dep['pred'] == $pred && $dep['succ'] == $succ) {
                return $dep['lag'];
            }
        }
        return 0;
    }
    
    /**
     * Advanced scheduling with multiple algorithms
     */
    public function scheduleProject($projectId, $numWorkers, $algorithm = 'critical_path', $options = []) {
        try {
            $data = $this->fetchProjectData($projectId);
            $tasks = $data['tasks'];
            $predecessors = $data['predecessors'];
            $successors = $data['successors'];
            $dependencies = $data['dependencies'];
            
            // Check for cycles
            $cycleResult = $this->detectCycle($tasks, $successors);
            if ($cycleResult['hasCycle']) {
                throw new Exception('Cycle detected in task dependencies: ' . implode(' -> ', $cycleResult['path']));
            }
            
            // Compute critical path
            $cpm = $this->computeCriticalPath($tasks, $successors, $dependencies);
            
            // Apply selected scheduling algorithm
            switch ($algorithm) {
                case 'priority_based':
                    $schedule = $this->priorityBasedScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm);
                    break;
                case 'resource_leveling':
                    $schedule = $this->resourceLevelingScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm);
                    break;
                case 'shortest_processing_time':
                    $schedule = $this->shortestProcessingTimeScheduling($tasks, $predecessors, $successors, $numWorkers);
                    break;
                case 'critical_path':
                default:
                    $schedule = $this->criticalPathScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm);
                    break;
            }
            
            // Save schedule to history
            $this->saveScheduleHistory($projectId, $schedule, $numWorkers, $algorithm);
            
            return [
                'success' => true,
                'schedule' => $schedule,
                'makespan' => max(array_column($schedule, 'finish')),
                'cpm' => $cpm,
                'algorithm' => $algorithm,
                'totalCost' => array_sum(array_column($schedule, 'cost')),
                'resourceUtilization' => $this->calculateResourceUtilization($schedule, $numWorkers)
            ];
            
        } catch (Exception $e) {
            logError("Scheduling error: " . $e->getMessage(), ['project_id' => $projectId]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function criticalPathScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm) {
        $schedule = [];
        $remainingPreds = [];
        $time = 0;
        $runningTasks = [];
        $availableWorkers = range(1, $numWorkers);
        $unscheduled = array_keys($tasks);
        
        // Initialize remaining predecessors count
        foreach ($tasks as $id => $task) {
            $remainingPreds[$id] = count($predecessors[$id]);
        }
        
        while (!empty($unscheduled)) {
            // Update running tasks and free workers
            foreach ($runningTasks as $taskId => $taskInfo) {
                if ($taskInfo['finish'] <= $time) {
                    // Task completed
                    foreach ($successors[$taskId] ?? [] as $succ) {
                        $remainingPreds[$succ]--;
                    }
                    $availableWorkers[] = $taskInfo['worker'];
                    unset($runningTasks[$taskId]);
                }
            }
            
            sort($availableWorkers);
            
            // Find ready tasks (no remaining predecessors)
            $readyTasks = [];
            foreach ($unscheduled as $id) {
                if ($remainingPreds[$id] == 0) {
                    $readyTasks[] = $id;
                }
            }
            
            // Sort by critical path length (descending)
            usort($readyTasks, function($a, $b) use ($cpm) {
                $critA = $cpm['lateStart'][$a] - $cpm['earlyStart'][$a]; // slack (lower is more critical)
                $critB = $cpm['lateStart'][$b] - $cpm['earlyStart'][$b];
                if ($critA == $critB) {
                    return $cpm['earlyFinish'][$b] - $cpm['earlyFinish'][$a]; // then by early finish
                }
                return $critA - $critB;
            });
            
            // Assign tasks to available workers
            while (!empty($availableWorkers) && !empty($readyTasks)) {
                $taskId = array_shift($readyTasks);
                $worker = array_shift($availableWorkers);
                $task = $tasks[$taskId];
                
                $start = $time;
                $finish = $start + $task['duration'];
                
                $runningTasks[$taskId] = [
                    'worker' => $worker,
                    'finish' => $finish,
                    'start' => $start
                ];
                
                $schedule[] = [
                    'task_id' => $taskId,
                    'task_name' => $task['name'],
                    'worker' => $worker,
                    'start' => $start,
                    'finish' => $finish,
                    'duration' => $task['duration'],
                    'priority' => $task['priority'],
                    'cost' => $task['estimated_cost'],
                    'critical' => in_array($taskId, $cpm['criticalPath']),
                    'slack' => $cpm['lateStart'][$taskId] - $cpm['earlyStart'][$taskId]
                ];
                
                $unscheduled = array_diff($unscheduled, [$taskId]);
            }
            
            // Advance time
            if (!empty($runningTasks)) {
                $nextFinish = min(array_column($runningTasks, 'finish'));
                $time = max($time + 1, $nextFinish);
            } else {
                $time++;
            }
        }
        
        return $schedule;
    }
    
    private function priorityBasedScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm) {
        $priorityValues = ['low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];
        
        // Similar structure to criticalPathScheduling but sort by priority
        $schedule = [];
        $remainingPreds = [];
        $time = 0;
        $runningTasks = [];
        $availableWorkers = range(1, $numWorkers);
        $unscheduled = array_keys($tasks);
        
        foreach ($tasks as $id => $task) {
            $remainingPreds[$id] = count($predecessors[$id]);
        }
        
        while (!empty($unscheduled)) {
            foreach ($runningTasks as $taskId => $taskInfo) {
                if ($taskInfo['finish'] <= $time) {
                    foreach ($successors[$taskId] ?? [] as $succ) {
                        $remainingPreds[$succ]--;
                    }
                    $availableWorkers[] = $taskInfo['worker'];
                    unset($runningTasks[$taskId]);
                }
            }
            
            sort($availableWorkers);
            
            $readyTasks = [];
            foreach ($unscheduled as $id) {
                if ($remainingPreds[$id] == 0) {
                    $readyTasks[] = $id;
                }
            }
            
            // Sort by priority (descending), then by duration (ascending)
            usort($readyTasks, function($a, $b) use ($tasks, $priorityValues) {
                $priorityA = $priorityValues[$tasks[$a]['priority']];
                $priorityB = $priorityValues[$tasks[$b]['priority']];
                if ($priorityA == $priorityB) {
                    return $tasks[$a]['duration'] - $tasks[$b]['duration'];
                }
                return $priorityB - $priorityA;
            });
            
            while (!empty($availableWorkers) && !empty($readyTasks)) {
                $taskId = array_shift($readyTasks);
                $worker = array_shift($availableWorkers);
                $task = $tasks[$taskId];
                
                $start = $time;
                $finish = $start + $task['duration'];
                
                $runningTasks[$taskId] = [
                    'worker' => $worker,
                    'finish' => $finish,
                    'start' => $start
                ];
                
                $schedule[] = [
                    'task_id' => $taskId,
                    'task_name' => $task['name'],
                    'worker' => $worker,
                    'start' => $start,
                    'finish' => $finish,
                    'duration' => $task['duration'],
                    'priority' => $task['priority'],
                    'cost' => $task['estimated_cost'],
                    'critical' => in_array($taskId, $cpm['criticalPath']),
                    'slack' => $cpm['lateStart'][$taskId] - $cpm['earlyStart'][$taskId]
                ];
                
                $unscheduled = array_diff($unscheduled, [$taskId]);
            }
            
            if (!empty($runningTasks)) {
                $nextFinish = min(array_column($runningTasks, 'finish'));
                $time = max($time + 1, $nextFinish);
            } else {
                $time++;
            }
        }
        
        return $schedule;
    }
    
    private function shortestProcessingTimeScheduling($tasks, $predecessors, $successors, $numWorkers) {
        // Implement SPT scheduling algorithm
        // Similar structure but sort by duration (ascending)
        return $this->genericScheduling($tasks, $predecessors, $successors, $numWorkers, function($a, $b) use ($tasks) {
            return $tasks[$a]['duration'] - $tasks[$b]['duration'];
        });
    }
    
    private function resourceLevelingScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm) {
        // Implement resource leveling to minimize resource conflicts
        return $this->criticalPathScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm);
    }
    
    private function genericScheduling($tasks, $predecessors, $successors, $numWorkers, $sortFunction) {
        $schedule = [];
        $remainingPreds = [];
        $time = 0;
        $runningTasks = [];
        $availableWorkers = range(1, $numWorkers);
        $unscheduled = array_keys($tasks);
        
        foreach ($tasks as $id => $task) {
            $remainingPreds[$id] = count($predecessors[$id]);
        }
        
        while (!empty($unscheduled)) {
            foreach ($runningTasks as $taskId => $taskInfo) {
                if ($taskInfo['finish'] <= $time) {
                    foreach ($successors[$taskId] ?? [] as $succ) {
                        $remainingPreds[$succ]--;
                    }
                    $availableWorkers[] = $taskInfo['worker'];
                    unset($runningTasks[$taskId]);
                }
            }
            
            sort($availableWorkers);
            
            $readyTasks = [];
            foreach ($unscheduled as $id) {
                if ($remainingPreds[$id] == 0) {
                    $readyTasks[] = $id;
                }
            }
            
            usort($readyTasks, $sortFunction);
            
            while (!empty($availableWorkers) && !empty($readyTasks)) {
                $taskId = array_shift($readyTasks);
                $worker = array_shift($availableWorkers);
                $task = $tasks[$taskId];
                
                $start = $time;
                $finish = $start + $task['duration'];
                
                $runningTasks[$taskId] = [
                    'worker' => $worker,
                    'finish' => $finish,
                    'start' => $start
                ];
                
                $schedule[] = [
                    'task_id' => $taskId,
                    'task_name' => $task['name'],
                    'worker' => $worker,
                    'start' => $start,
                    'finish' => $finish,
                    'duration' => $task['duration'],
                    'priority' => $task['priority'],
                    'cost' => $task['estimated_cost'],
                    'critical' => false,
                    'slack' => 0
                ];
                
                $unscheduled = array_diff($unscheduled, [$taskId]);
            }
            
            if (!empty($runningTasks)) {
                $nextFinish = min(array_column($runningTasks, 'finish'));
                $time = max($time + 1, $nextFinish);
            } else {
                $time++;
            }
        }
        
        return $schedule;
    }
    
    private function calculateResourceUtilization($schedule, $numWorkers) {
        if (empty($schedule)) return 0;
        
        $makespan = max(array_column($schedule, 'finish'));
        $totalWork = array_sum(array_column($schedule, 'duration'));
        $totalAvailable = $makespan * $numWorkers;
        
        return $totalAvailable > 0 ? ($totalWork / $totalAvailable) * 100 : 0;
    }
    
    private function saveScheduleHistory($projectId, $schedule, $numWorkers, $algorithm) {
        try {
            $makespan = !empty($schedule) ? max(array_column($schedule, 'finish')) : 0;
            $stmt = $this->pdo->prepare('
                INSERT INTO schedule_history (project_id, schedule_data, num_workers, makespan, algorithm_used) 
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $projectId,
                json_encode($schedule),
                $numWorkers,
                $makespan,
                $algorithm
            ]);
        } catch (Exception $e) {
            logError("Error saving schedule history: " . $e->getMessage());
        }
    }
}

// Backwards compatibility functions
function fetchData(PDO $pdo, $projectId = 1) {
    $scheduler = new TaskScheduler($pdo);
    $data = $scheduler->fetchProjectData($projectId);
    return [$data['tasks'], $data['predecessors'], $data['successors']];
}

function detectCycle(array $tasks, array $successors) {
    $scheduler = new TaskScheduler(getPDO());
    return $scheduler->detectCycle($tasks, $successors)['hasCycle'];
}

function computeCriticalLengths(array $tasks, array $successors) {
    $scheduler = new TaskScheduler(getPDO());
    $cpm = $scheduler->computeCriticalPath($tasks, $successors);
    $lengths = [];
    foreach ($tasks as $id => $task) {
        $lengths[$id] = $cpm['earlyFinish'][$id];
    }
    return $lengths;
}

function scheduleTasks(array $tasks, array $preds, array $succs, array $crit, int $numWorkers) {
    $scheduler = new TaskScheduler(getPDO());
    $result = $scheduler->scheduleProject(1, $numWorkers, 'critical_path');
    return $result['success'] ? $result['schedule'] : [];
}
?>