<?php
/**
 * Database Migration and Maintenance Utilities
 */

require_once 'config.php';

class DatabaseMaintenance {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getPDO();
    }
    
    /**
     * Clean up old schedule history (older than 90 days)
     */
    public function cleanupOldHistory() {
        $stmt = $this->pdo->prepare('
            DELETE FROM schedule_history 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
        ');
        $deleted = $stmt->execute();
        $rowCount = $stmt->rowCount();
        
        logError("Cleaned up $rowCount old schedule history records");
        return $rowCount;
    }
    
    /**
     * Optimize database tables
     */
    public function optimizeTables() {
        $tables = ['projects', 'tasks', 'dependencies', 'schedule_history', 'execution_logs'];
        
        foreach ($tables as $table) {
            $this->pdo->exec("OPTIMIZE TABLE $table");
        }
        
        logError("Database tables optimized");
    }
    
    /**
     * Get database statistics
     */
    public function getDatabaseStats() {
        $stats = [];
        
        $tables = ['projects', 'tasks', 'dependencies', 'schedule_history', 'execution_logs'];
        
        foreach ($tables as $table) {
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            $stats[$table] = $result['count'];
        }
        
        return $stats;
    }
    
    /**
     * Check for orphaned dependencies
     */
    public function checkOrphanedDependencies() {
        $stmt = $this->pdo->query('
            SELECT d.id, d.pred_task_id, d.succ_task_id 
            FROM dependencies d
            LEFT JOIN tasks t1 ON d.pred_task_id = t1.id
            LEFT JOIN tasks t2 ON d.succ_task_id = t2.id
            WHERE t1.id IS NULL OR t2.id IS NULL
        ');
        
        return $stmt->fetchAll();
    }
    
    /**
     * Fix orphaned dependencies
     */
    public function fixOrphanedDependencies() {
        $stmt = $this->pdo->prepare('
            DELETE d FROM dependencies d
            LEFT JOIN tasks t1 ON d.pred_task_id = t1.id
            LEFT JOIN tasks t2 ON d.succ_task_id = t2.id
            WHERE t1.id IS NULL OR t2.id IS NULL
        ');
        
        $stmt->execute();
        $rowCount = $stmt->rowCount();
        
        logError("Fixed $rowCount orphaned dependencies");
        return $rowCount;
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $maintenance = new DatabaseMaintenance();
    
    echo "Database Maintenance Utility\n";
    echo "============================\n\n";
    
    // Show stats
    echo "Current Database Statistics:\n";
    $stats = $maintenance->getDatabaseStats();
    foreach ($stats as $table => $count) {
        echo "  $table: $count records\n";
    }
    echo "\n";
    
    // Check for issues
    $orphaned = $maintenance->checkOrphanedDependencies();
    if (!empty($orphaned)) {
        echo "Found " . count($orphaned) . " orphaned dependencies\n";
        echo "Run with --fix to repair\n\n";
    }
    
    // Handle command line arguments
    if (isset($argv[1])) {
        switch ($argv[1]) {
            case '--cleanup':
                $cleaned = $maintenance->cleanupOldHistory();
                echo "Cleaned up $cleaned old history records\n";
                break;
                
            case '--optimize':
                $maintenance->optimizeTables();
                echo "Database tables optimized\n";
                break;
                
            case '--fix':
                $fixed = $maintenance->fixOrphanedDependencies();
                echo "Fixed $fixed orphaned dependencies\n";
                break;
                
            case '--all':
                $cleaned = $maintenance->cleanupOldHistory();
                $fixed = $maintenance->fixOrphanedDependencies();
                $maintenance->optimizeTables();
                echo "Maintenance completed:\n";
                echo "  - Cleaned $cleaned history records\n";
                echo "  - Fixed $fixed dependencies\n";
                echo "  - Optimized all tables\n";
                break;
                
            default:
                echo "Usage: php maintenance.php [--cleanup|--optimize|--fix|--all]\n";
        }
    }
}
?>