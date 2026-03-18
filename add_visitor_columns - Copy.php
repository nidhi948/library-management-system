<?php
require_once 'config/database.php';

echo "<h2>Adding Missing Visitor Columns</h2>";

// Add member_id column
echo "<h3>Adding member_id column...</h3>";
$add_member_id = "ALTER TABLE visitors ADD COLUMN member_id VARCHAR(50) NULL AFTER visitor_name";
if ($db->query($add_member_id)) {
    echo "<p style='color: green;'>✓ Added member_id column</p>";
} else {
    echo "<p style='color: orange;'>⚠ member_id column may already exist: " . $db->error . "</p>";
}

// Add token_number column
echo "<h3>Adding token_number column...</h3>";
$add_token = "ALTER TABLE visitors ADD COLUMN token_number VARCHAR(20) NOT NULL AFTER purpose_of_visit";
if ($db->query($add_token)) {
    echo "<p style='color: green;'>✓ Added token_number column</p>";
} else {
    echo "<p style='color: orange;'>⚠ token_number column may already exist: " . $db->error . "</p>";
}

// Add token_issued_time column
echo "<h3>Adding token_issued_time column...</h3>";
$add_issued = "ALTER TABLE visitors ADD COLUMN token_issued_time TIMESTAMP NULL AFTER token_number";
if ($db->query($add_issued)) {
    echo "<p style='color: green;'>✓ Added token_issued_time column</p>";
} else {
    echo "<p style='color: orange;'>⚠ token_issued_time column may already exist: " . $db->error . "</p>";
}

// Add token_returned_time column
echo "<h3>Adding token_returned_time column...</h3>";
$add_returned = "ALTER TABLE visitors ADD COLUMN token_returned_time TIMESTAMP NULL AFTER token_issued_time";
if ($db->query($add_returned)) {
    echo "<p style='color: green;'>✓ Added token_returned_time column</p>";
} else {
    echo "<p style='color: orange;'>⚠ token_returned_time column may already exist: " . $db->error . "</p>";
}

// Update existing visitors with default tokens
echo "<h3>Updating existing visitors with tokens...</h3>";
$update_tokens = "UPDATE visitors SET 
    token_number = CONCAT('T', LPAD(id, 4, '0')),
    token_issued_time = entry_time
WHERE token_number IS NULL OR token_number = ''";
if ($db->query($update_tokens)) {
    $affected = $db->conn->affected_rows;
    echo "<p style='color: green;'>✓ Updated $affected existing visitors with tokens</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating tokens: " . $db->error . "</p>";
}

// Add unique constraint for tokens
echo "<h3>Adding unique constraint for tokens...</h3>";
$add_constraint = "ALTER TABLE visitors ADD UNIQUE KEY unique_token (token_number)";
if ($db->query($add_constraint)) {
    echo "<p style='color: green;'>✓ Added unique constraint for tokens</p>";
} else {
    echo "<p style='color: orange;'>⚠ Token constraint may already exist: " . $db->error . "</p>";
}

// Show final table structure
echo "<h3>Final Visitors Table Structure:</h3>";
$result = $db->query("DESCRIBE visitors");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Show sample data
echo "<h3>Sample Visitor Data:</h3>";
$result = $db->query("SELECT id, visitor_name, member_id, token_number, entry_time, exit_time FROM visitors LIMIT 3");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Member ID</th><th>Token</th><th>Entry Time</th><th>Exit Time</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['visitor_name']) . "</td>";
        echo "<td>" . ($row['member_id'] ?: '-') . "</td>";
        echo "<td><strong>" . htmlspecialchars($row['token_number']) . "</strong></td>";
        echo "<td>" . $row['entry_time'] . "</td>";
        echo "<td>" . ($row['exit_time'] ?: '-') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No visitors found.</p>";
}

echo "<hr>";
echo "<p style='color: green;'><strong>Database updated successfully!</strong></p>";
echo "<p><a href='admin/visitors.php'>Go to Visitors Management</a></p>";
?>
