<?php
// includes/auth.php
function checkAdminLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        // Destroy session
        session_destroy();
        
        // Redirect to login with timeout message
        header('Location: index.php?timeout=1');
        exit();
    }
}

function adminLogin($username, $password) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        
        // Check password (not hashed as per requirements)
        if ($password === $admin['password']) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_id'] = $admin['id']; // PERBAIKAN: Simpan admin_id
            
            // Update last login
            $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $admin['id']);
            $updateStmt->execute();
            $updateStmt->close();
            
            return true;
        }
    }
    
    return false;
}

function logoutAdmin() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header('Location: index.php?logout=1');
    exit();
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function getAdminUsername() {
    return $_SESSION['admin_username'] ?? null;
}

function getAdminId() {
    return $_SESSION['admin_id'] ?? null; // PERBAIKAN: Return admin_id
}

// Auto logout after 30 minutes of inactivity
function checkSessionTimeout() {
    $timeout = 1800; // 30 minutes in seconds
    
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {
        logoutAdmin();
    }
    
    $_SESSION['LAST_ACTIVITY'] = time();
}

// Call this function at the beginning of each admin page
function initAdminSession() {
    session_start();
    checkSessionTimeout();
}