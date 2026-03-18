<?php
require_once 'config/database.php';

echo "<h2>Updating Visitors Schema for Member ID and Token System</h2>";

// Add member_id and token columns to visitors table
$alter_table = "ALTER TABLE visitors 
ADD COLUMN member_id VARCHAR(50) NULL AFTER visitor_name,
ADD COLUMN token_number VARCHAR(20) NOT NULL AFTER purpose_of_visit,
ADD COLUMN token_issued_time TIMESTAMP NULL AFTER token_number,
ADD COLUMN token_returned_time TIMESTAMP NULL AFTER token_issued_time";

if ($db->query($alter_table)) {
    echo "<p style='color: green;'>✓ Added member_id, token_number, token_issued_time, and token_returned_time columns to visitors table</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating table: " . $db->error . "</p>";
}

// Add unique constraint for token_number
$add_constraint = "ALTER TABLE visitors ADD UNIQUE KEY unique_token (token_number)";
if ($db->query($add_constraint)) {
    echo "<p style='color: green;'>✓ Added unique constraint for token_number</p>";
} else {
    echo "<p style='color: orange;'>⚠ Token constraint may already exist: " . $db->error . "</p>";
}

// Update existing visitors to have default tokens
$update_existing = "UPDATE visitors SET 
    token_number = CONCAT('T', LPAD(id, 4, '0')),
    token_issued_time = entry_time
WHERE token_number IS NULL OR token_number = ''";

if ($db->query($update_existing)) {
    $affected_rows = $db->conn->affected_rows;
    echo "<p style='color: green;'>✓ Updated $affected_rows existing visitors with token numbers</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating existing visitors: " . $db->error . "</p>";
}

// Show updated visitors table structure
echo "<h3>Updated Visitors Table Structure:</h3>";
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

echo "<hr>";
echo "<p style='color: green;'><strong>Migration completed successfully!</strong></p>";
echo "<p><a href='admin/visitors.php'>Go to Visitors Management</a></p>";
?>
