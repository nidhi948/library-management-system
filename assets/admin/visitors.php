<?php
require_once '../includes/header.php';
requireLogin();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = "Invalid request. Please try again.";
    } else {
        if (isset($_POST['action'])) {
            if ($_POST['action'] == 'add') {
                // Check if new schema exists
                $check_column = $db->query("SHOW COLUMNS FROM visitors LIKE 'token_number'");
                
                if ($check_column->num_rows > 0) {
                    // New schema with token and member support
                    $visitor_name = sanitize_input($_POST['visitor_name']);
                    $member_id = sanitize_input($_POST['member_id']);
                    $purpose_of_visit = sanitize_input($_POST['purpose_of_visit']);
                    $entry_time = sanitize_input($_POST['entry_time']);
                    $token_number = sanitize_input($_POST['token_number']);
                    
                    if (empty($visitor_name) || empty($purpose_of_visit) || empty($entry_time) || empty($token_number)) {
                        $error = "Please fill in all required fields.";
                    } else {
                        // Check if token already exists
                        $stmt = $db->prepare("SELECT id FROM visitors WHERE token_number = ? AND token_returned_time IS NULL");
                        $stmt->bind_param("s", $token_number);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $error = "This token is already in use.";
                        } else {
                            // Insert new visitor with token and member support
                            $stmt = $db->prepare("INSERT INTO visitors (visitor_name, member_id, purpose_of_visit, entry_time, token_number, token_issued_time) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("ssssss", $visitor_name, $member_id, $purpose_of_visit, $entry_time, $token_number, $entry_time);
                            
                            if ($stmt->execute()) {
                                $message = "Visitor added successfully! Token: $token_number";
                            } else {
                                $error = "Error adding visitor: " . $db->getError();
                            }
                        }
                        $stmt->close();
                    }
                } else {
                    // Old schema fallback
                    $visitor_name = sanitize_input($_POST['visitor_name']);
                    $purpose_of_visit = sanitize_input($_POST['purpose_of_visit']);
                    $entry_time = sanitize_input($_POST['entry_time']);
                    
                    if (empty($visitor_name) || empty($purpose_of_visit) || empty($entry_time)) {
                        $error = "Please fill in all required fields.";
                    } else {
                        // Insert new visitor (old schema)
                        $stmt = $db->prepare("INSERT INTO visitors (visitor_name, purpose_of_visit, entry_time) VALUES (?, ?, ?)");
                        $stmt->bind_param("sss", $visitor_name, $purpose_of_visit, $entry_time);
                        
                        if ($stmt->execute()) {
                            $message = "Visitor added successfully!";
                        } else {
                            $error = "Error adding visitor: " . $db->getError();
                        }
                        $stmt->close();
                    }
                }
                
            } elseif ($_POST['action'] == 'exit') {
                // Mark visitor exit (return token)
                $visitor_id = intval($_POST['visitor_id']);
                $exit_time = sanitize_input($_POST['exit_time']);
                
                if (empty($visitor_id) || empty($exit_time)) {
                    $error = "Please fill in all required fields.";
                } else {
                    // Check if new schema exists
                    $check_column = $db->query("SHOW COLUMNS FROM visitors LIKE 'token_returned_time'");
                    
                    if ($check_column->num_rows > 0) {
                        // New schema with token support
                        $stmt = $db->prepare("UPDATE visitors SET exit_time = ?, token_returned_time = ? WHERE id = ? AND exit_time IS NULL");
                        $stmt->bind_param("ssi", $exit_time, $exit_time, $visitor_id);
                        
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows > 0) {
                                $message = "Visitor exit recorded successfully! Token returned.";
                            } else {
                                $error = "Visitor not found or already marked as exited.";
                            }
                        } else {
                            $error = "Error updating visitor: " . $db->getError();
                        }
                    } else {
                        // Old schema fallback
                        $stmt = $db->prepare("UPDATE visitors SET exit_time = ? WHERE id = ? AND exit_time IS NULL");
                        $stmt->bind_param("si", $exit_time, $visitor_id);
                        
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows > 0) {
                                $message = "Visitor exit recorded successfully!";
                            } else {
                                $error = "Visitor not found or already marked as exited.";
                            }
                        } else {
                            $error = "Error updating visitor: " . $db->getError();
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'delete') {
                // Delete visitor
                $visitor_id = intval($_POST['visitor_id']);
                
                // Delete visitor
                $stmt = $db->prepare("DELETE FROM visitors WHERE id = ?");
                $stmt->bind_param("i", $visitor_id);
                
                if ($stmt->execute()) {
                    $message = "Visitor deleted successfully!";
                } else {
                    $error = "Error deleting visitor: " . $db->getError();
                }
                $stmt->close();
            }
        }
    }
}

