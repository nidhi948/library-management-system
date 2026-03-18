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
                // Add new member
                $name = sanitize_input($_POST['name']);
                $email = sanitize_input($_POST['email']);
                $phone = sanitize_input($_POST['phone']);
                $member_type = sanitize_input($_POST['member_type']);
                $member_id = sanitize_input($_POST['member_id']);
                $department = sanitize_input($_POST['department']);
                $membership_date = sanitize_input($_POST['membership_date']);
                
                if (empty($name) || empty($email) || empty($phone) || empty($member_type) || empty($member_id) || empty($membership_date)) {
                    $error = "Please fill in all required fields.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = "Please enter a valid email address.";
                } else {
                    // Check if email already exists
                    $stmt = $db->prepare("SELECT id FROM members WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $error = "A member with this email already exists.";
                    } else {
                        // Check if member ID already exists
                        $stmt = $db->prepare("SELECT id FROM members WHERE member_id = ?");
                        $stmt->bind_param("s", $member_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $error = "A member with this ID already exists.";
                        } else {
                            // Insert new member
                            $stmt = $db->prepare("INSERT INTO members (name, email, phone, member_type, member_id, department, membership_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("sssssss", $name, $email, $phone, $member_type, $member_id, $department, $membership_date);
                            
                            if ($stmt->execute()) {
                                $message = "Member added successfully!";
                            } else {
                                $error = "Error adding member: " . $db->getError();
                            }
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'edit') {
                // Edit existing member
                $member_id_db = intval($_POST['member_id']);
                $name = sanitize_input($_POST['name']);
                $email = sanitize_input($_POST['email']);
                $phone = sanitize_input($_POST['phone']);
                $member_type = sanitize_input($_POST['member_type']);
                $member_code = sanitize_input($_POST['member_id_code']);
                $department = sanitize_input($_POST['department']);
                $membership_date = sanitize_input($_POST['membership_date']);
                
                if (empty($name) || empty($email) || empty($phone) || empty($member_type) || empty($member_code) || empty($membership_date)) {
                    $error = "Please fill in all required fields.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = "Please enter a valid email address.";
                } else {
                    // Check if email exists for another member
                    $stmt = $db->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
                    $stmt->bind_param("si", $email, $member_id_db);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $error = "Another member with this email already exists.";
                    } else {
                        // Check if member ID exists for another member
                        $stmt = $db->prepare("SELECT id FROM members WHERE member_id = ? AND id != ?");
                        $stmt->bind_param("si", $member_code, $member_id_db);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $error = "Another member with this ID already exists.";
                        } else {
                            // Update member
                            $stmt = $db->prepare("UPDATE members SET name = ?, email = ?, phone = ?, member_type = ?, member_id = ?, department = ?, membership_date = ? WHERE id = ?");
                            $stmt->bind_param("sssssssi", $name, $email, $phone, $member_type, $member_code, $department, $membership_date, $member_id_db);
                            
                            if ($stmt->execute()) {
                                $message = "Member updated successfully!";
                            } else {
                                $error = "Error updating member: " . $db->getError();
                            }
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'delete') {
                // Delete member
                $member_id_db = intval($_POST['member_id']);
                
                // Check if member has issued books
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM issued_books WHERE member_id = ? AND status = 'issued'");
                $stmt->bind_param("i", $member_id_db);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                
                if ($row['count'] > 0) {
                    $error = "Cannot delete member. They have books that haven't been returned.";
                } else {
                    // Delete member
                    $stmt = $db->prepare("DELETE FROM members WHERE id = ?");
                    $stmt->bind_param("i", $member_id_db);
                    
                    if ($stmt->execute()) {
                        $message = "Member deleted successfully!";
                    } else {
                        $error = "Error deleting member: " . $db->getError();
                    }
                }
                $stmt->close();
            }
        }
    }
}

// Get search term
$search = sanitize_input($_GET['search'] ?? '');

// Build query
$query = "SELECT *, 
                (SELECT COUNT(*) FROM issued_books WHERE member_id = members.id AND status = 'issued') as issued_count
          FROM members WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR member_id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$query .= " ORDER BY name ASC";

// Execute query
$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}
$stmt->close();

// Get member for editing (if requested)
$edit_member = null;
if (isset($_GET['edit_id'])) {
    $member_id = intval($_GET['edit_id']);
    $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_member = $result->fetch_assoc();
    }
    $stmt->close();
}
?>

