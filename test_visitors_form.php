<?php
require_once 'config/database.php';

echo "<h2>Testing Visitors Form Fields</h2>";

// Check if columns exist
$token_check = $db->query("SHOW COLUMNS FROM visitors LIKE 'token_number'");
$member_check = $db->query("SHOW COLUMNS FROM visitors LIKE 'member_id'");

$has_token = $token_check->num_rows > 0;
$has_member = $member_check->num_rows > 0;

echo "<h3>Database Check Results:</h3>";
echo "<p><strong>Token column exists:</strong> " . ($has_token ? "✅ Yes" : "❌ No") . "</p>";
echo "<p><strong>Member ID column exists:</strong> " . ($has_member ? "✅ Yes" : "❌ No") . "</p>";

echo "<h3>Form Fields That Should Show:</h3>";
echo "<ul>";
echo "<li>Visitor Name * - Always visible</li>";
if ($has_member) {
    echo "<li>Member ID (Optional) - Should be visible ✅</li>";
} else {
    echo "<li>Member ID - Hidden (column missing) ❌</li>";
}
if ($has_token) {
    echo "<li>Token Number * - Should be visible ✅</li>";
    echo "<li>Token Generate button - Should be visible ✅</li>";
} else {
    echo "<li>Token Number - Hidden (column missing) ❌</li>";
}
echo "<li>Purpose of Visit * - Always visible</li>";
echo "<li>Entry Time * - Always visible</li>";
echo "</ul>";

if (!$has_token || !$has_member) {
    echo "<h3>🚨 Action Required:</h3>";
    echo "<p>Please run: <a href='quick_fix_visitors.php'>quick_fix_visitors.php</a></p>";
} else {
    echo "<h3>✅ All Systems Ready!</h3>";
    echo "<p><a href='admin/visitors.php'>Go to Visitors Management</a></p>";
}

// Show current table structure
echo "<h3>Current Visitors Table Structure:</h3>";
$result = $db->query("DESCRIBE visitors");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Column</th><th>Type</th><th>Status</th></tr>";
while ($row = $result->fetch_assoc()) {
    $status = "✅ Standard";
    if ($row['Field'] == 'token_number') $status = "🎯 Token Field";
    if ($row['Field'] == 'member_id') $status = "👤 Member Field";
    if ($row['Field'] == 'token_issued_time') $status = "⏰ Token Time";
    if ($row['Field'] == 'token_returned_time') $status = "⏰ Return Time";
    
    echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $status . "</td></tr>";
}
echo "</table>";
?>
