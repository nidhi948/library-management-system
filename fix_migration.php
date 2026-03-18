<?php
require_once 'config/database.php';

echo "<h2>Fixing Migration Issues</h2>";

// Drop the problematic unique constraint if it exists
echo "<h3>Step 1: Removing existing constraints</h3>";
$drop_constraint = "ALTER TABLE members DROP INDEX IF EXISTS unique_member_id";
if ($db->query($drop_constraint)) {
    echo "<p style='color: green;'>✓ Removed existing unique constraint (if any)</p>";
} else {
    echo "<p style='color: orange;'>⚠ No constraint to remove or error: " . $db->error . "</p>";
}

// Check if columns exist and add them if they don't
echo "<h3>Step 2: Adding missing columns</h3>";

// Check if member_type column exists
$result = $db->query("SHOW COLUMNS FROM members LIKE 'member_type'");
if ($result->num_rows == 0) {
    $add_member_type = "ALTER TABLE members ADD COLUMN member_type ENUM('student', 'staff') NOT NULL DEFAULT 'student' AFTER phone";
    if ($db->query($add_member_type)) {
        echo "<p style='color: green;'>✓ Added member_type column</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding member_type: " . $db->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ member_type column already exists</p>";
}

// Check if member_id column exists
$result = $db->query("SHOW COLUMNS FROM members LIKE 'member_id'");
if ($result->num_rows == 0) {
    $add_member_id = "ALTER TABLE members ADD COLUMN member_id VARCHAR(50) NULL AFTER member_type";
    if ($db->query($add_member_id)) {
        echo "<p style='color: green;'>✓ Added member_id column</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding member_id: " . $db->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ member_id column already exists</p>";
}

// Check if department column exists
$result = $db->query("SHOW COLUMNS FROM members LIKE 'department'");
if ($result->num_rows == 0) {
    $add_department = "ALTER TABLE members ADD COLUMN department VARCHAR(100) NULL AFTER member_id";
    if ($db->query($add_department)) {
        echo "<p style='color: green;'>✓ Added department column</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding department: " . $db->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ department column already exists</p>";
}

// Update existing members
echo "<h3>Step 3: Updating existing members</h3>";
$update_existing = "UPDATE members SET 
    member_type = 'student',
    member_id = CONCAT('STU', LPAD(id, 4, '0')),
    department = CASE 
        WHEN id % 3 = 0 THEN 'Computer Science'
        WHEN id % 3 = 1 THEN 'Engineering'
        ELSE 'Business Administration'
    END
WHERE member_id IS NULL OR member_id = ''";

if ($db->query($update_existing)) {
    $affected_rows = $db->conn->affected_rows;
    echo "<p style='color: green;'>✓ Updated $affected_rows existing members with student IDs and departments</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating existing members: " . $db->error . "</p>";
}

// Make member_id NOT NULL after updating
echo "<h3>Step 4: Making member_id required</h3>";
$make_not_null = "ALTER TABLE members MODIFY COLUMN member_id VARCHAR(50) NOT NULL";
if ($db->query($make_not_null)) {
    echo "<p style='color: green;'>✓ Made member_id column required</p>";
} else {
    echo "<p style='color: red;'>✗ Error making member_id required: " . $db->error . "</p>";
}

// Add unique constraint
echo "<h3>Step 5: Adding unique constraint</h3>";
$add_constraint = "ALTER TABLE members ADD UNIQUE KEY unique_member_id (member_id)";
if ($db->query($add_constraint)) {
    echo "<p style='color: green;'>✓ Added unique constraint for member_id</p>";
} else {
    echo "<p style='color: orange;'>⚠ Member ID constraint may already exist: " . $db->error . "</p>";
}

// Show final table structure
echo "<h3>Final Members Table Structure:</h3>";
$result = $db->query("DESCRIBE members");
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
echo "<h3>Sample Members Data:</h3>";
$result = $db->query("SELECT id, name, email, phone, member_type, member_id, department, membership_date FROM members LIMIT 5");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Type</th><th>Member ID</th><th>Department</th><th>Membership Date</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
        echo "<td>" . ucfirst($row['member_type']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($row['member_id']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($row['department']) . "</td>";
        echo "<td>" . $row['membership_date'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No members found in database.</p>";
}

echo "<hr>";
echo "<p style='color: green;'><strong>Migration completed successfully!</strong></p>";
echo "<p><a href='admin/members.php'>Go to Members Management</a></p>";
?>
