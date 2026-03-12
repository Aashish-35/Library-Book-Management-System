<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$results = null;

if (!empty($search)) {
    $search_term = "%$search%";
    $query = "
        SELECT b.*, c.category_name, p.publisher_name
        FROM book b
        LEFT JOIN category c ON b.category_id = c.category_id
        LEFT JOIN publisher p ON b.publisher_id = p.publisher_id
        WHERE b.title LIKE ? OR b.isbn LIKE ? OR b.edition LIKE ?
        ORDER BY b.book_id DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $search_term, $search_term, $search_term);
    $stmt->execute();
    $results = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-10 offset-md-1">
            <div class="card">
                <div class="card-header">
                    <h4>Search Books</h4>
                </div>
                <div class="card-body">
                    <form method="GET" class="mb-4">
                        <div class="input-group input-group-lg">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by title, ISBN, or edition..."
                                   value="<?= htmlspecialchars($search) ?>" required>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>

                    <?php if ($results && $results->num_rows > 0): ?>
                        <h5>Found <?= $results->num_rows ?> result(s)</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>ISBN</th>
                                        <th>Category</th>
                                        <th>Publisher</th>
                                        <th>Copies</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($book = $results->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($book['title']) ?></td>
                                        <td><?= htmlspecialchars($book['isbn']) ?></td>
                                        <td><?= htmlspecialchars($book['category_name']) ?></td>
                                        <td><?= htmlspecialchars($book['publisher_name']) ?></td>
                                        <td><?= $book['total_copies'] ?></td>
                                        <td>
                                            <a href="edit_book.php?id=<?= $book['book_id'] ?>" 
                                               class="btn btn-sm btn-warning">Edit</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (!empty($search)): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> No books found matching "<?= htmlspecialchars($search) ?>"
                        </div>
                    <?php endif; ?>

                    <a href="books.php" class="btn btn-secondary mt-3">
                        <i class="bi bi-arrow-left"></i> Back to Books
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>