# Persistent Login System with PHP and MySQL

A secure persistent login system built with PHP, MySQL, and Bootstrap for a modern, responsive design.

## Features

- ✅ User Registration
- ✅ Secure Login with Password Hashing
- ✅ Persistent Login (Remember Me) - 30 days
- ✅ Session Management
- ✅ Secure Cookie Handling
- ✅ Beautiful Bootstrap UI
- ✅ Responsive Design

## Setup Instructions

### 1. Database Setup

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Import the `database.sql` file to create the database and tables
   - Or run the SQL commands manually in phpMyAdmin

### 2. Database Configuration

The database connection is already configured in `db.php`:
- Host: localhost
- User: root
- Password: (empty)
- Database: persistent_login_db

If you need to change these settings, edit `db.php`.

### 3. Access the Application

1. Start XAMPP (Apache and MySQL)
2. Navigate to: `http://localhost/loginPHP/register.php` to create an account
3. Or go to: `http://localhost/loginPHP/login.php` to login

## File Structure

```
loginPHP/
├── db.php              # Database connection
├── auth.php            # Authentication functions and session management
├── login.php           # Login page
├── register.php        # Registration page
├── dashboard.php       # Protected dashboard page
├── logout.php          # Logout functionality
├── database.sql        # Database schema
└── README.md           # This file
```

## How It Works

### Persistent Login (Remember Me)

1. When a user checks "Remember me" during login, a secure random token is generated
2. The token is stored in the database with a 30-day expiration
3. A secure HTTP-only cookie is set with the token
4. On subsequent visits, the system checks the cookie and automatically logs the user in
5. Tokens are automatically deleted when they expire or when the user logs out

### Security Features

- Passwords are hashed using PHP's `password_hash()` function
- Remember tokens are cryptographically secure random strings
- Sessions are used for authentication
- SQL injection protection using prepared statements
- XSS protection using `htmlspecialchars()`

## Usage

1. **Register**: Create a new account at `register.php`
2. **Login**: Sign in at `login.php` (check "Remember me" for persistent login)
3. **Dashboard**: View your account information at `dashboard.php`
4. **Logout**: Click logout to end your session and clear remember token

## Notes

- The "Remember me" feature keeps you logged in for 30 days
- Without "Remember me", you'll be logged out when you close your browser
- All passwords must be at least 6 characters long
- Usernames and emails must be unique

