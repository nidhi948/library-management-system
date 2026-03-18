# Library Management System

A complete Full Stack Library Management System built with PHP, MySQL, and Bootstrap 5. This system provides comprehensive library management functionality including book management, member management, issue/return tracking, and visitor management.

## 🚀 Features

### Core Modules
- **Authentication System**: Secure admin login/logout with session management
- **Dashboard**: Overview with statistics and quick actions
- **Book Management**: Add, edit, delete, and search books
- **Member Management**: Manage library members with complete profiles
- **Issue/Return System**: Track book issuance and returns with fine calculation
- **Visitor Management**: Track non-member visitors with entry/exit times
- **Reports Module**: Generate various reports with export functionality
- **Search & Filter**: Dynamic search across all modules

### Key Features
- ✅ Responsive Bootstrap 5 UI
- ✅ Secure authentication with CSRF protection
- ✅ SQL injection prevention with prepared statements
- ✅ Automatic fine calculation for overdue books
- ✅ Real-time visitor tracking
- ✅ Comprehensive reporting with CSV export
- ✅ Search and filter functionality
- ✅ Modern, clean interface
- ✅ Print-friendly layouts

## 📋 System Requirements

- **Web Server**: Apache (XAMPP recommended)
- **PHP**: Version 7.4 or higher
- **Database**: MySQL 5.7 or higher
- **Browser**: Modern browser with JavaScript enabled

## 🛠️ Installation Guide

### Step 1: Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install XAMPP on your system
3. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Database Setup
1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Create a new database named `library_management`
3. Import the `database.sql` file:
   - Click on the `library_management` database
   - Click on "Import" tab
   - Choose the `database.sql` file from the project
   - Click "Go" to import

### Step 3: Project Setup
1. Copy the `library-management-system` folder to your XAMPP htdocs directory:
   - Windows: `C:\xampp\htdocs\`
   - Linux/Mac: `/opt/lampp/htdocs/`

### Step 4: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/library-management-system/auth/login.php`

### Step 5: Login Credentials
- **Username**: `admin`
- **Password**: `admin123`

## 📁 Project Structure

```
library-management-system/
├── config/
│   └── database.php          # Database configuration
├── admin/
│   ├── dashboard.php         # Admin dashboard
│   ├── books.php            # Book management
│   ├── members.php          # Member management
│   ├── issue_return.php     # Issue/return books
│   ├── visitors.php         # Visitor management
│   └── reports.php          # Reports module
├── auth/
│   ├── login.php            # Admin login
│   └── logout.php           # Logout functionality
├── includes/
│   ├── header.php           # Common header and navigation
│   └── footer.php           # Common footer and scripts
├── assets/
│   ├── css/
│   │   └── style.css        # Custom styles
│   ├── js/                  # JavaScript files
│   └── images/              # Image files
├── database.sql             # Database schema and sample data
└── README.md               # This file
```

## 🗄️ Database Schema

The system uses the following tables:

### Tables
- **admins**: Administrator accounts
- **books**: Book inventory
- **members**: Library members
- **issued_books**: Book issuance tracking
- **visitors**: Visitor tracking

### Key Relationships
- `issued_books.book_id` → `books.id` (Foreign Key)
- `issued_books.member_id` → `members.id` (Foreign Key)

## 🎯 Module Details

### 1. Dashboard
- Total books, members, issued books count
- Visitors today statistics
- Recent issued books
- Overdue books alert
- Quick action buttons

### 2. Book Management
- Add new books with title, author, category, ISBN
- Edit book details
- Delete books (safety check for issued books)
- Search by title, author, ISBN
- Filter by category and availability
- Track quantity and available copies

### 3. Member Management
- Add new members with complete details
- Edit member information
- Delete members (safety check for issued books)
- Search by name, email, phone
- Track membership date and issued books

### 4. Issue/Return System
- Issue books to members with due dates
- Return books with automatic fine calculation
- Track issue history
- Fine calculation: $2 per day (maximum $50)
- Quick return functionality

### 5. Visitor Management
- Add visitor entries with purpose
- Mark visitor exit times
- Track duration of visits
- Daily visitor statistics
- Search and filter visitors

### 6. Reports Module
- **Issued Books Report**: Transaction history
- **Overdue Books Report**: Currently overdue books
- **Daily Visitors Report**: Visitor statistics by day
- **Weekly Visitors Report**: Weekly visitor summaries
- **Popular Books Report**: Most issued books
- **Member Activity Report**: Member borrowing statistics
- Export reports to CSV
- Print-friendly layouts

## 🔒 Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **SQL Injection Prevention**: Using prepared statements
- **Input Sanitization**: All user inputs are sanitized
- **Session Security**: Secure session management
- **Password Hashing**: Admin passwords are securely hashed
- **XSS Prevention**: Output escaping with htmlspecialchars

## 🎨 UI/UX Features

- **Responsive Design**: Works on all devices
- **Modern Interface**: Clean, professional design
- **Interactive Elements**: Hover effects and transitions
- **Loading States**: Visual feedback during operations
- **Error Handling**: User-friendly error messages
- **Success Messages**: Confirmation for successful operations

## 📊 Sample Data

The system comes with pre-loaded sample data:
- 10 sample books across various categories
- 5 sample members
- 1 admin account (admin/admin123)

## 🔧 Configuration

### Database Configuration
Edit `config/database.php` to modify database settings:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management');
```

### Session Configuration
Sessions are automatically configured with secure settings.

## 🚀 Getting Started

1. **Install XAMPP** and start Apache & MySQL
2. **Import Database** using phpMyAdmin
3. **Copy Project** to htdocs folder
4. **Access Application** via browser
5. **Login** with admin credentials

## 📞 Support

For any issues or questions:
1. Check the error logs in XAMPP
2. Verify database connection settings
3. Ensure all file permissions are correct
4. Check PHP version compatibility

## 🔄 Updates

The system is designed to be easily extensible. You can add new features by:
- Creating new PHP files in the admin folder
- Adding new tables to the database
- Extending the navigation in header.php
- Adding new styles to the CSS file

## 📝 License

This project is for educational purposes. Feel free to modify and use it for learning and development.

---

**Happy Library Management! 📚**
