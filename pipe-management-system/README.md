# Pipe Management System

A comprehensive PHP + MySQL based Pipe Management System for tracking inventory, assignments, DPRs (Daily Progress Reports), and engineer performance.

## 📁 Project Structure

```
/project-root
│
├── /app
│   ├── /controllers      # Request handlers
│   ├── /models          # Data access layer
│   ├── /views           # HTML templates
│   └── /core            # Core classes (Database, Auth, etc.)
│
├── /config
│   └── database.php     # Database configuration
│
├── /public
│   ├── index.php        # Entry point
│   └── /assets
│       ├── /css         # Stylesheets
│       ├── /js          # JavaScript files
│       └── /images      # Image assets
│
├── /api                 # AJAX endpoints
│   ├── inventory.php
│   └── dpr.php
│
├── /uploads             # User uploaded files
│
├── /storage
│   ├── /logs            # Application logs
│   └── /sessions        # Session files
│
├── /database
│   └── schema.sql       # Database schema
│
└── .htaccess            # URL rewriting
```

## 🚀 Installation Instructions

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (optional)

### Step 1: Database Setup

1. Open phpMyAdmin or MySQL command line
2. Import the database schema:
```bash
mysql -u root -p < database/schema.sql
```

Or manually:
- Create a new database named `pipe_management`
- Import `database/schema.sql` file

### Step 2: Configuration

Edit `config/database.php` and update credentials:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'pipe_management');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 3: File Permissions

Set proper permissions for uploads and storage:

```bash
chmod -R 755 uploads/
chmod -R 755 storage/
chown -R www-data:www-data uploads/
chown -R www-data:www-data storage/
```

### Step 4: Virtual Host (Optional)

Configure Apache virtual host:

```apache
<VirtualHost *:80>
    DocumentRoot "/path/to/pipe-management-system/public"
    <Directory "/path/to/pipe-management-system/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Step 5: Access the Application

Open your browser and navigate to:
- `http://localhost/pipe-management-system/public`
- Or your configured domain

## 🔐 Default Login Credentials

**Important:** Change these passwords immediately after first login!

| Username | Password | Role |
|----------|----------|------|
| admin | admin123 | Administrator |
| engineer1 | engineer123 | Engineer |
| engineer2 | engineer123 | Engineer |
| viewer1 | viewer123 | Viewer |

## 🎯 Features

### 1. Authentication & Authorization
- Secure login/logout with Argon2id password hashing
- Role-based access control (Admin, Engineer, Viewer)
- Session management with security features

### 2. Dashboard
- Real-time KPIs and metrics
- Interactive charts (Chart.js)
- Quick stats and notifications
- Dark/Light mode toggle

### 3. Inventory Management
- Add/Edit/Delete pipe items
- Stock tracking with low-stock alerts
- Categorization by type, material, size
- Vendor management
- Purchase order tracking

### 4. Assignment System
- Assign materials to engineers
- Track issued vs returned items
- GPS location tracking
- Project-based organization

### 5. Daily Progress Reports (DPR)
- Submit daily work reports
- Attach photos
- Record fittings used
- Custom fields support
- Approval workflow
- Stock deduction on approval

### 6. Target Management
- Set daily/weekly/monthly targets
- Track achievement percentage
- Performance analytics

### 7. Reports
- Engineer-wise performance
- Monthly summaries
- Inventory movement
- Export to CSV/PDF

### 8. Audit Logs
- Track all system actions
- User activity monitoring
- Change history

## 🛡️ Security Features

- PDO prepared statements (SQL injection prevention)
- CSRF protection on all forms
- XSS protection with htmlspecialchars
- Argon2id password hashing
- Secure session configuration
- Input validation and sanitization
- Role-based access control

## 📊 Database Schema

### Core Tables:
- `users` - Authentication and roles
- `engineers` - Engineer profiles
- `vendors` - Suppliers
- `inventory_items` - Pipe and fitting stock
- `purchases` - Purchase orders
- `assignments` - Material assignments
- `dprs` - Daily progress reports
- `dpr_fittings` - Consumed materials
- `dpr_photos` - Report attachments
- `targets` - Performance targets
- `audit_logs` - Activity tracking

### Views:
- `view_low_stock_items` - Items below minimum stock
- `view_engineer_performance` - Performance summary
- `view_monthly_dpr_summary` - Monthly DPR stats
- `view_inventory_movement` - Stock movement

### Stored Procedures:
- `sp_approve_dpr` - Approve DPR and deduct stock
- `sp_generate_monthly_report` - Generate monthly report

## 🔧 API Endpoints

### Inventory API (`/api/inventory.php`)
- GET - List all items
- POST - Add new item
- PUT - Update item
- DELETE - Remove item

### DPR API (`/api/dpr.php`)
- GET - List DPRs
- POST - Submit new DPR
- PUT - Update/approve DPR
- DELETE - Remove DPR

## 🎨 UI Features

- Tailwind CSS for styling
- Responsive design (mobile-friendly)
- Dark/Light mode
- Glassmorphism effects
- Smooth animations
- Sidebar navigation
- Interactive charts

## 📝 Development Guidelines

### Code Structure
- Follow MVC pattern
- Use dependency injection
- Keep controllers thin
- Business logic in models
- Reusable components

### Naming Conventions
- Classes: PascalCase
- Methods: camelCase
- Variables: camelCase
- Constants: UPPER_SNAKE_CASE
- Files: lowercase with underscores

### Database
- Use transactions for critical operations
- Always use prepared statements
- Add indexes for frequently queried columns
- Use foreign key constraints

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
- Verify credentials in `config/database.php`
- Ensure MySQL service is running
- Check database exists

**2. Permission Denied**
- Set correct permissions on uploads/ and storage/
- Ensure web server user has write access

**3. Session Issues**
- Check session.save_path in php.ini
- Ensure storage/sessions/ is writable

**4. Upload Failures**
- Check upload_max_filesize in php.ini
- Verify uploads/ directory permissions

## 📄 License

This project is proprietary software. All rights reserved.

## 👥 Support

For issues and questions:
- Check documentation
- Review error logs in storage/logs/
- Contact system administrator

---

**Version:** 1.0.0  
**Last Updated:** 2024  
**PHP Version:** 8.0+  
**MySQL Version:** 8.0+
