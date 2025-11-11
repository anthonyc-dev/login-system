<?php
session_start();
require_once 'db.php';

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check remember me cookie and auto-login
function checkRememberMe() {
    global $conn;
    
    if (isset($_COOKIE['remember_token']) && !isLoggedIn()) {
        $token = $_COOKIE['remember_token'];
        
        // Check if token exists and is valid
        $stmt = $conn->prepare("SELECT user_id, expires_at FROM remember_tokens WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // Check if token hasn't expired
            if (strtotime($row['expires_at']) > time()) {
                // Set session
                $_SESSION['user_id'] = $row['user_id'];
                
                // Get user info
                $userStmt = $conn->prepare("SELECT id, username, email FROM users WHERE id = ?");
                $userStmt->bind_param("i", $row['user_id']);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $user = $userResult->fetch_assoc();
                
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                return true;
            } else {
                // Token expired, delete it
                $deleteStmt = $conn->prepare("DELETE FROM remember_tokens WHERE token = ?");
                $deleteStmt->bind_param("s", $token);
                $deleteStmt->execute();
                setcookie('remember_token', '', time() - 3600, '/');
            }
        }
    }
    return false;
}

// Function to create remember me token
function createRememberToken($userId) {
    global $conn;
    
    // Generate random token
    $token = bin2hex(random_bytes(32));
    
    // Set expiration to 30 days
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    // Store in database
    $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $token, $expiresAt);
    $stmt->execute();
    
    // Set cookie (30 days)
    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    
    return $token;
}

// Function to delete remember me token
function deleteRememberToken($token) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    
    setcookie('remember_token', '', time() - 3600, '/');
}

// Check remember me on every page load
checkRememberMe();

// Redirect to login if not logged in (for protected pages)
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}
?>

