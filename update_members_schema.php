<?php
require_once 'config/database.php';

echo "<h2>Updating Members Schema for College Library System</h2>";

// Add member_type and member_id columns to members table
$alter_table = "ALTER TABLE members 
ADD COLUMN member_type ENUM('student', 'staff') NOT NULL DEFAULT 'student' AFTER phone,
ADD COLUMN member_id VARCHAR(50) NULL AFTER member_type,
ADD COLUMN department VARCHAR(100) NULL AFTER member_id";

if ($db->query($alter_table)) {
    echo "<p style='color: green;'>✓ Added member_type, member_id, and department columns to members table</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating table: " . $db->error . "</p>";
}

// Update existing members to have default member_type and generate member_id
$update_existing = "UPDATE members SET 
    member_type = 'student',
    member_id = CONCAT('STU', LPAD(id, 4, '0')),
    department = CASE 
        WHEN id % 3 = 0 THEN 'Computer Science'
        WHEN id % 3 = 1 THEN 'Engineering'
        ELSE 'Business Administration'
    END
WHERE member_id IS NULL";

if ($db->query($update_existing)) {
    $affected_rows = $db->conn->affected_rows;
    echo "<p style='color: green;'>✓ Updated $affected_rows existing members with student IDs and departments</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating existing members: " . $db->error . "</p>";
}

// Add unique constraint for member_id after updating existing records
$add_constraint = "ALTER TABLE members ADD UNIQUE KEY unique_member_id (member_id)";
if ($db->query($add_constraint)) {
    echo "<p style='color: green;'>✓ Added unique constraint for member_id</p>";
} else {
    echo "<p style='color: orange;'>⚠ Member ID constraint may already exist: " . $db->error . "</p>";
}

// Show updated members table structure
echo "<h3>Updated Members Table Structure:</h3>";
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

// Show sample members data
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
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>Update the members.php form to include member type and ID fields</li>";
echo "<li>Update issue_return.php to display member type and ID</li>";
echo "<li>Test the updated functionality</li>";
echo "</ul>";
echo "<p><a href='admin/members.php'>Go to Members Management</a></p>";
?>
