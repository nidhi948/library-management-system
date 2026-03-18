<?php
require_once '../includes/header.php';
requireLogin();

// Get dashboard statistics
$total_books = 0;
$total_members = 0;
$issued_books = 0;
$visitors_today = 0;

// Get total books
$stmt = $db->prepare("SELECT COUNT(*) as count FROM books");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total_books = $row['count'];
}
$stmt->close();

// Get total members
$stmt = $db->prepare("SELECT COUNT(*) as count FROM members");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total_members = $row['count'];
}
$stmt->close();

// Get issued books count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM issued_books WHERE status = 'issued'");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $issued_books = $row['count'];
}
$stmt->close();

// Get visitors today
$stmt = $db->prepare("SELECT COUNT(*) as count FROM visitors WHERE DATE(entry_time) = CURDATE()");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $visitors_today = $row['count'];
}
$stmt->close();

// Get recent issued books
$recent_issued = [];
$stmt = $db->prepare("
    SELECT ib.id, b.title, b.author, m.name as member_name, ib.issue_date, ib.due_date, ib.status
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN members m ON ib.member_id = m.id
    ORDER BY ib.issue_date DESC
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recent_issued[] = $row;
    }
}
$stmt->close();

// Get recent visitors
$recent_visitors = [];
$stmt = $db->prepare("
    SELECT visitor_name, purpose_of_visit, entry_time, exit_time
    FROM visitors
    ORDER BY entry_time DESC
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recent_visitors[] = $row;
    }
}
$stmt->close();

// Get overdue books
$overdue_books = [];
$stmt = $db->prepare("
    SELECT ib.id, b.title, b.author, m.name as member_name, ib.issue_date, ib.due_date, 
           DATEDIFF(CURDATE(), ib.due_date) as days_overdue
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN members m ON ib.member_id = m.id
    WHERE ib.status = 'issued' AND ib.due_date < CURDATE()
    ORDER BY ib.due_date ASC
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $overdue_books[] = $row;
    }
}
$stmt->close();
?>

<!-- Dashboard Content -->
<div class="container-fluid">
    <h2 class="mb-4">Dashboard Overview</h2>
    
    <!-- Dashboard Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="dashboard-card primary">
                <div class="card-icon">
                    <i class="bi bi-book"></i>
                </div>
                <h3><?php echo number_format($total_books); ?></h3>
                <p>Total Books</p>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="dashboard-card success">
                <div class="card-icon">
                    <i class="bi bi-people"></i>
                </div>
                <h3><?php echo number_format($total_members); ?></h3>
                <p>Total Members</p>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="dashboard-card warning">
                <div class="card-icon">
                    <i class="bi bi-book-half"></i>
                </div>
                <h3><?php echo number_format($issued_books); ?></h3>
                <p>Issued Books</p>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="dashboard-card info">
                <div class="card-icon">
                    <i class="bi bi-person-check"></i>
                </div>
                <h3><?php echo number_format($visitors_today); ?></h3>
                <p>Visitors Today</p>
            </div>
        </div>
    </div>
    
    <!-- Tables Row -->
    <div class="row">
        <!-- Recent Issued Books -->
        <div class="col-lg-4 mb-4">
            <div class="table-container">
                <h5 class="mb-3">Recent Issued Books</h5>
                <?php if (empty($recent_issued)): ?>
                    <p class="text-muted">No books issued recently.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Member</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_issued as $book): ?>
                                    <tr>
                                        <td>
                                            <small>
                                                <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                                                <?php echo htmlspecialchars($book['author']); ?>
                                            </small>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($book['member_name']); ?></small></td>
                                        <td><small><?php echo formatDate($book['due_date']); ?></small></td>
                                        <td>
                                            <?php if ($book['status'] == 'issued'): ?>
                                                <span class="badge badge-warning">Issued</span>
                                            <?php elseif ($book['status'] == 'returned'): ?>
                                                <span class="badge badge-success">Returned</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Overdue</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Visitors -->
        <div class="col-lg-4 mb-4">
            <div class="table-container">
                <h5 class="mb-3">Recent Visitors</h5>
                <?php if (empty($recent_visitors)): ?>
                    <p class="text-muted">No visitors today.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Purpose</th>
                                    <th>Entry Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_visitors as $visitor): ?>
                                    <tr>
                                        <td><small><?php echo htmlspecialchars($visitor['visitor_name']); ?></small></td>
                                        <td><small><?php echo htmlspecialchars(substr($visitor['purpose_of_visit'], 0, 20)); ?>...</small></td>
                                        <td><small><?php echo date('h:i A', strtotime($visitor['entry_time'])); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Overdue Books -->
        <div class="col-lg-4 mb-4">
            <div class="table-container">
                <h5 class="mb-3">Overdue Books</h5>
                <?php if (empty($overdue_books)): ?>
                    <p class="text-muted">No overdue books.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Member</th>
                                    <th>Days</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overdue_books as $book): ?>
                                    <tr>
                                        <td>
                                            <small>
                                                <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                            </small>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($book['member_name']); ?></small></td>
                                        <td>
                                            <span class="badge badge-danger">
                                                <?php echo $book['days_overdue']; ?> days
                                            </span>
                                        </td>
                                        <td>
                                            <a href="issue_return.php" class="btn btn-sm btn-primary">
                                                <i class="bi bi-arrow-return-left"></i> Return
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="table-container">
                <h5 class="mb-3">Quick Actions</h5>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="books.php?action=add" class="btn btn-primary w-100">
                            <i class="bi bi-plus-circle"></i> Add New Book
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="members.php?action=add" class="btn btn-success w-100">
                            <i class="bi bi-person-plus"></i> Add New Member
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="issue_return.php" class="btn btn-warning w-100">
                            <i class="bi bi-book-half"></i> Issue Book
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="visitors.php?action=add" class="btn btn-info w-100">
                            <i class="bi bi-person-check"></i> Add Visitor
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
