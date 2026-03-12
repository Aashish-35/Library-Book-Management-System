<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = "";
$params = [];
$types = "";

if (!empty($search)) {
    $search_term = "%$search%";
    $where_clause = "WHERE b.title LIKE ? OR b.isbn LIKE ? OR b.edition LIKE ? OR c.category_name LIKE ? OR p.publisher_name LIKE ?";
    $params = [$search_term, $search_term, $search_term, $search_term, $search_term];
    $types = "sssss";
}

$query = "
    SELECT b.*, c.category_name, p.publisher_name
    FROM book b
    LEFT JOIN category c ON b.category_id = c.category_id
    LEFT JOIN publisher p ON b.publisher_id = p.publisher_id
    $where_clause
    ORDER BY b.book_id DESC
";

if (!empty($search)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $books = $stmt->get_result();
} else {
    $books = $conn->query($query);
}

$total_results = $books->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
         <?php include("../includes/sidebar.php"); ?>
       
        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3 border-bottom d-flex justify-content-between align-items-center">
                <h1 class="h2">Books Management</h1>
                <a href="./add_books.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add New Book
                </a>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="books.php">
                        <div class="row g-2">
                            <div class="col-md-10">
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text" 
                                           name="search" 
                                           class="form-control" 
                                           placeholder="Search by title, ISBN, edition, category, or publisher..."
                                           value="<?= htmlspecialchars($search) ?>">
                                </div>
                            </div>
                            <div class="col-md-2 d-grid">
                                <?php if (!empty($search)): ?>
                                    <a href="books.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </a>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Search
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($search)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> 
                    Found <strong><?= $total_results ?></strong> result(s) for "<strong><?= htmlspecialchars($search) ?></strong>"
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> Book deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> Failed to delete book. It may be referenced by other records.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <?php if ($total_results > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>ISBN</th>
                                        <th>Edition</th>
                                        <th>Year</th>
                                        <th>Category</th>
                                        <th>Publisher</th>
                                        <th>Copies</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($book = $books->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $book['book_id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($book['title']) ?></strong>
                                        </td>
                                        <td>
                                            <code><?= htmlspecialchars($book['isbn']) ?></code>
                                        </td>
                                        <td><?= htmlspecialchars($book['edition']) ?></td>
                                        <td><?= $book['publication_year'] ?></td>
                                        <td>
                                            <?php if ($book['category_name']): ?>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($book['category_name']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($book['publisher_name']): ?>
                                                <?= htmlspecialchars($book['publisher_name']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?= $book['total_copies'] ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="edit_book.php?id=<?= $book['book_id'] ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="delete_book.php?id=<?= $book['book_id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this book?\n\nTitle: <?= htmlspecialchars($book['title']) ?>\nISBN: <?= htmlspecialchars($book['isbn']) ?>')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                            <h5 class="mt-3 text-muted">
                                <?php if (!empty($search)): ?>
                                    No books found matching your search
                                <?php else: ?>
                                    No books available
                                <?php endif; ?>
                            </h5>
                            <?php if (!empty($search)): ?>
                                <p class="text-muted">Try adjusting your search terms</p>
                                <a href="books.php" class="btn btn-secondary mt-2">
                                    <i class="bi bi-arrow-left"></i> View All Books
                                </a>
                            <?php else: ?>
                                <a href="./add_books.php" class="btn btn-primary mt-2">
                                    <i class="bi bi-plus-circle"></i> Add Your First Book
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($total_results > 0): ?>
                <div class="mt-3 text-muted text-center">
                    <small>
                        <i class="bi bi-info-circle"></i> 
                        Showing <?= $total_results ?> book(s)
                        <?php if (!empty($search)): ?>
                            matching your search criteria
                        <?php endif; ?>
                    </small>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

function confirmDelete(bookTitle, bookIsbn) {
    return confirm('Are you sure you want to delete this book?\n\nTitle: ' + bookTitle + '\nISBN: ' + bookIsbn);
}
</script>

</body>
</html>