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
            if ($_POST['action'] == 'issue') {
                // Issue book
                $book_id = intval($_POST['book_id']);
                $member_id = intval($_POST['member_id']);
                $issue_date = sanitize_input($_POST['issue_date']);
                $due_date = sanitize_input($_POST['due_date']);
                
                if (empty($book_id) || empty($member_id) || empty($issue_date) || empty($due_date)) {
                    $error = "Please fill in all required fields.";
                } else {
                    // Check if book is available
                    $stmt = $db->prepare("SELECT available_copies FROM books WHERE id = ?");
                    $stmt->bind_param("i", $book_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $book = $result->fetch_assoc();
                    
                    if ($book['available_copies'] <= 0) {
                        $error = "This book is not available for issuing.";
                    } else {
                        // Check if member already has this book issued
                        $stmt = $db->prepare("SELECT id FROM issued_books WHERE book_id = ? AND member_id = ? AND status = 'issued'");
                        $stmt->bind_param("ii", $book_id, $member_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $error = "This member already has this book issued.";
                        } else {
                            // Start transaction
                            $db->conn->begin_transaction();
                            
                            try {
                                // Issue the book
                                $stmt = $db->prepare("INSERT INTO issued_books (book_id, member_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, 'issued')");
                                $stmt->bind_param("iiss", $book_id, $member_id, $issue_date, $due_date);
                                $stmt->execute();
                                
                                // Update available copies
                                $stmt = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                                $stmt->bind_param("i", $book_id);
                                $stmt->execute();
                                
                                // Commit transaction
                                $db->conn->commit();
                                $message = "Book issued successfully!";
                            } catch (Exception $e) {
                                // Rollback transaction
                                $db->conn->rollback();
                                $error = "Error issuing book: " . $e->getMessage();
                            }
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'return') {
                // Return book
                $issued_id = intval($_POST['issued_id']);
                $return_date = sanitize_input($_POST['return_date']);
                
                if (empty($issued_id) || empty($return_date)) {
                    $error = "Please fill in all required fields.";
                } else {
                    // Get issued book details
                    $stmt = $db->prepare("
                        SELECT ib.id, ib.book_id, ib.due_date, b.title, m.name as member_name 
                        FROM issued_books ib 
                        JOIN books b ON ib.book_id = b.id 
                        JOIN members m ON ib.member_id = m.id 
                        WHERE ib.id = ? AND ib.status = 'issued'
                    ");
                    $stmt->bind_param("i", $issued_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows === 0) {
                        $error = "Invalid issued book record.";
                    } else {
                        $issued_book = $result->fetch_assoc();
                        
                        // Calculate fine if overdue
                        $fine = 0.00;
                        if (strtotime($return_date) > strtotime($issued_book['due_date'])) {
                            $days_overdue = (strtotime($return_date) - strtotime($issued_book['due_date'])) / (60 * 60 * 24);
                            $fine = min($days_overdue * 2.00, 50.00); // $2 per day, max $50
                        }
                        
                        // Start transaction
                        $db->conn->begin_transaction();
                        
                        try {
                            // Update issued book record
                            $stmt = $db->prepare("
                                UPDATE issued_books 
                                SET return_date = ?, fine = ?, status = 'returned' 
                                WHERE id = ?
                            ");
                            $stmt->bind_param("sdi", $return_date, $fine, $issued_id);
                            $stmt->execute();
                            
                            // Update available copies
                            $stmt = $db->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
                            $stmt->bind_param("i", $issued_book['book_id']);
                            $stmt->execute();
                            
                            // Commit transaction
                            $db->conn->commit();
                            
                            $message = "Book returned successfully!";
                            if ($fine > 0) {
                                $message .= " Fine: $" . number_format($fine, 2);
                            }
                        } catch (Exception $e) {
                            // Rollback transaction
                            $db->conn->rollback();
                            $error = "Error returning book: " . $e->getMessage();
                        }
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// Get issued books
$stmt = $db->prepare("
    SELECT ib.id, ib.issue_date, ib.due_date, ib.return_date, ib.fine, ib.status,
           b.id as book_id, b.title, b.author, b.isbn,
           m.id as member_id, m.name as member_name, m.email, m.member_type, m.member_id as member_code
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN members m ON ib.member_id = m.id
    ORDER BY ib.issue_date DESC
");
$stmt->execute();
$result = $stmt->get_result();
$issued_books = [];
while ($row = $result->fetch_assoc()) {
    $issued_books[] = $row;
}
$stmt->close();

// Get available books for issuing
$stmt = $db->prepare("SELECT id, title, author, isbn FROM books WHERE available_copies > 0 ORDER BY title ASC");
$stmt->execute();
$result = $stmt->get_result();
$available_books = [];
while ($row = $result->fetch_assoc()) {
    $available_books[] = $row;
}
$stmt->close();

// Get all members
$stmt = $db->prepare("SELECT id, name, email, member_type, member_id FROM members ORDER BY name ASC");
$stmt->execute();
$result = $stmt->get_result();
$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}
$stmt->close();
?>

<!-- Issue/Return Books Content -->
<div class="container-fluid">
    <h2 class="mb-4">Issue & Return Books</h2>
    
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
    
    <div class="row">
        <!-- Issue Book Form -->
        <div class="col-lg-5 mb-4">
            <div class="form-container">
                <h5 class="mb-3">Issue New Book</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="issue">
                    
                    <div class="mb-3">
                        <label for="book_id" class="form-label">Select Book *</label>
                        <select class="form-select" id="book_id" name="book_id" required>
                            <option value="">Choose a book...</option>
                            <?php foreach ($available_books as $book): ?>
                                <option value="<?php echo $book['id']; ?>">
                                    <?php echo htmlspecialchars($book['title']); ?> - <?php echo htmlspecialchars($book['author']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Select Member *</label>
                        <select class="form-select" id="member_id" name="member_id" required>
                            <option value="">Choose a member...</option>
                            <?php foreach ($members as $member): ?>
                                <option value="<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['member_id']); ?> - <?php echo htmlspecialchars($member['name']); ?> 
                                    (<?php echo ucfirst($member['member_type']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="issue_date" class="form-label">Issue Date *</label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="due_date" class="form-label">Due Date *</label>
                            <input type="date" class="form-control" id="due_date" name="due_date" 
                                   value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-book-half"></i> Issue Book
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Return Book Form -->
        <div class="col-lg-7 mb-4">
            <div class="form-container">
                <h5 class="mb-3">Return Book</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="return">
                    
                    <div class="mb-3">
                        <label for="issued_id" class="form-label">Select Issued Book *</label>
                        <select class="form-select" id="issued_id" name="issued_id" required onchange="showBookDetails()">
                            <option value="">Choose an issued book...</option>
                            <?php foreach ($issued_books as $book): ?>
                                <?php if ($book['status'] == 'issued'): ?>
                                    <option value="<?php echo $book['id']; ?>"
                                            data-title="<?php echo htmlspecialchars($book['title']); ?>"
                                            data-member="<?php echo htmlspecialchars($book['member_name']); ?>"
                                            data-member-code="<?php echo htmlspecialchars($book['member_code']); ?>"
                                            data-member-type="<?php echo htmlspecialchars($book['member_type']); ?>"
                                            data-due-date="<?php echo $book['due_date']; ?>">
                                        <?php echo htmlspecialchars($book['member_code']); ?> - <?php echo htmlspecialchars($book['title']); ?> (<?php echo ucfirst($book['member_type']); ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="bookDetails" class="alert alert-info" style="display: none;">
                        <small>
                            <strong>Book:</strong> <span id="detailTitle"></span><br>
                            <strong>Member ID:</strong> <span id="detailMemberCode"></span><br>
                            <strong>Member:</strong> <span id="detailMember"></span> (<span id="detailMemberType"></span>)<br>
                            <strong>Due Date:</strong> <span id="detailDueDate"></span><br>
                            <strong>Days Overdue:</strong> <span id="detailOverdue"></span>
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="return_date" class="form-label">Return Date *</label>
                        <input type="date" class="form-control" id="return_date" name="return_date" 
                               value="<?php echo date('Y-m-d'); ?>" required onchange="calculateFine()">
                    </div>
                    
                    <div id="fineInfo" class="alert alert-warning" style="display: none;">
                        <strong>Fine Amount: $<span id="fineAmount">0.00</span></strong><br>
                        <small>$2.00 per day (Maximum: $50.00)</small>
                    </div>
                    
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-arrow-return-left"></i> Return Book
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Issued Books Table -->
    <div class="table-container">
        <h5 class="mb-3">Issued Books History</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>Member ID</th>
                        <th>Member</th>
                        <th>Type</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Fine</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($issued_books)): ?>
                        <tr>
                            <td colspan="12" class="text-center text-muted">No books issued yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($issued_books as $book): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><strong><?php echo htmlspecialchars($book['member_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['member_name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $book['member_type'] == 'student' ? 'bg-primary' : 'bg-success'; ?>">
                                        <?php echo ucfirst($book['member_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($book['issue_date']); ?></td>
                                <td><?php echo formatDate($book['due_date']); ?></td>
                                <td>
                                    <?php echo $book['return_date'] ? formatDate($book['return_date']) : '-'; ?>
                                </td>
                                <td>
                                    <?php if ($book['fine'] > 0): ?>
                                        <span class="badge bg-danger">$<?php echo number_format($book['fine'], 2); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($book['status'] == 'issued'): ?>
                                        <?php 
                                        $days_overdue = (strtotime(date('Y-m-d')) - strtotime($book['due_date'])) / (60 * 60 * 24);
                                        if ($days_overdue > 0): ?>
                                            <span class="badge bg-danger">Overdue (<?php echo floor($days_overdue); ?> days)</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Issued</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-success">Returned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($book['status'] == 'issued'): ?>
                                        <button class="btn btn-sm btn-success" onclick="quickReturn(<?php echo $book['id']; ?>)">
                                            <i class="bi bi-arrow-return-left"></i> Return
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function showBookDetails() {
    const select = document.getElementById('issued_id');
    const detailsDiv = document.getElementById('bookDetails');
    const selectedOption = select.options[select.selectedIndex];
    
    if (select.value) {
        document.getElementById('detailTitle').textContent = selectedOption.getAttribute('data-title');
        document.getElementById('detailMemberCode').textContent = selectedOption.getAttribute('data-member-code');
        document.getElementById('detailMember').textContent = selectedOption.getAttribute('data-member');
        document.getElementById('detailMemberType').textContent = selectedOption.getAttribute('data-member-type');
        document.getElementById('detailDueDate').textContent = formatDate(selectedOption.getAttribute('data-due-date'));
        
        const dueDate = new Date(selectedOption.getAttribute('data-due-date'));
        const today = new Date(document.getElementById('return_date').value);
        const daysOverdue = Math.max(0, Math.floor((today - dueDate) / (1000 * 60 * 60 * 24)));
        
        document.getElementById('detailOverdue').textContent = daysOverdue + ' days';
        
        detailsDiv.style.display = 'block';
        calculateFine();
    } else {
        detailsDiv.style.display = 'none';
        document.getElementById('fineInfo').style.display = 'none';
    }
}

function calculateFine() {
    const select = document.getElementById('issued_id');
    const returnDate = document.getElementById('return_date').value;
    const fineInfo = document.getElementById('fineInfo');
    const fineAmount = document.getElementById('fineAmount');
    
    if (select.value && returnDate) {
        const selectedOption = select.options[select.selectedIndex];
        const dueDate = new Date(selectedOption.getAttribute('data-due-date'));
        const returnDateObj = new Date(returnDate);
        
        const daysOverdue = Math.max(0, Math.floor((returnDateObj - dueDate) / (1000 * 60 * 60 * 24)));
        const fine = Math.min(daysOverdue * 2.00, 50.00);
        
        if (fine > 0) {
            fineAmount.textContent = fine.toFixed(2);
            fineInfo.style.display = 'block';
        } else {
            fineInfo.style.display = 'none';
        }
    } else {
        fineInfo.style.display = 'none';
    }
}

function quickReturn(issuedId) {
    document.getElementById('issued_id').value = issuedId;
    showBookDetails();
    document.getElementById('issued_id').scrollIntoView({ behavior: 'smooth' });
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

// Set minimum date for return date
document.addEventListener('DOMContentLoaded', function() {
    const returnDateInput = document.getElementById('return_date');
    const today = new Date().toISOString().split('T')[0];
    returnDateInput.setAttribute('min', today);
});
</script>

<?php require_once '../includes/footer.php'; ?>
