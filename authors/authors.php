<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$query = "
    SELECT a.*, b.title as book_title, b.isbn
    FROM authors a
    LEFT JOIN book b ON a.book_id = b.book_id
    ORDER BY a.author_name
";
$authors = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authors - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3 border-bottom d-flex justify-content-between">
                <h1 class="h2">Authors Management</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAuthorModal">
                    <i class="bi bi-plus-circle"></i> Add Author
                </button>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> Author added successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> Author updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> Author deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Author Name</th>
                                    <th>Book Title</th>
                                    <th>ISBN</th>
                                    <th>Specific Title</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($author = $authors->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $author['author_id'] ?></td>
                                    <td><strong><?= htmlspecialchars($author['author_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($author['book_title']) ?></td>
                                    <td><code><?= htmlspecialchars($author['isbn']) ?></code></td>
                                    <td>
                                        <?php if (!empty($author['title'])): ?>
                                            <?= htmlspecialchars($author['title']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="edit_author.php?id=<?= $author['author_id'] ?>" 
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="delete_author.php?id=<?= $author['author_id'] ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this author?')"
                                               title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="addAuthorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Author</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="add_author.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Author Name *</label>
                        <input type="text" name="author_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Book *</label>
                        <select name="book_id" class="form-select" required>
                            <option value="">Select Book</option>
                            <?php
                            $books = $conn->query("SELECT book_id, title FROM book ORDER BY title");
                            while($book = $books->fetch_assoc()):
                            ?>
                                <option value="<?= $book['book_id'] ?>">
                                    <?= htmlspecialchars($book['title']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Book Title (Optional)</label>
                        <input type="text" name="title" class="form-control" 
                               placeholder="Specific work/title by this author">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Author</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>