// Get search term and date filter
$search = sanitize_input($_GET['search'] ?? '');
$date_filter = sanitize_input($_GET['date'] ?? '');
$status_filter = sanitize_input($_GET['status'] ?? '');

// Build query - check if member_id column exists first
$check_column = $db->query("SHOW COLUMNS FROM visitors LIKE 'member_id'");
if ($check_column->num_rows > 0) {
    // New schema with member_id and token support
    $query = "SELECT v.*, m.name as member_name, m.member_type FROM visitors v LEFT JOIN members m ON v.member_id = m.member_id WHERE 1=1";
} else {
    // Old schema fallback - no JOIN
    $query = "SELECT * FROM visitors WHERE 1=1";
}
$params = [];
$types = '';

if (!empty($search)) {
    if ($check_column->num_rows > 0) {
        $query .= " AND (v.visitor_name LIKE ? OR v.purpose_of_visit LIKE ? OR v.member_id LIKE ? OR v.token_number LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ssss";
    } else {
        $query .= " AND (visitor_name LIKE ? OR purpose_of_visit LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ss";
    }
}

if (!empty($date_filter)) {
    $query .= " AND DATE(entry_time) = ?";
    $params[] = $date_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    if ($status_filter == 'inside') {
        $query .= " AND exit_time IS NULL";
    } elseif ($status_filter == 'exited') {
        $query .= " AND exit_time IS NOT NULL";
    }
}

$query .= " ORDER BY entry_time DESC";

// Execute query
$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$visitors = [];
while ($row = $result->fetch_assoc()) {
    $visitors[] = $row;
}
$stmt->close();

// Get visitor statistics
$today_visitors = 0;
$inside_count = 0;

// Today's visitors
$stmt = $db->prepare("SELECT COUNT(*) as count FROM visitors WHERE DATE(entry_time) = CURDATE()");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$today_visitors = $row['count'];
$stmt->close();

// Currently inside
$stmt = $db->prepare("SELECT COUNT(*) as count FROM visitors WHERE exit_time IS NULL");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$inside_count = $row['count'];
$stmt->close();

// Get visitors currently inside for quick exit
$inside_visitors = [];
if ($check_column->num_rows > 0) {
    // New schema with member_id and token support
    $stmt = $db->prepare("SELECT v.id, v.visitor_name, v.member_id, v.purpose_of_visit, v.entry_time, v.token_number, m.name as member_name, m.member_type FROM visitors v LEFT JOIN members m ON v.member_id = m.member_id WHERE v.exit_time IS NULL ORDER BY v.entry_time ASC");
} else {
    // Old schema fallback
    $stmt = $db->prepare("SELECT id, visitor_name, purpose_of_visit, entry_time FROM visitors WHERE exit_time IS NULL ORDER BY entry_time ASC");
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $inside_visitors[] = $row;
}
$stmt->close();
?>

