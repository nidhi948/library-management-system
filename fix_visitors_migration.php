<?php
require_once 'config/database.php';

echo "<h2>Fixing Visitors Migration Error</h2>";

// Check if visitors table exists
$result = $db->query("SHOW TABLES LIKE 'visitors'");
if ($result->num_rows == 0) {
    echo "<p style='color: red;'>✗ Visitors table does not exist. Creating it...</p>";
    
    // Create visitors table with all required columns
    $create_table = "CREATE TABLE visitors (
        id INT(11) NOT NULL AUTO_INCREMENT,
        visitor_name VARCHAR(255) NOT NULL,
        member_id VARCHAR(50) NULL,
        purpose_of_visit VARCHAR(255) NOT NULL,
        entry_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        exit_time TIMESTAMP NULL,
        token_number VARCHAR(20) NOT NULL,
        token_issued_time TIMESTAMP NULL,
        token_returned_time TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_token (token_number),
        INDEX idx_visitor_name (visitor_name),
        INDEX idx_member_id (member_id),
        INDEX idx_token_number (token_number),
        INDEX idx_entry_time (entry_time),
        INDEX idx_exit_time (exit_time)
    )";
    
    if ($db->query($create_table)) {
        echo "<p style='color: green;'>✓ Visitors table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating table: " . $db->error . "</p>";
        exit;
    }
} else {
    echo "<p style='color: blue;'>ℹ Visitors table exists. Checking columns...</p>";
    
    // Check if member_id column exists
    $result = $db->query("SHOW COLUMNS FROM visitors LIKE 'member_id'");
    if ($result->num_rows == 0) {
        echo "<p style='color: orange;'>⚠ Adding missing columns...</p>";
        
        // Add missing columns
        $alter_table = "ALTER TABLE visitors 
        ADD COLUMN member_id VARCHAR(50) NULL AFTER visitor_name,
        ADD COLUMN token_number VARCHAR(20) NOT NULL AFTER purpose_of_visit,
        ADD COLUMN token_issued_time TIMESTAMP NULL AFTER token_number,
        ADD COLUMN token_returned_time TIMESTAMP NULL AFTER token_issued_time";
        
        if ($db->query($alter_table)) {
            echo "<p style='color: green;'>✓ Added missing columns to visitors table</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding columns: " . $db->error . "</p>";
        }
        
        // Add unique constraint for token_number
        $add_constraint = "ALTER TABLE visitors ADD UNIQUE KEY unique_token (token_number)";
        if ($db->query($add_constraint)) {
            echo "<p style='color: green;'>✓ Added unique constraint for token_number</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Token constraint may already exist</p>";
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
    } else {
        echo "<p style='color: green;'>✓ All required columns exist</p>";
    }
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

echo "<hr>";
echo "<p style='color: green;'><strong>Migration completed successfully!</strong></p>";
echo "<p><a href='admin/visitors.php'>Go to Visitors Management</a></p>";
?>
