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
                // Add new book
                $title = sanitize_input($_POST['title']);
                $author = sanitize_input($_POST['author']);
                $category = sanitize_input($_POST['category']);
                $isbn = sanitize_input($_POST['isbn']);
                $quantity = intval($_POST['quantity']);
                
                if (empty($title) || empty($author) || empty($category) || empty($isbn) || $quantity <= 0) {
                    $error = "Please fill in all required fields with valid values.";
                } else {
                    // Check if ISBN already exists
                    $stmt = $db->prepare("SELECT id FROM books WHERE isbn = ?");
                    $stmt->bind_param("s", $isbn);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $error = "A book with this ISBN already exists.";
                    } else {
                        // Insert new book
                        $stmt = $db->prepare("INSERT INTO books (title, author, category, isbn, quantity, available_copies) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssii", $title, $author, $category, $isbn, $quantity, $quantity);
                        
                        if ($stmt->execute()) {
                            $message = "Book added successfully!";
                        } else {
                            $error = "Error adding book: " . $db->getError();
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'edit') {
                // Edit existing book
                $book_id = intval($_POST['book_id']);
                $title = sanitize_input($_POST['title']);
                $author = sanitize_input($_POST['author']);
                $category = sanitize_input($_POST['category']);
                $isbn = sanitize_input($_POST['isbn']);
                $quantity = intval($_POST['quantity']);
                
                if (empty($title) || empty($author) || empty($category) || empty($isbn) || $quantity <= 0) {
                    $error = "Please fill in all required fields with valid values.";
                } else {
                    // Get current book details to calculate available copies
                    $stmt = $db->prepare("SELECT quantity, available_copies FROM books WHERE id = ?");
                    $stmt->bind_param("i", $book_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $current_book = $result->fetch_assoc();
                        $issued_copies = $current_book['quantity'] - $current_book['available_copies'];
                        
                        if ($quantity < $issued_copies) {
                            $error = "Cannot reduce quantity below the number of issued books (" . $issued_copies . ").";
                        } else {
                            $new_available = $quantity - $issued_copies;
                            
                            // Update book
                            $stmt = $db->prepare("UPDATE books SET title = ?, author = ?, category = ?, isbn = ?, quantity = ?, available_copies = ? WHERE id = ?");
                            $stmt->bind_param("ssssiii", $title, $author, $category, $isbn, $quantity, $new_available, $book_id);
                            
                            if ($stmt->execute()) {
                                $message = "Book updated successfully!";
                            } else {
                                $error = "Error updating book: " . $db->getError();
                            }
                        }
                    }
                    $stmt->close();
                }
                
            } elseif ($_POST['action'] == 'delete') {
                // Delete book
                $book_id = intval($_POST['book_id']);
                
                // Check if book is issued
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM issued_books WHERE book_id = ? AND status = 'issued'");
                $stmt->bind_param("i", $book_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                
                if ($row['count'] > 0) {
                    $error = "Cannot delete book. It is currently issued to members.";
                } else {
                    // Delete book
                    $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
                    $stmt->bind_param("i", $book_id);
                    
                    if ($stmt->execute()) {
                        $message = "Book deleted successfully!";
                    } else {
                        $error = "Error deleting book: " . $db->getError();
                    }
                }
                $stmt->close();
            }
        }
    }
}

// Get search term and filter
$search = sanitize_input($_GET['search'] ?? '');
$category_filter = sanitize_input($_GET['category'] ?? '');
$availability_filter = sanitize_input($_GET['availability'] ?? '');

// Build query
$query = "SELECT * FROM books WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($category_filter)) {
    $query .= " AND category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

if (!empty($availability_filter)) {
    if ($availability_filter == 'available') {
        $query .= " AND available_copies > 0";
    } elseif ($availability_filter == 'unavailable') {
        $query .= " AND available_copies = 0";
    }
}

$query .= " ORDER BY title ASC";