<!-- Visitor Management Content -->
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Visitor Management</h2>
        <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#addVisitorModal">
            <i class="bi bi-person-plus"></i> Add Visitor Entry
        </button>
    </div>
    
    <!-- Visitor Statistics -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="dashboard-card info">
                <div class="card-icon">
                    <i class="bi bi-person-check"></i>
                </div>
                <h3><?php echo $today_visitors; ?></h3>
                <p>Visitors Today</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dashboard-card success">
                <div class="card-icon">
                    <i class="bi bi-door-open"></i>
                </div>
                <h3><?php echo $inside_count; ?></h3>
                <p>Currently Inside</p>
            </div>
        </div>
    </div>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Quick Exit for Visitors Inside -->
    <?php if (!empty($inside_visitors)): ?>
        <div class="table-container mb-4">
            <h5 class="mb-3">Quick Exit - Visitors Currently Inside</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <?php if ($check_column->num_rows > 0): ?>
                                <th>Token</th>
                                <th>Name</th>
                                <th>Member ID</th>
                                <th>Member Type</th>
                                <th>Purpose</th>
                                <th>Entry Time</th>
                                <th>Duration</th>
                                <th>Action</th>
                            <?php else: ?>
                                <th>Name</th>
                                <th>Purpose</th>
                                <th>Entry Time</th>
                                <th>Duration</th>
                                <th>Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inside_visitors as $visitor): ?>
                            <tr>
                                <?php if ($check_column->num_rows > 0): ?>
                                    <!-- New schema with token and member support -->
                                    <td><strong class="text-primary"><?php echo htmlspecialchars($visitor['token_number'] ?? 'T0000'); ?></strong></td>
                                    <td><strong><?php echo htmlspecialchars($visitor['visitor_name']); ?></strong></td>
                                    <td>
                                        <?php if (!empty($visitor['member_id'])): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($visitor['member_id']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($visitor['member_type'])): ?>
                                            <span class="badge <?php echo $visitor['member_type'] == 'student' ? 'bg-primary' : 'bg-success'; ?>">
                                                <?php echo ucfirst($visitor['member_type']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($visitor['purpose_of_visit'], 0, 30)); ?>...</td>
                                    <td><?php echo date('h:i A', strtotime($visitor['entry_time'])); ?></td>
                                    <td>
                                        <?php 
                                        $entry_time = new DateTime($visitor['entry_time']);
                                        $now = new DateTime();
                                        $duration = $entry_time->diff($now);
                                        echo $duration->h . 'h ' . $duration->i . 'm';
                                        ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="quickExit(<?php echo $visitor['id']; ?>, '<?php echo htmlspecialchars($visitor['visitor_name']); ?>', '<?php echo htmlspecialchars($visitor['token_number'] ?? 'T0000'); ?>')">
                                            <i class="bi bi-box-arrow-right"></i> Return Token
                                        </button>
                                    </td>
                                <?php else: ?>
                                    <!-- Old schema fallback -->
                                    <td><strong><?php echo htmlspecialchars($visitor['visitor_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(substr($visitor['purpose_of_visit'], 0, 30)); ?>...</td>
                                    <td><?php echo date('h:i A', strtotime($visitor['entry_time'])); ?></td>
                                    <td>
                                        <?php 
                                        $entry_time = new DateTime($visitor['entry_time']);
                                        $now = new DateTime();
                                        $duration = $entry_time->diff($now);
                                        echo $duration->h . 'h ' . $duration->i . 'm';
                                        ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="quickExit(<?php echo $visitor['id']; ?>, '<?php echo htmlspecialchars($visitor['visitor_name']); ?>', 'T0000')">
                                            <i class="bi bi-box-arrow-right"></i> Exit
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Search and Filter -->
    <div class="table-container mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by name or purpose..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control" name="date" 
                       value="<?php echo htmlspecialchars($date_filter); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Visitors</option>
                    <option value="inside" <?php echo $status_filter == 'inside' ? 'selected' : ''; ?>>Currently Inside</option>
                    <option value="exited" <?php echo $status_filter == 'exited' ? 'selected' : ''; ?>>Exited</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
    </div>
    
    <!-- Visitors Table -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover" id="visitorsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <?php if ($check_column->num_rows > 0): ?>
                            <th>Token</th>
                        <?php endif; ?>
                        <th>Visitor Name</th>
                        <?php if ($check_column->num_rows > 0): ?>
                            <th>Member ID</th>
                            <th>Member Type</th>
                        <?php endif; ?>
                        <th>Purpose of Visit</th>
                        <th>Entry Time</th>
                        <th>Exit Time</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($visitors)): ?>
                        <tr>
                            <td colspan="<?php echo $check_column->num_rows > 0 ? '11' : '8'; ?>" class="text-center text-muted">No visitors found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($visitors as $visitor): ?>
                            <tr>
                                <td><?php echo $visitor['id']; ?></td>
                                <?php if ($check_column->num_rows > 0): ?>
                                    <td><strong class="text-primary"><?php echo htmlspecialchars($visitor['token_number'] ?? 'T0000'); ?></strong></td>
                                <?php endif; ?>
                                <td><strong><?php echo htmlspecialchars($visitor['visitor_name']); ?></strong></td>
                                <?php if ($check_column->num_rows > 0): ?>
                                    <td>
                                        <?php if (!empty($visitor['member_id'])): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($visitor['member_id']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($visitor['member_type'])): ?>
                                            <span class="badge <?php echo $visitor['member_type'] == 'student' ? 'bg-primary' : 'bg-success'; ?>">
                                                <?php echo ucfirst($visitor['member_type']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($visitor['purpose_of_visit']); ?></td>
                                <td>
                                    <?php echo formatDate($visitor['entry_time']); ?><br>
                                    <small class="text-muted"><?php echo date('h:i A', strtotime($visitor['entry_time'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($visitor['exit_time']): ?>
                                        <?php echo formatDate($visitor['exit_time']); ?><br>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($visitor['exit_time'])); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($visitor['exit_time']) {
                                        $entry_time = new DateTime($visitor['entry_time']);
                                        $exit_time = new DateTime($visitor['exit_time']);
                                        $duration = $entry_time->diff($exit_time);
                                        echo $duration->h . 'h ' . $duration->i . 'm';
                                    } else {
                                        echo '<span class="badge bg-warning">Inside</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($visitor['exit_time']): ?>
                                        <span class="badge bg-success">Exited</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Inside</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$visitor['exit_time']): ?>
                                        <button class="btn btn-sm btn-success" onclick="markExit(<?php echo $visitor['id']; ?>, '<?php echo htmlspecialchars($visitor['visitor_name']); ?>', '<?php echo htmlspecialchars($visitor['token_number'] ?? 'T0000'); ?>')">
                                            <i class="bi bi-box-arrow-right"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-danger" onclick="deleteVisitor(<?php echo $visitor['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
// Check schema for form display
$check_token_column = $db->query("SHOW COLUMNS FROM visitors LIKE 'token_number'");
$has_token_support = $check_token_column->num_rows > 0;
?>

<!-- Add Visitor Modal -->
<div class="modal fade" id="addVisitorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Visitor Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="visitor_name" class="form-label">Visitor Name *</label>
                            <input type="text" class="form-control" id="visitor_name" name="visitor_name" required>
                        </div>
                        <?php if ($has_token_support): ?>
                            <div class="col-md-6 mb-3">
                                <label for="member_id" class="form-label">Member ID (Optional)</label>
                                <input type="text" class="form-control" id="member_id" name="member_id" 
                                       placeholder="Enter member ID to fetch details" onchange="fetchMemberDetails()">
                                <div id="memberDetails" class="mt-2" style="display: none;">
                                    <small class="text-info">
                                        <strong>Member:</strong> <span id="memberName"></span><br>
                                        <strong>Type:</strong> <span id="memberType"></span>
                                    </small>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="col-md-6 mb-3">
                                <label for="entry_time" class="form-label">Entry Time *</label>
                                <input type="datetime-local" class="form-control" id="entry_time" name="entry_time" required>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($has_token_support): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="token_number" class="form-label">Token Number *</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="token_number" name="token_number" 
                                           placeholder="e.g., T0001" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="generateToken()">
                                        <i class="bi bi-arrow-clockwise"></i> Generate
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="entry_time" class="form-label">Entry Time *</label>
                                <input type="datetime-local" class="form-control" id="entry_time" name="entry_time" required>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label for="purpose_of_visit" class="form-label">Purpose of Visit *</label>
                        <textarea class="form-control" id="purpose_of_visit" name="purpose_of_visit" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">Add Visitor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mark Exit Modal -->
<div class="modal fade" id="exitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mark Visitor Exit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="exitForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="exit">
                <input type="hidden" name="visitor_id" id="exit_visitor_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="exit_visitor_name" class="form-label">Visitor Name</label>
                        <input type="text" class="form-control" id="exit_visitor_name" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="exit_token_number" class="form-label">Token Number</label>
                        <input type="text" class="form-control" id="exit_token_number" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="exit_time" class="form-label">Exit Time *</label>
                        <input type="datetime-local" class="form-control" id="exit_time" name="exit_time" required>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> <strong>Note:</strong> This will mark the visitor as exited and return the token.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark Exit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this visitor record? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="visitor_id" id="delete_visitor_id">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Fetch member details by ID
function fetchMemberDetails() {
    const memberId = document.getElementById('member_id').value;
    const memberDetailsDiv = document.getElementById('memberDetails');
    const memberNameSpan = document.getElementById('memberName');
    const memberTypeSpan = document.getElementById('memberType');
    
    if (memberId.length < 3) {
        memberDetailsDiv.style.display = 'none';
        return;
    }
    
    // AJAX request to fetch member details
    fetch(`visitors.php?fetch_member=${memberId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                memberNameSpan.textContent = data.name;
                memberTypeSpan.textContent = data.member_type;
                memberDetailsDiv.style.display = 'block';
                
                // Auto-fill visitor name if empty
                if (!document.getElementById('visitor_name').value) {
                    document.getElementById('visitor_name').value = data.name;
                }
            } else {
                memberDetailsDiv.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            memberDetailsDiv.style.display = 'none';
        });
}

// Generate unique token number
function generateToken() {
    const tokenInput = document.getElementById('token_number');
    const timestamp = Date.now();
    const randomNum = Math.floor(Math.random() * 1000);
    const token = 'T' + String(timestamp).slice(-4) + randomNum;
    tokenInput.value = token;
}

function markExit(visitorId, visitorName, tokenNumber) {
    document.getElementById('exit_visitor_id').value = visitorId;
    document.getElementById('exit_visitor_name').value = visitorName;
    document.getElementById('exit_token_number').value = tokenNumber;
    
    // Set current time
    const now = new Date();
    const localDateTime = now.toISOString().slice(0, 16);
    document.getElementById('exit_time').value = localDateTime;
    
    new bootstrap.Modal(document.getElementById('exitModal')).show();
}

function quickExit(visitorId, visitorName, tokenNumber) {
    document.getElementById('exit_visitor_id').value = visitorId;
    document.getElementById('exit_visitor_name').value = visitorName;
    document.getElementById('exit_token_number').value = tokenNumber;
    
    // Set current time
    const now = new Date();
    const localDateTime = now.toISOString().slice(0, 16);
    document.getElementById('exit_time').value = localDateTime;
    
    new bootstrap.Modal(document.getElementById('exitModal')).show();
}

function deleteVisitor(visitorId) {
    document.getElementById('delete_visitor_id').value = visitorId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Set default entry time to current time and generate initial token
document.addEventListener('DOMContentLoaded', function() {
    const now = new Date();
    const localDateTime = now.toISOString().slice(0, 16);
    document.getElementById('entry_time').value = localDateTime;
    document.getElementById('exit_time').value = localDateTime;
    
    // Generate initial token if token field exists
    const tokenField = document.getElementById('token_number');
    if (tokenField) {
        generateToken();
    }
});

// Handle form submission for visitor exit
document.getElementById('exitForm').addEventListener('submit', function(e) {
    const visitorId = document.getElementById('exit_visitor_id').value;
    const exitTime = document.getElementById('exit_time').value;
    
    if (!visitorId || !exitTime) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
    }
    
    // Form will submit normally
    return true;
});
</script>

<?php 
// Handle AJAX request for member lookup
if (isset($_GET['fetch_member']) && !empty($_GET['fetch_member'])) {
    header('Content-Type: application/json');
    
    $member_id = sanitize_input($_GET['fetch_member']);
    $stmt = $db->prepare("SELECT name, member_type FROM members WHERE member_id = ?");
    $stmt->bind_param("s", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $member = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'name' => $member['name'],
            'member_type' => $member['member_type']
        ]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}
?>

<?php require_once '../includes/footer.php'; ?>
