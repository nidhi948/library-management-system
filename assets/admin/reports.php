<?php
require_once '../includes/header.php';
requireLogin();

// Get report type from URL
$report_type = sanitize_input($_GET['type'] ?? 'issued');
$date_from = sanitize_input($_GET['date_from'] ?? date('Y-m-01'));
$date_to = sanitize_input($_GET['date_to'] ?? date('Y-m-d'));

// Initialize report data
$report_data = [];
$report_title = '';

switch ($report_type) {
    case 'issued':
        $report_title = 'Issued Books Report';
        $stmt = $db->prepare("
            SELECT ib.id, ib.issue_date, ib.due_date, ib.return_date, ib.fine, ib.status,
                   b.title, b.author, b.isbn,
                   m.name as member_name, m.email
            FROM issued_books ib
            JOIN books b ON ib.book_id = b.id
            JOIN members m ON ib.member_id = m.id
            WHERE DATE(ib.issue_date) BETWEEN ? AND ?
            ORDER BY ib.issue_date DESC
        ");
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    case 'overdue':
        $report_title = 'Overdue Books Report';
        $stmt = $db->prepare("
            SELECT ib.id, ib.issue_date, ib.due_date,
                   DATEDIFF(CURDATE(), ib.due_date) as days_overdue,
                   b.title, b.author, b.isbn,
                   m.name as member_name, m.email, m.phone
            FROM issued_books ib
            JOIN books b ON ib.book_id = b.id
            JOIN members m ON ib.member_id = m.id
            WHERE ib.status = 'issued' AND ib.due_date < CURDATE()
            ORDER BY ib.due_date ASC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    case 'visitors_daily':
        $report_title = 'Daily Visitors Report';
        $stmt = $db->prepare("
            SELECT DATE(entry_time) as visit_date,
                   COUNT(*) as total_visitors,
                   SUM(CASE WHEN exit_time IS NULL THEN 1 ELSE 0 END) as still_inside,
                   AVG(TIMESTAMPDIFF(MINUTE, entry_time, COALESCE(exit_time, NOW()))) as avg_duration_minutes
            FROM visitors
            WHERE DATE(entry_time) BETWEEN ? AND ?
            GROUP BY DATE(entry_time)
            ORDER BY visit_date DESC
        ");
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    case 'visitors_weekly':
        $report_title = 'Weekly Visitors Report';
        $stmt = $db->prepare("
            SELECT YEARWEEK(entry_time) as week,
               MIN(DATE(entry_time)) as week_start,
               MAX(DATE(entry_time)) as week_end,
               COUNT(*) as total_visitors,
               SUM(CASE WHEN exit_time IS NULL THEN 1 ELSE 0 END) as still_inside
            FROM visitors
            WHERE DATE(entry_time) BETWEEN ? AND ?
            GROUP BY YEARWEEK(entry_time)
            ORDER BY week DESC
        ");
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    case 'popular_books':
        $report_title = 'Most Popular Books Report';
        $stmt = $db->prepare("
            SELECT b.id, b.title, b.author, b.category,
                   COUNT(ib.id) as times_issued,
                   COUNT(DISTINCT ib.member_id) as unique_members
            FROM books b
            LEFT JOIN issued_books ib ON b.id = ib.book_id
            GROUP BY b.id, b.title, b.author, b.category
            ORDER BY times_issued DESC
            LIMIT 20
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    case 'member_activity':
        $report_title = 'Member Activity Report';
        $stmt = $db->prepare("
            SELECT m.id, m.name, m.email, m.membership_date,
                   COUNT(ib.id) as total_books_issued,
                   SUM(CASE WHEN ib.status = 'issued' THEN 1 ELSE 0 END) as currently_holding,
                   SUM(ib.fine) as total_fines_paid
            FROM members m
            LEFT JOIN issued_books ib ON m.id = ib.member_id
            GROUP BY m.id, m.name, m.email, m.membership_date
            ORDER BY total_books_issued DESC
            LIMIT 50
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
        
    default:
        $report_title = 'Issued Books Report';
        $stmt = $db->prepare("
            SELECT ib.id, ib.issue_date, ib.due_date, ib.return_date, ib.fine, ib.status,
                   b.title, b.author, b.isbn,
                   m.name as member_name, m.email
            FROM issued_books ib
            JOIN books b ON ib.book_id = b.id
            JOIN members m ON ib.member_id = m.id
            WHERE DATE(ib.issue_date) BETWEEN ? AND ?
            ORDER BY ib.issue_date DESC
        ");
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
        break;
}

// Calculate summary statistics
$total_records = count($report_data);
$summary_stats = [];

if ($report_type == 'issued') {
    $total_fine_collected = array_sum(array_column($report_data, 'fine'));
    $returned_books = count(array_filter($report_data, function($row) { return $row['status'] == 'returned'; }));
    $currently_issued = count(array_filter($report_data, function($row) { return $row['status'] == 'issued'; }));
    
    $summary_stats = [
        'Total Transactions' => $total_records,
        'Total Fine Collected' => '$' . number_format($total_fine_collected, 2),
        'Returned Books' => $returned_books,
        'Currently Issued' => $currently_issued
    ];
} elseif ($report_type == 'overdue') {
    $total_overdue_books = $total_records;
    $total_fine_potential = array_sum(array_map(function($row) {
        return min($row['days_overdue'] * 2.00, 50.00);
    }, $report_data));
    
    $summary_stats = [
        'Overdue Books' => $total_overdue_books,
        'Potential Fine Revenue' => '$' . number_format($total_fine_potential, 2),
        'Average Days Overdue' => $total_records > 0 ? round(array_sum(array_column($report_data, 'days_overdue')) / $total_records, 1) : 0
    ];
} elseif ($report_type == 'visitors_daily') {
    $total_visitors = array_sum(array_column($report_data, 'total_visitors'));
    $avg_daily_visitors = $total_records > 0 ? round($total_visitors / $total_records, 1) : 0;
    
    $summary_stats = [
        'Total Visitors' => $total_visitors,
        'Average Daily Visitors' => $avg_daily_visitors,
        'Report Period Days' => $total_records,
        'Still Inside' => array_sum(array_column($report_data, 'still_inside'))
    ];
}
?>

<!-- Reports Content -->
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Reports</h2>
        <div>
            <button class="btn btn-outline-primary btn-sm me-2" onclick="window.print()">
                <i class="bi bi-printer"></i> Print
            </button>
            <button class="btn btn-outline-success btn-sm" onclick="exportToCSV('reportTable', '<?php echo $report_type; ?>_<?php echo date('Y-m-d'); ?>.csv')">
                <i class="bi bi-download"></i> Export CSV
            </button>
        </div>
    </div>
    
    <!-- Report Selection Form -->
    <div class="table-container mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="type" class="form-label">Report Type</label>
                <select class="form-select" id="type" name="type" onchange="this.form.submit()">
                    <option value="issued" <?php echo $report_type == 'issued' ? 'selected' : ''; ?>>Issued Books</option>
                    <option value="overdue" <?php echo $report_type == 'overdue' ? 'selected' : ''; ?>>Overdue Books</option>
                    <option value="visitors_daily" <?php echo $report_type == 'visitors_daily' ? 'selected' : ''; ?>>Daily Visitors</option>
                    <option value="visitors_weekly" <?php echo $report_type == 'visitors_weekly' ? 'selected' : ''; ?>>Weekly Visitors</option>
                    <option value="popular_books" <?php echo $report_type == 'popular_books' ? 'selected' : ''; ?>>Popular Books</option>
                    <option value="member_activity" <?php echo $report_type == 'member_activity' ? 'selected' : ''; ?>>Member Activity</option>
                </select>
            </div>
            <?php if (in_array($report_type, ['issued', 'visitors_daily', 'visitors_weekly'])): ?>
                <div class="col-md-3">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
            <?php endif; ?>
            <div class="col-md-<?php echo in_array($report_type, ['issued', 'visitors_daily', 'visitors_weekly']) ? '3' : '9'; ?> d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Generate Report
                </button>
            </div>
        </form>
    </div>
    
    <!-- Summary Statistics -->
    <?php if (!empty($summary_stats)): ?>
        <div class="row mb-4">
            <?php foreach ($summary_stats as $label => $value): ?>
                <div class="col-md-3 mb-3">
                    <div class="dashboard-card info">
                        <div class="card-icon">
                            <i class="bi bi-bar-chart"></i>
                        </div>
                        <h3><?php echo $value; ?></h3>
                        <p><?php echo $label; ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <!-- Report Table -->
    <div class="table-container">
        <h5 class="mb-3"><?php echo $report_title; ?></h5>
        <p class="text-muted mb-3">
            <?php 
            if (in_array($report_type, ['issued', 'visitors_daily', 'visitors_weekly'])) {
                echo "Period: " . formatDate($date_from) . " to " . formatDate($date_to);
            }
            ?>
        </p>
        
        <div class="table-responsive">
            <table class="table table-hover" id="reportTable">
                <thead>
                    <?php if ($report_type == 'issued'): ?>
                        <tr>
                            <th>ID</th>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Member</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Fine</th>
                            <th>Status</th>
                        </tr>
                    <?php elseif ($report_type == 'overdue'): ?>
                        <tr>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Member</th>
                            <th>Member Email</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Potential Fine</th>
                            <th>Action</th>
                        </tr>
                    <?php elseif ($report_type == 'visitors_daily'): ?>
                        <tr>
                            <th>Date</th>
                            <th>Total Visitors</th>
                            <th>Still Inside</th>
                            <th>Average Duration</th>
                        </tr>
                    <?php elseif ($report_type == 'visitors_weekly'): ?>
                        <tr>
                            <th>Week</th>
                            <th>Week Start</th>
                            <th>Week End</th>
                            <th>Total Visitors</th>
                            <th>Still Inside</th>
                        </tr>
                    <?php elseif ($report_type == 'popular_books'): ?>
                        <tr>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Times Issued</th>
                            <th>Unique Members</th>
                        </tr>
                    <?php elseif ($report_type == 'member_activity'): ?>
                        <tr>
                            <th>Member Name</th>
                            <th>Email</th>
                            <th>Membership Date</th>
                            <th>Total Books Issued</th>
                            <th>Currently Holding</th>
                            <th>Total Fines</th>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php if (empty($report_data)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted">No data found for the selected criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($report_data as $row): ?>
                            <?php if ($report_type == 'issued'): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars($row['author']); ?></td>
                                    <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                                    <td><?php echo formatDate($row['issue_date']); ?></td>
                                    <td><?php echo formatDate($row['due_date']); ?></td>
                                    <td><?php echo $row['return_date'] ? formatDate($row['return_date']) : '-'; ?></td>
                                    <td><?php echo $row['fine'] > 0 ? '$' . number_format($row['fine'], 2) : '-'; ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'issued'): ?>
                                            <span class="badge badge-warning">Issued</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Returned</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php elseif ($report_type == 'overdue'): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars($row['author']); ?></td>
                                    <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo formatDate($row['due_date']); ?></td>
                                    <td><span class="badge badge-danger"><?php echo $row['days_overdue']; ?> days</span></td>
                                    <td>$<?php echo number_format(min($row['days_overdue'] * 2.00, 50.00), 2); ?></td>
                                    <td>
                                        <a href="issue_return.php" class="btn btn-sm btn-primary">
                                            <i class="bi bi-arrow-return-left"></i> Return
                                        </a>
                                    </td>
                                </tr>
                            <?php elseif ($report_type == 'visitors_daily'): ?>
                                <tr>
                                    <td><?php echo formatDate($row['visit_date']); ?></td>
                                    <td><?php echo $row['total_visitors']; ?></td>
                                    <td><?php echo $row['still_inside']; ?></td>
                                    <td><?php echo round($row['avg_duration_minutes'], 0); ?> minutes</td>
                                </tr>
                            <?php elseif ($report_type == 'visitors_weekly'): ?>
                                <tr>
                                    <td>Week <?php echo $row['week']; ?></td>
                                    <td><?php echo formatDate($row['week_start']); ?></td>
                                    <td><?php echo formatDate($row['week_end']); ?></td>
                                    <td><?php echo $row['total_visitors']; ?></td>
                                    <td><?php echo $row['still_inside']; ?></td>
                                </tr>
                            <?php elseif ($report_type == 'popular_books'): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars($row['author']); ?></td>
                                    <td><span class="badge badge-info"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                    <td><?php echo $row['times_issued']; ?></td>
                                    <td><?php echo $row['unique_members']; ?></td>
                                </tr>
                            <?php elseif ($report_type == 'member_activity'): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo formatDate($row['membership_date']); ?></td>
                                    <td><?php echo $row['total_books_issued']; ?></td>
                                    <td><?php echo $row['currently_holding']; ?></td>
                                    <td><?php echo $row['total_fines_paid'] > 0 ? '$' . number_format($row['total_fines_paid'], 2) : '-'; ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
