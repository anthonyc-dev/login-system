# Persistent Login Implementation Documentation

## Table of Contents
1. [Overview](#overview)
2. [How Persistent Login Works](#how-persistent-login-works)
3. [Database Structure](#database-structure)
4. [Implementation Details](#implementation-details)
5. [Security Features](#security-features)
6. [User Flow](#user-flow)
7. [Code Walkthrough](#code-walkthrough)
8. [Best Practices](#best-practices)

---

## Overview

This PHP application implements a secure persistent login system using a combination of **PHP sessions** and **remember me tokens** stored in cookies. When a user checks the "Remember me" option during login, they remain logged in for 30 days, even after closing the browser.

### Key Components
- **PHP Sessions**: For active user authentication
- **Remember Me Tokens**: Secure tokens stored in cookies and database
- **Database Storage**: Tokens stored in `remember_tokens` table
- **Automatic Login**: Token validation on each page load

---

## How Persistent Login Works

### The Two-Layer Authentication System

1. **Session-Based Authentication (Primary)**
   - When a user logs in, a PHP session is created
   - Session contains: `user_id`, `username`, and `email`
   - Sessions expire when the browser is closed (or after server timeout)

2. **Token-Based Authentication (Persistent)**
   - When "Remember me" is checked, a secure token is generated
   - Token is stored in:
     - **Database**: `remember_tokens` table with expiration date
     - **Cookie**: Browser cookie with 30-day expiration
   - On subsequent visits, if session is missing, the token is validated
   - If valid, a new session is automatically created

### Token Generation Process

```
User Login with "Remember Me" checked
    ↓
Generate random 64-character token (32 bytes → hex)
    ↓
Store token in database with:
    - user_id
    - token (unique)
    - expires_at (30 days from now)
    ↓
Set HTTP-only cookie:
    - Name: remember_token
    - Value: token
    - Expires: 30 days
    - HttpOnly: true (prevents JavaScript access)
    - Secure: false (set to true in production with HTTPS)
```

---

## Database Structure

### Users Table
```sql
CREATE TABLE users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Remember Tokens Table
```sql
CREATE TABLE remember_tokens (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**Key Points:**
- `token` is UNIQUE to prevent duplicates
- `expires_at` stores when the token becomes invalid
- Foreign key with `ON DELETE CASCADE` removes tokens when user is deleted
- Multiple tokens per user are allowed (user can login from multiple devices)

---

## Implementation Details

### File Structure

```
loginPHP/
├── auth.php          # Core authentication functions
├── login.php         # Login page with "Remember me" checkbox
├── register.php      # User registration
├── logout.php        # Logout and token cleanup
├── db.php            # Database connection
└── database.sql      # Database schema
```

### Core Functions in `auth.php`

#### 1. `isLoggedIn()`
```php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
```
- Simple check if user session exists
- Used throughout the application to verify authentication

#### 2. `checkRememberMe()`
```php
function checkRememberMe() {
    // Checks cookie, validates token, creates session if valid
}
```

**Process:**
1. Check if `remember_token` cookie exists AND user is not logged in
2. Query database for token
3. Verify token hasn't expired (`expires_at > current_time`)
4. If valid:
   - Create session with user data
   - Return `true`
5. If expired:
   - Delete token from database
   - Delete cookie
   - Return `false`

**Called automatically** on every page load via `checkRememberMe()` at the bottom of `auth.php`.

#### 3. `createRememberToken($userId)`
```php
function createRememberToken($userId) {
    // Generate secure random token
    $token = bin2hex(random_bytes(32)); // 64-character hex string
    
    // Set expiration (30 days)
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    // Store in database
    // Set HTTP-only cookie
}
```

**Security Features:**
- Uses `random_bytes(32)` for cryptographically secure random token
- Converts to hex (64 characters) for storage
- HTTP-only cookie prevents XSS attacks
- 30-day expiration limit

#### 4. `deleteRememberToken($token)`
```php
function deleteRememberToken($token) {
    // Removes token from database
    // Deletes cookie
}
```
- Called during logout
- Ensures token cannot be reused

---

## Security Features

### 1. **Cryptographically Secure Tokens**
- Uses `random_bytes()` instead of `rand()` or `mt_rand()`
- 32 bytes = 64 hex characters = 256 bits of entropy
- Extremely difficult to guess or brute force

### 2. **HTTP-Only Cookies**
```php
setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
//                                                                          ↑    ↑
//                                                                    Secure  HttpOnly
```
- `HttpOnly: true` prevents JavaScript access (XSS protection)
- Cookie cannot be stolen via client-side scripts

### 3. **Token Expiration**
- Tokens expire after 30 days
- Expired tokens are automatically cleaned up
- Prevents indefinite access

### 4. **Database Validation**
- Token must exist in database
- Token must not be expired
- Token is linked to specific user_id
- Prevents token reuse after logout

### 5. **Password Hashing**
- Passwords stored using `password_hash()` with `PASSWORD_DEFAULT`
- Uses bcrypt algorithm (as of PHP 7.0+)
- Never stored in plain text

### 6. **Session Security**
- Session data stored server-side
- Only session ID stored in cookie
- Session destroyed on logout

### 7. **SQL Injection Prevention**
- All database queries use prepared statements
- Parameters bound with `bind_param()`
- No direct string concatenation in queries

---

## User Flow

### Login Flow with "Remember Me"

```
1. User enters credentials + checks "Remember me"
   ↓
2. Credentials validated against database
   ↓
3. Password verified using password_verify()
   ↓
4. Session created (user_id, username, email)
   ↓
5. If "Remember me" checked:
   - createRememberToken() called
   - Token generated and stored in DB
   - Cookie set in browser
   ↓
6. Redirect to dashboard
```

### Subsequent Visit Flow

```
1. User visits any page
   ↓
2. auth.php loaded (via require_once)
   ↓
3. checkRememberMe() automatically called
   ↓
4. Check: Is user logged in? (session exists?)
   - YES → Continue normally
   - NO → Check for remember_token cookie
     ↓
5. If cookie exists:
   - Query database for token
   - Check expiration
   - If valid: Create session, user auto-logged in
   - If expired: Delete token and cookie
   ↓
6. Page loads normally
```

### Logout Flow

```
1. User clicks logout
   ↓
2. logout.php executed
   ↓
3. If remember_token cookie exists:
   - deleteRememberToken() called
   - Token removed from database
   - Cookie deleted
   ↓
4. Session destroyed
   ↓
5. Redirect to login page
```

---

## Code Walkthrough

### Login Process (`login.php`)

```php
// Line 17: Check if "Remember me" checkbox was checked
$remember = isset($_POST['remember']);

// Lines 32-36: After password verification, create session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];

// Lines 38-41: Create persistent token if "Remember me" checked
if ($remember) {
    createRememberToken($user['id']);
}
```

### Automatic Token Check (`auth.php`)

```php
// Line 87: Automatically check on every page load
checkRememberMe();

// This function:
// 1. Only runs if user is NOT logged in (line 14)
// 2. Checks for remember_token cookie (line 14)
// 3. Validates token in database (lines 18-21)
// 4. Checks expiration (line 27)
// 5. Creates session if valid (lines 29-39)
// 6. Cleans up expired tokens (lines 43-47)
```

### Token Creation (`auth.php`)

```php
function createRememberToken($userId) {
    // Line 59: Generate secure random token
    $token = bin2hex(random_bytes(32));
    
    // Line 62: Set 30-day expiration
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    // Lines 65-67: Store in database
    $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $token, $expiresAt);
    $stmt->execute();
    
    // Line 70: Set cookie with security flags
    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    // Parameters: name, value, expiration, path, domain, secure, httponly
}
```

### Logout Process (`logout.php`)

```php
// Lines 5-7: Delete token if exists
if (isset($_COOKIE['remember_token'])) {
    deleteRememberToken($_COOKIE['remember_token']);
}

// Lines 10-11: Destroy session
session_unset();
session_destroy();
```

---

## Best Practices

### ✅ Implemented in This System

1. **Secure Token Generation**: Using `random_bytes()` for cryptographically secure tokens
2. **Token Expiration**: 30-day limit prevents indefinite access
3. **HTTP-Only Cookies**: Prevents XSS attacks
4. **Database Validation**: Tokens validated against database on each check
5. **Automatic Cleanup**: Expired tokens are deleted
6. **Prepared Statements**: SQL injection prevention
7. **Password Hashing**: Using PHP's `password_hash()` function

### 🔒 Additional Recommendations for Production

1. **HTTPS Only**: Set `Secure` flag to `true` in cookie (requires HTTPS)
   ```php
   setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
   //                                                                      ↑
   //                                                              Secure flag
   ```

2. **Token Rotation**: Regenerate token on each use (optional, adds security)
   ```php
   // After validating token, delete old one and create new
   deleteRememberToken($token);
   createRememberToken($user_id);
   ```

3. **Rate Limiting**: Prevent brute force attacks on login
4. **IP Validation**: Optionally bind tokens to IP addresses
5. **Token Revocation**: Allow users to see and revoke active sessions
6. **Audit Logging**: Log login/logout events for security monitoring

### ⚠️ Security Considerations

1. **Cookie Theft**: If someone steals the cookie, they can access the account
   - Mitigation: Use HTTPS, HTTP-only cookies, short expiration
   
2. **Token Replay**: Stolen token can be reused until expiration
   - Mitigation: Token rotation, IP validation, user can revoke tokens
   
3. **Database Compromise**: If database is breached, tokens are exposed
   - Mitigation: Encrypt tokens, use separate token database, regular rotation

---

## Testing the Implementation

### Test Scenarios

1. **Normal Login (No Remember Me)**
   - Login without checking "Remember me"
   - Close browser
   - Reopen browser → Should require login again

2. **Persistent Login (Remember Me)**
   - Login with "Remember me" checked
   - Close browser completely
   - Reopen browser → Should be automatically logged in

3. **Token Expiration**
   - Login with "Remember me"
   - Manually set `expires_at` in database to past date
   - Reload page → Should require login again

4. **Logout**
   - Login with "Remember me"
   - Click logout
   - Reload page → Should require login again
   - Check database → Token should be deleted

5. **Multiple Devices**
   - Login from Device A with "Remember me"
   - Login from Device B with "Remember me"
   - Both should have separate tokens and sessions

---

## Troubleshooting

### Common Issues

1. **Token not working after browser restart**
   - Check cookie expiration settings
   - Verify `checkRememberMe()` is called on page load
   - Check database connection

2. **Token persists after logout**
   - Ensure `deleteRememberToken()` is called in `logout.php`
   - Verify cookie deletion

3. **Multiple tokens for same user**
   - This is normal and expected (allows multiple devices)
   - Consider adding a "Revoke all sessions" feature

4. **Session conflicts**
   - Ensure `session_start()` is called before using sessions
   - Check session configuration in `php.ini`

---

## Summary

This persistent login implementation provides a secure, user-friendly authentication system that:

- ✅ Keeps users logged in for 30 days
- ✅ Uses cryptographically secure tokens
- ✅ Validates tokens against database
- ✅ Automatically cleans up expired tokens
- ✅ Prevents common security vulnerabilities
- ✅ Works seamlessly with session-based authentication

The system balances security and convenience, allowing users to stay logged in while maintaining strong security practices.

