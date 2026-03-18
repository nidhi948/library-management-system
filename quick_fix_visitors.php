<?php
require_once 'config/database.php';

echo "<h2>Quick Fix for Visitors Table</h2>";

// Step 1: Check current table structure
echo "<h3>Current table structure:</h3>";
$result = $db->query("DESCRIBE visitors");
echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
$has_token = false;
$has_member_id = false;
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td></tr>";
    if ($row['Field'] == 'token_number') $has_token = true;
    if ($row['Field'] == 'member_id') $has_member_id = true;
}
echo "</table>";

// Step 2: Add missing columns one by one
if (!$has_member_id) {
    echo "<h3>Adding member_id column...</h3>";
    try {
        $db->query("ALTER TABLE visitors ADD COLUMN member_id VARCHAR(50) NULL AFTER visitor_name");
        echo "<p style='color: green;'>✓ Added member_id column</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error adding member_id: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ member_id column already exists</p>";
}

if (!$has_token) {
    echo "<h3>Adding token_number column...</h3>";
    try {
        $db->query("ALTER TABLE visitors ADD COLUMN token_number VARCHAR(20) NOT NULL DEFAULT '' AFTER purpose_of_visit");
        echo "<p style='color: green;'>✓ Added token_number column</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error adding token_number: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ token_number column already exists</p>";
}

// Step 3: Add token time columns
echo "<h3>Adding token time columns...</h3>";
try {
    $db->query("ALTER TABLE visitors ADD COLUMN token_issued_time TIMESTAMP NULL AFTER token_number");
    echo "<p style='color: green;'>✓ Added token_issued_time column</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>⚠ token_issued_time may already exist: " . $e->getMessage() . "</p>";
}

try {
    $db->query("ALTER TABLE visitors ADD COLUMN token_returned_time TIMESTAMP NULL AFTER token_issued_time");
    echo "<p style='color: green;'>✓ Added token_returned_time column</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>⚠ token_returned_time may already exist: " . $e->getMessage() . "</p>";
}

// Step 4: Update existing records with tokens
echo "<h3>Updating existing visitors with tokens...</h3>";
$update_result = $db->query("UPDATE visitors SET token_number = CONCAT('T', LPAD(id, 4, '0')) WHERE token_number = '' OR token_number IS NULL");
if ($update_result) {
    $affected = $db->conn->affected_rows;
    echo "<p style='color: green;'>✓ Updated $affected visitors with token numbers</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating tokens: " . $db->error . "</p>";
}

// Step 5: Add unique constraint
echo "<h3>Adding unique constraint...</h3>";
try {
    $db->query("ALTER TABLE visitors ADD UNIQUE KEY unique_token (token_number)");
    echo "<p style='color: green;'>✓ Added unique constraint for tokens</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>⚠ Constraint may already exist: " . $e->getMessage() . "</p>";
}

// Step 6: Show final structure
echo "<h3>Final table structure:</h3>";
$result = $db->query("DESCRIBE visitors");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td></tr>";
}
echo "</table>";

// Step 7: Show sample data
echo "<h3>Sample visitor data:</h3>";
$result = $db->query("SELECT id, visitor_name, member_id, token_number, purpose_of_visit, entry_time, exit_time FROM visitors ORDER BY id DESC LIMIT 3");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Member ID</th><th>Token</th><th>Purpose</th><th>Entry</th><th>Exit</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['visitor_name']) . "</td>";
        echo "<td>" . ($row['member_id'] ?: '-') . "</td>";
        echo "<td><strong>" . htmlspecialchars($row['token_number']) . "</strong></td>";
        echo "<td>" . htmlspecialchars(substr($row['purpose_of_visit'], 0, 20)) . "...</td>";
        echo "<td>" . $row['entry_time'] . "</td>";
        echo "<td>" . ($row['exit_time'] ?: '-') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No visitors found.</p>";
}

echo "<hr>";
echo "<p style='color: green;'><strong>✅ Fix completed! Now refresh the visitors page.</strong></p>";
echo "<p><a href='admin/visitors.php' style='font-size: 18px; font-weight: bold;'>👉 Go to Visitors Management</a></p>";
?>