<!-- Members Management Content -->
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Members Management</h2>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="bi bi-person-plus"></i> Add New Member
        </button>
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
    
    <!-- Search -->
    <div class="table-container mb-4">
        <form method="GET">
            <div class="row g-3">
                <div class="col-md-10">
                    <input type="text" class="form-control search-input" name="search" 
                           placeholder="Search by name, email, or phone..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-search"></i> Search
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Members Table -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover" id="membersTable">
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Membership Date</th>
                        <th>Books Issued</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">No members found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($member['member_id']); ?></strong></td>
                                <td>
                                    <span class="badge <?php echo $member['member_type'] == 'student' ? 'bg-primary' : 'bg-success'; ?>">
                                        <?php echo ucfirst($member['member_type']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo htmlspecialchars($member['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                <td><?php echo htmlspecialchars($member['department'] ?? '-'); ?></td>
                                <td><?php echo formatDate($member['membership_date']); ?></td>
                                <td>
                                    <span class="badge <?php echo $member['issued_count'] > 0 ? 'bg-warning' : 'bg-success'; ?>">
                                        <?php echo $member['issued_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editMember(<?php echo $member['id']; ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteMember(<?php echo $member['id']; ?>)">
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

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="member_type" class="form-label">Member Type *</label>
                            <select class="form-select" id="member_type" name="member_type" required onchange="updateMemberIdPrefix()">
                                <option value="">Select type...</option>
                                <option value="student">Student</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="member_id" class="form-label">Member ID *</label>
                            <input type="text" class="form-control" id="member_id" name="member_id" 
                                   placeholder="e.g., STU0001 or STF0001" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department" 
                                   placeholder="e.g., Computer Science">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="membership_date" class="form-label">Membership Date *</label>
                            <input type="date" class="form-control" id="membership_date" name="membership_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editMemberForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="member_id" id="edit_member_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_member_type" class="form-label">Member Type *</label>
                            <select class="form-select" id="edit_member_type" name="member_type" required onchange="updateEditMemberIdPrefix()">
                                <option value="">Select type...</option>
                                <option value="student">Student</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_member_id_code" class="form-label">Member ID *</label>
                            <input type="text" class="form-control" id="edit_member_id_code" name="member_id_code" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="edit_department" name="department">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_membership_date" class="form-label">Membership Date *</label>
                            <input type="date" class="form-control" id="edit_membership_date" name="membership_date" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update Member</button>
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
                <p>Are you sure you want to delete this member? This action cannot be undone.</p>
                <p><strong>Note:</strong> Members with issued books cannot be deleted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="member_id" id="delete_member_id">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateMemberIdPrefix() {
    const memberType = document.getElementById('member_type').value;
    const memberIdInput = document.getElementById('member_id');
    
    if (memberType === 'student') {
        memberIdInput.placeholder = 'e.g., STU0001';
    } else if (memberType === 'staff') {
        memberIdInput.placeholder = 'e.g., STF0001';
    }
}

function updateEditMemberIdPrefix() {
    const memberType = document.getElementById('edit_member_type').value;
    const memberIdInput = document.getElementById('edit_member_id_code');
    
    if (memberType === 'student') {
        memberIdInput.placeholder = 'e.g., STU0001';
    } else if (memberType === 'staff') {
        memberIdInput.placeholder = 'e.g., STF0001';
    }
}

function editMember(memberId) {
    // Load member data via AJAX or use data from server
    fetch('members.php?edit_id=' + memberId)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_member_id').value = data.id;
            document.getElementById('edit_member_type').value = data.member_type;
            document.getElementById('edit_member_id_code').value = data.member_id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_phone').value = data.phone;
            document.getElementById('edit_department').value = data.department || '';
            document.getElementById('edit_membership_date').value = data.membership_date;
            
            updateEditMemberIdPrefix();
            new bootstrap.Modal(document.getElementById('editMemberModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function deleteMember(memberId) {
    document.getElementById('delete_member_id').value = memberId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

<?php if ($edit_member): ?>
// Auto-open edit modal if edit_id is in URL
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('edit_member_id').value = <?php echo $edit_member['id']; ?>;
    document.getElementById('edit_member_type').value = '<?php echo $edit_member['member_type']; ?>';
    document.getElementById('edit_member_id_code').value = '<?php echo $edit_member['member_id']; ?>';
    document.getElementById('edit_name').value = '<?php echo addslashes($edit_member['name']); ?>';
    document.getElementById('edit_email').value = '<?php echo $edit_member['email']; ?>';
    document.getElementById('edit_phone').value = '<?php echo $edit_member['phone']; ?>';
    document.getElementById('edit_department').value = '<?php echo addslashes($edit_member['department'] ?? ''); ?>';
    document.getElementById('edit_membership_date').value = '<?php echo $edit_member['membership_date']; ?>';
    
    updateEditMemberIdPrefix();
    new bootstrap.Modal(document.getElementById('editMemberModal')).show();
});
<?php endif; ?>
</script>

<?php 
// Handle AJAX request for edit member data
if (isset($_GET['edit_id']) && !empty($_GET['edit_id'])) {
    header('Content-Type: application/json');
    echo json_encode($edit_member);
    exit();
}
?>

<?php require_once '../includes/footer.php'; ?>
