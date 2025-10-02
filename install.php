<?php
/**
 * Installation and Setup Script
 * Helps users set up the task scheduler application
 */

// Check if this is a fresh installation
$configExists = file_exists('config.php');
$dbConnected = false;

if ($configExists) {
    try {
        require_once 'config.php';
        $pdo = getPDO();
        $dbConnected = true;
    } catch (Exception $e) {
        $dbError = $e->getMessage();
    }
}

// Check database tables
$tablesExist = false;
if ($dbConnected) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'projects'");
        $tablesExist = $stmt->rowCount() > 0;
    } catch (Exception $e) {
        // Tables don't exist
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Scheduler - Installation</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            line-height: 1.6;
            background: #f8fafc;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .status {
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
        }
        .success { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .warning { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }
        .info { background: #dbeafe; color: #1e40af; border: 1px solid #3b82f6; }
        .btn {
            background: #4f46e5;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem 0.5rem 0.5rem 0;
        }
        .btn:hover { background: #4338ca; }
        .btn-outline {
            background: transparent;
            color: #4f46e5;
            border: 1px solid #4f46e5;
        }
        .btn-outline:hover {
            background: #4f46e5;
            color: white;
        }
        code {
            background: #f1f5f9;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .step {
            margin: 2rem 0;
            padding: 1rem;
            border-left: 4px solid #4f46e5;
            background: #f8fafc;
        }
        ul {
            margin: 1rem 0;
            padding-left: 2rem;
        }
        li {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Task Scheduler - Installation</h1>
        <p>Welcome to the Advanced Task Scheduler setup. This page will guide you through the installation process.</p>
        
        <!-- System Requirements Check -->
        <div class="step">
            <h2>System Requirements</h2>
            <ul>
                <li>✅ PHP <?= phpversion() ?> (Requirement: PHP 7.4+)</li>
                <li><?= extension_loaded('pdo_mysql') ? '✅' : '❌' ?> MySQL PDO Extension</li>
                <li><?= extension_loaded('json') ? '✅' : '❌' ?> JSON Extension</li>
                <li><?= is_writable(__DIR__) ? '✅' : '❌' ?> Directory Write Permissions</li>
            </ul>
        </div>
        
        <!-- Database Connection Status -->
        <div class="step">
            <h2>Database Connection</h2>
            <?php if ($configExists && $dbConnected): ?>
                <div class="status success">
                    ✅ Database connection successful
                </div>
            <?php elseif ($configExists): ?>
                <div class="status error">
                    ❌ Database connection failed: <?= htmlspecialchars($dbError ?? 'Unknown error') ?>
                </div>
            <?php else: ?>
                <div class="status warning">
                    ⚠️ Configuration file not found
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Database Tables Status -->
        <div class="step">
            <h2>Database Tables</h2>
            <?php if ($tablesExist): ?>
                <div class="status success">
                    ✅ Database tables exist and are ready
                </div>
            <?php elseif ($dbConnected): ?>
                <div class="status warning">
                    ⚠️ Database connected but tables not found. Please import the SQL file.
                </div>
            <?php else: ?>
                <div class="status info">
                    ℹ️ Database tables will be created after database connection is established
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Installation Steps -->
        <div class="step">
            <h2>Installation Steps</h2>
            
            <?php if (!$configExists): ?>
                <div class="status info">
                    <h3>Step 1: Configure Database</h3>
                    <p>Edit the <code>config.php</code> file with your database credentials:</p>
                    <pre><code>define('DB_HOST', 'localhost');
define('DB_NAME', 'task_scheduler');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');</code></pre>
                </div>
            <?php endif; ?>
            
            <?php if (!$tablesExist): ?>
                <div class="status info">
                    <h3>Step <?= !$configExists ? '2' : '1' ?>: Import Database Schema</h3>
                    <p>Import the SQL file to create the necessary tables:</p>
                    <ul>
                        <li><strong>Using phpMyAdmin:</strong> Import <code>task_scheduler_sample.sql</code></li>
                        <li><strong>Using command line:</strong> <code>mysql -u root &lt; task_scheduler_sample.sql</code></li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($configExists && $dbConnected && $tablesExist): ?>
                <div class="status success">
                    <h3>🎉 Installation Complete!</h3>
                    <p>Your Task Scheduler is ready to use. You can now:</p>
                    <ul>
                        <li>Create new projects and tasks</li>
                        <li>Define task dependencies</li>
                        <li>Run scheduling algorithms</li>
                        <li>View analytics and reports</li>
                    </ul>
                    <a href="index.php" class="btn">Launch Task Scheduler</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Additional Information -->
        <div class="step">
            <h2>Additional Information</h2>
            <ul>
                <li><strong>Sample Data:</strong> The SQL file includes sample projects and tasks to get you started</li>
                <li><strong>Security:</strong> CSRF tokens and input validation are enabled by default</li>
                <li><strong>Logging:</strong> Error logs are stored in the <code>logs/</code> directory</li>
                <li><strong>Maintenance:</strong> Use <code>maintenance.php</code> for database cleanup</li>
            </ul>
        </div>
        
        <!-- Documentation Links -->
        <div class="step">
            <h2>Documentation & Support</h2>
            <ul>
                <li><a href="README.md" class="btn btn-outline">📖 Read Documentation</a></li>
                <li><a href="maintenance.php" class="btn btn-outline">🔧 Database Maintenance</a></li>
            </ul>
        </div>
        
        <!-- Version Information -->
        <div style="text-align: center; margin-top: 2rem; color: #64748b; font-size: 0.875rem;">
            <p>Advanced Task Scheduler v2.0.0 • Built with PHP, MySQL & JavaScript</p>
        </div>
    </div>
</body>
</html>