// Execute query
$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$books = [];
while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}
$stmt->close();

// Get categories for filter
$stmt = $db->prepare("SELECT DISTINCT category FROM books ORDER BY category ASC");
$stmt->execute();
$result = $stmt->get_result();
$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row['category'];
}
$stmt->close();

// Get book for editing (if requested)
$edit_book = null;
if (isset($_GET['edit_id'])) {
    $book_id = intval($_GET['edit_id']);
    $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_book = $result->fetch_assoc();
    }
    $stmt->close();
}
?>

<!-- Books Management Content -->
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Books Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
            <i class="bi bi-plus-circle"></i> Add New Book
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
    
    <!-- Search and Filter -->
    <div class="table-container mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by title, author, or ISBN..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>" 
                                <?php echo $category_filter == $category ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="availability">
                    <option value="">All Books</option>
                    <option value="available" <?php echo $availability_filter == 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="unavailable" <?php echo $availability_filter == 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
    </div>
    
    <!-- Books Table -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover" id="booksTable">
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Quantity</th>
                        <th>Available</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">No books found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($book['category']); ?></span></td>
                                <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                <td><?php echo $book['quantity']; ?></td>
                                <td>
                                    <?php if ($book['available_copies'] > 0): ?>
                                        <span class="badge badge-success"><?php echo $book['available_copies']; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editBook(<?php echo $book['id']; ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteBook(<?php echo $book['id']; ?>)">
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

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Book</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <input type="text" class="form-control" id="category" name="category" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="isbn" class="form-label">ISBN *</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="quantity" class="form-label">Quantity *</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Book Modal -->
<div class="modal fade" id="editBookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Book</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editBookForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="book_id" id="edit_book_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="edit_title" name="title" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="edit_author" name="author" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_category" class="form-label">Category *</label>
                            <input type="text" class="form-control" id="edit_category" name="category" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_isbn" class="form-label">ISBN *</label>
                            <input type="text" class="form-control" id="edit_isbn" name="isbn" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_quantity" class="form-label">Quantity *</label>
                            <input type="number" class="form-control" id="edit_quantity" name="quantity" min="1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Book</button>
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
                <p>Are you sure you want to delete this book? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="book_id" id="delete_book_id">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function editBook(bookId) {
    // Load book data via AJAX or use data from server
    fetch('books.php?edit_id=' + bookId)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_book_id').value = data.id;
            document.getElementById('edit_title').value = data.title;
            document.getElementById('edit_author').value = data.author;
            document.getElementById('edit_category').value = data.category;
            document.getElementById('edit_isbn').value = data.isbn;
            document.getElementById('edit_quantity').value = data.quantity;
            
            new bootstrap.Modal(document.getElementById('editBookModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function deleteBook(bookId) {
    document.getElementById('delete_book_id').value = bookId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

<?php if ($edit_book): ?>
// Auto-open edit modal if edit_id is in URL
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('edit_book_id').value = <?php echo $edit_book['id']; ?>;
    document.getElementById('edit_title').value = '<?php echo addslashes($edit_book['title']); ?>';
    document.getElementById('edit_author').value = '<?php echo addslashes($edit_book['author']); ?>';
    document.getElementById('edit_category').value = '<?php echo addslashes($edit_book['category']); ?>';
    document.getElementById('edit_isbn').value = '<?php echo $edit_book['isbn']; ?>';
    document.getElementById('edit_quantity').value = <?php echo $edit_book['quantity']; ?>;
    
    new bootstrap.Modal(document.getElementById('editBookModal')).show();
});
<?php endif; ?>
</script>

<?php 
// Handle AJAX request for edit book data
if (isset($_GET['edit_id']) && !empty($_GET['edit_id'])) {
    header('Content-Type: application/json');
    echo json_encode($edit_book);
    exit();
}
?>

<?php require_once '../includes/footer.php'; ?>
