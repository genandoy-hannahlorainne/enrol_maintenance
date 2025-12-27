<?php
session_start();

require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

echo "<!DOCTYPE html><html><head><title>Auth Test</title></head><body>";
echo "<h1>Authentication Test</h1>";

echo "<h2>Session Status</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "</p>";

echo "<h2>Login Status</h2>";
if (isLoggedIn()) {
    echo "<p style='color: green;'>✅ User is logged in</p>";
    $user = getCurrentUser();
    if ($user) {
        echo "<p>User ID: " . $user['user_id'] . "</p>";
        echo "<p>Username: " . $user['username'] . "</p>";
        echo "<p>Role: " . $user['role_name'] . "</p>";
        echo "<p>Full Name: " . $user['first_name'] . ' ' . $user['last_name'] . "</p>";
    }
    echo "<p><a href='logout.php'>Logout</a></p>";
} else {
    echo "<p style='color: red;'>❌ User is not logged in</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
}

echo "<h2>Test Login</h2>";
echo "<form method='post'>";
echo "<p>Username: <input type='text' name='username' value='admin'></p>";
echo "<p>Password: <input type='password' name='password' value='admin123'></p>";
echo "<p><button type='submit'>Test Login</button></p>";
echo "</form>";

if ($_POST) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($username && $password) {
        echo "<h3>Login Test Result</h3>";
        $result = loginUser($username, $password);
        if ($result['success']) {
            echo "<p style='color: green;'>✅ Login successful!</p>";
            echo "<script>window.location.reload();</script>";
        } else {
            echo "<p style='color: red;'>❌ Login failed: " . htmlspecialchars($result['message']) . "</p>";
        }
    }
}

echo "<h2>Navigation</h2>";
echo "<p><a href='index.php'>Go to Main App</a></p>";
echo "<p><a href='verify_system.php'>System Verification</a></p>";

echo "</body></html>";
?>