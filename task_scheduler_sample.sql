-- Enhanced Task Scheduler Database Schema
CREATE DATABASE IF NOT EXISTS task_scheduler CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE task_scheduler;

DROP TABLE IF EXISTS execution_logs;
DROP TABLE IF EXISTS schedule_history;
DROP TABLE IF EXISTS dependencies;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS projects;

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT DEFAULT 1,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    duration INT NOT NULL DEFAULT 1,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('pending', 'ready', 'running', 'completed', 'failed') DEFAULT 'pending',
    assigned_worker INT,
    estimated_cost DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project_status (project_id, status),
    INDEX idx_priority (priority)
);

CREATE TABLE dependencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pred_task_id INT NOT NULL,
    succ_task_id INT NOT NULL,
    dependency_type ENUM('finish_to_start', 'start_to_start', 'finish_to_finish', 'start_to_finish') DEFAULT 'finish_to_start',
    lag_time INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pred_task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (succ_task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    UNIQUE KEY unique_dependency (pred_task_id, succ_task_id)
);

CREATE TABLE schedule_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    schedule_data JSON,
    num_workers INT,
    makespan INT,
    algorithm_used VARCHAR(100) DEFAULT 'critical_path',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE execution_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    worker_id INT,
    action ENUM('started', 'completed', 'failed', 'paused', 'resumed') NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    INDEX idx_task_timestamp (task_id, timestamp)
);

-- Insert sample data
INSERT INTO projects (name, description) VALUES
('Sample Project', 'A demonstration project showcasing task scheduling capabilities'),
('Web Development', 'Frontend and backend development tasks'),
('Data Migration', 'Database migration and data processing tasks');

-- Insert sample tasks with enhanced properties
INSERT INTO tasks (project_id, name, description, duration, priority, estimated_cost) VALUES
(1, 'Requirements Analysis', 'Analyze and document project requirements', 3, 'high', 1500.00),
(1, 'System Design', 'Create system architecture and design documents', 5, 'high', 2500.00),
(1, 'Database Setup', 'Set up database schema and initial data', 2, 'medium', 800.00),
(1, 'Backend Development', 'Develop core backend functionality', 8, 'high', 4000.00),
(1, 'Frontend Development', 'Create user interface components', 6, 'medium', 3000.00),
(1, 'API Integration', 'Integrate frontend with backend APIs', 4, 'medium', 2000.00),
(1, 'Testing & QA', 'Comprehensive testing and quality assurance', 5, 'high', 2500.00),
(1, 'Deployment', 'Deploy application to production environment', 2, 'critical', 1000.00),
(2, 'UI/UX Design', 'Create wireframes and user interface designs', 4, 'high', 2000.00),
(2, 'React Components', 'Build reusable React components', 6, 'medium', 3000.00),
(2, 'API Development', 'Develop RESTful API endpoints', 5, 'high', 2500.00),
(2, 'Authentication System', 'Implement user authentication and authorization', 3, 'critical', 1500.00);

-- Insert sample dependencies with different types
INSERT INTO dependencies (pred_task_id, succ_task_id, dependency_type, lag_time) VALUES
(1, 2, 'finish_to_start', 0),  -- Requirements -> System Design
(2, 3, 'finish_to_start', 0),  -- System Design -> Database Setup
(2, 4, 'finish_to_start', 1),  -- System Design -> Backend Development (1 day lag)
(3, 4, 'finish_to_start', 0),  -- Database Setup -> Backend Development
(4, 6, 'finish_to_start', 0),  -- Backend Development -> API Integration
(2, 5, 'finish_to_start', 0),  -- System Design -> Frontend Development
(5, 6, 'finish_to_start', 0),  -- Frontend Development -> API Integration
(6, 7, 'finish_to_start', 0),  -- API Integration -> Testing & QA
(7, 8, 'finish_to_start', 0),  -- Testing & QA -> Deployment
(9, 10, 'finish_to_start', 0), -- UI/UX Design -> React Components
(11, 12, 'finish_to_start', 0); -- API Development -> Authentication System

-- Insert sample schedule history
INSERT INTO schedule_history (project_id, schedule_data, num_workers, makespan, algorithm_used) VALUES
(1, '[]', 3, 15, 'critical_path');
