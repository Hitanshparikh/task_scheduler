# Advanced Task Scheduler - Project Management System

A modern, feature-rich task scheduling application built with PHP, MySQL, and vanilla JavaScript. This system provides comprehensive project management capabilities with advanced scheduling algorithms, critical path analysis, and resource optimization.

## 🚀 Features

### Core Functionality
- **Multi-Project Management**: Support for multiple projects with separate task sets
- **Advanced Task Management**: Create, edit, delete tasks with priorities, costs, and descriptions
- **Flexible Dependencies**: Support for different dependency types (Finish-to-Start, Start-to-Start, etc.)
- **Multiple Scheduling Algorithms**:
  - Critical Path Method (CPM)
  - Priority-Based Scheduling
  - Resource Leveling
  - Shortest Processing Time (SPT)

### User Interface
- **Modern, Responsive Design**: Professional UI that works on all device sizes
- **Dark/Light Theme Support**: Toggle between themes with system preference detection
- **Interactive Gantt Charts**: Visual project timeline with color-coded priorities
- **Real-time Dashboard**: Project statistics and quick action buttons
- **Tabbed Navigation**: Organized interface with Dashboard, Tasks, Dependencies, Scheduler, Analytics, and History tabs

### Advanced Features
- **Critical Path Analysis**: Identify project bottlenecks and critical tasks
- **Resource Utilization Tracking**: Monitor worker efficiency and allocation
- **Schedule History**: Track and compare different scheduling runs
- **Data Export**: Export schedules in CSV and JSON formats
- **Analytics Dashboard**: Project metrics and performance visualizations
- **CSRF Protection**: Secure API endpoints with token validation
- **Error Handling**: Comprehensive error logging and user feedback

## 📋 Requirements

- **Web Server**: Apache (XAMPP recommended)
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Browser**: Modern browser with JavaScript enabled

## 🛠️ Installation

1. **Clone or Download** the project to your web server directory:
   ```
   C:\xampp\htdocs\task_scheduler\
   ```

2. **Import Database Schema**:
   ```bash
   # Using MySQL command line
   mysql -u root < task_scheduler_sample.sql
   
   # Or import via phpMyAdmin
   ```

3. **Configure Database Connection**:
   Edit `config.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'task_scheduler');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Set Permissions**:
   Ensure the `logs/` directory is writable by the web server.

5. **Access the Application**:
   Navigate to `http://localhost/task_scheduler/` in your browser.

## 📊 Database Schema

### Tables Overview
- **projects**: Project information and metadata
- **tasks**: Individual tasks with properties like duration, priority, cost
- **dependencies**: Task relationships with different dependency types
- **schedule_history**: Historical scheduling results
- **execution_logs**: Task execution tracking

### Key Features
- **Foreign Key Constraints**: Maintain data integrity
- **JSON Storage**: Flexible storage for schedule data
- **Indexing**: Optimized queries for better performance
- **Cascade Deletion**: Automatic cleanup of related data

## 🎯 Usage Guide

### Getting Started
1. **Create a New Project**: Use the "New Project" button on the dashboard
2. **Add Tasks**: Navigate to the Tasks tab and add your project tasks
3. **Define Dependencies**: Set up task relationships in the Dependencies tab
4. **Run Scheduler**: Choose your algorithm and worker count in the Scheduler tab
5. **Analyze Results**: Review the Gantt chart, critical path, and metrics

### Scheduling Algorithms

#### Critical Path Method (CPM)
- Identifies the longest path through the project
- Prioritizes critical tasks that cannot be delayed
- Best for projects where time is the primary constraint

#### Priority-Based Scheduling
- Schedules high-priority tasks first
- Balances priority with task duration
- Ideal for projects with varying task importance

#### Resource Leveling
- Minimizes resource conflicts and over-allocation
- Smooths resource usage over time
- Best for projects with limited resources

#### Shortest Processing Time (SPT)
- Schedules shortest tasks first
- Maximizes task completion rate
- Good for maintaining team morale and momentum

### Best Practices
1. **Define Clear Dependencies**: Establish realistic task relationships
2. **Set Appropriate Priorities**: Use the priority system effectively
3. **Regular Schedule Updates**: Re-run scheduling as projects evolve
4. **Monitor Critical Path**: Pay special attention to critical tasks
5. **Track Resource Utilization**: Optimize worker allocation

## 🔧 Configuration Options

### Application Settings (config.php)
```php
define('MAX_WORKERS', 50);          // Maximum number of workers
define('DEFAULT_WORKERS', 3);       // Default worker count
define('TIMEZONE', 'America/New_York'); // Application timezone
```

### Security Features
- CSRF token validation
- Input sanitization
- SQL injection prevention
- XSS protection
- Error logging

## 📈 API Endpoints

The application provides a comprehensive REST API:

- `GET /api.php?op=projects` - List all projects
- `POST /api.php?op=add_task` - Create new task
- `POST /api.php?op=update_task` - Update existing task
- `POST /api.php?op=run_schedule` - Execute scheduling algorithm
- `GET /api.php?op=analytics` - Get project analytics
- And many more...

## 🎨 Customization

### Themes
The application supports custom themes through CSS variables. Modify the `:root` section in `assets/style.css` to customize colors and spacing.

### Adding New Algorithms
Extend the `TaskScheduler` class in `scheduler.php` to add new scheduling algorithms:
```php
private function myCustomScheduling($tasks, $predecessors, $successors, $numWorkers, $cpm) {
    // Your algorithm implementation
}
```

## 🐛 Troubleshooting

### Common Issues
1. **Database Connection Error**: Check MySQL service and credentials
2. **Invalid CSRF Token**: Fixed - JavaScript now includes CSRF tokens automatically
3. **405 Method Not Allowed**: Fixed - API calls now use correct HTTP methods (GET/POST)
4. **Permission Denied**: Ensure web server has write access to logs directory
5. **JavaScript Errors**: Check browser console and ensure modern browser
6. **Schedule Not Loading**: Verify database has sample data

### Debug Mode
Enable detailed error logging by setting:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 🔄 Updates and Maintenance

### Regular Maintenance
- Monitor the `logs/error.log` file for issues
- Clean up old schedule history periodically
- Backup database regularly
- Update dependencies as needed

### Performance Optimization
- Index frequently queried columns
- Optimize large project scheduling
- Implement caching for static data
- Monitor resource usage

## 🤝 Contributing

We welcome contributions! Areas for improvement:
- Additional scheduling algorithms
- Enhanced analytics and reporting
- Mobile app integration
- API rate limiting
- Advanced user management

## 📄 License

This project is licensed under the MIT License. See the LICENSE file for details.

## 🆘 Support

For support and questions:
1. Check the in-app help documentation
2. Review this README file
3. Check the error logs
4. Submit issues via the project repository

## 🎉 Acknowledgments

Built with modern web technologies and best practices:
- PHP for robust backend processing
- MySQL for reliable data storage
- Vanilla JavaScript for fast frontend performance
- CSS Grid and Flexbox for responsive design
- Critical Path Method implementation
- Professional UI/UX design principles

---

**Version**: 2.0.0  
**Last Updated**: October 2024  
**Compatibility**: PHP 7.4+, MySQL 5.7+, Modern Browsers