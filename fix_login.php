<?php
require_once 'config/database.php';

echo "<h2>Fixing Login Issue</h2>";

// Create database if it doesn't exist
$db->query("CREATE DATABASE IF NOT EXISTS library_management");
$db->conn->select_db("library_management");

// Create admins table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS admins (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
)";

if ($db->query($create_table)) {
    echo "<p style='color: green;'>✓ Admins table ready</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating table: " . $db->error . "</p>";
}

// Delete existing admin user to avoid conflicts
$db->query("DELETE FROM admins WHERE username = 'admin'");

// Insert fresh admin user with correct password hash
$password = password_hash("admin123", PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO admins (username, password, email) VALUES (?, ?, ?)");

$username = "admin";
$email = "admin@library.com";
$stmt->bind_param("sss", $username, $password, $email);

if ($stmt->execute()) {
    echo "<p style='color: green;'>✓ Admin user created successfully</p>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<p>Username: <code>admin</code></p>";
    echo "<p>Password: <code>admin123</code></p>";
} else {
    echo "<p style='color: red;'>✗ Error creating admin: " . $stmt->error . "</p>";
}

$stmt->close();

// Test the login
echo "<h3>Testing Login</h3>";
$stmt = $db->prepare("SELECT id, username, password FROM admins WHERE username = ?");
$stmt->bind_param("s", $username);
$username = "admin";
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $admin = $result->fetch_assoc();
    if (password_verify("admin123", $admin['password'])) {
        echo "<p style='color: green;'>✓ Login test successful</p>";
    } else {
        echo "<p style='color: red;'>✗ Login test failed</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Admin not found</p>";
}

$stmt->close();

echo "<hr>";
echo "<p><a href='auth/login.php'>Go to Login Page</a></p>";
echo "<p><small>You can now login with username 'admin' and password 'admin123'</small></p>";
?>
