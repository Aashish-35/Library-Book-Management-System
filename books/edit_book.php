<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";
$book = null;

if (!isset($_GET['id'])) {
    header("Location: books.php");
    exit();
}

$book_id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM book WHERE book_id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: books.php");
    exit();
}

$book = $result->fetch_assoc();

$categories = $conn->query("SELECT * FROM category ORDER BY category_name");
$publishers = $conn->query("SELECT * FROM publisher ORDER BY publisher_name");

$authors_query = $conn->prepare("SELECT * FROM authors WHERE book_id = ?");
$authors_query->bind_param("i", $book_id);
$authors_query->execute();
$book_authors = $authors_query->get_result();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST["title"]);
    $isbn = trim($_POST["isbn"]);
    $edition = trim($_POST["edition"]);
    $publication_year = trim($_POST["publication_year"]) ?: null;
    $total_copies = trim($_POST["total_copies"]);
    $category_id = $_POST["category_id"] ?: null;
    $publisher_id = $_POST["publisher_id"] ?: null;

    if (empty($title) || empty($isbn)) {
        $error = "Title and ISBN are required.";
    } elseif (!is_numeric($total_copies) || $total_copies < 0) {
        $error = "Total copies must be a valid number.";
    } else {
        $stmt = $conn->prepare("UPDATE book SET title=?, isbn=?, edition=?, publication_year=?, total_copies=?, category_id=?, publisher_id=? WHERE book_id=?");
        $stmt->bind_param("sssiiiii", $title, $isbn, $edition, $publication_year, $total_copies, $category_id, $publisher_id, $book_id);
        
        if ($stmt->execute()) {
            $success = "Book updated successfully!";
            $stmt = $conn->prepare("SELECT * FROM book WHERE book_id = ?");
            $stmt->bind_param("i", $book_id);
            $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();
            
            $categories = $conn->query("SELECT * FROM category ORDER BY category_name");
            $publishers = $conn->query("SELECT * FROM publisher ORDER BY publisher_name");
        } else {
            if ($conn->errno == 1062) {
                $error = "ISBN already exists. Please use a different ISBN.";
            } else {
                $error = "Failed to update book. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book - <?= htmlspecialchars($book['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .required-field::after {
            content: " *";
            color: red;
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <div class="row">
        <div class="col-md-10 offset-md-1">
            
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="books.php">Books</a></li>
                    <li class="breadcrumb-item active">Edit Book</li>
                </ol>
            </nav>

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil-square"></i> Edit Book
                    </h4>
                </div>
                <div class="card-body p-4">

                    <div class="info-box">
                        <strong><i class="bi bi-info-circle"></i> Current Book Information</strong><br>
                        <small class="text-muted">
                            Book ID: <strong>#<?= $book['book_id'] ?></strong> |
                            <?php if (isset($book['created_at'])): ?>
                                Created: <?= date('M d, Y', strtotime($book['created_at'])) ?>
                            <?php else: ?>
                                Created: N/A
                            <?php endif; ?>
                        </small>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <strong>Error!</strong> <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bi bi-check-circle"></i> <strong>Success!</strong> <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="editBookForm">
                        
                        <div class="mb-4">
                            <label class="form-label required-field fw-bold">Book Title</label>
                            <input type="text" 
                                   name="title" 
                                   class="form-control form-control-lg" 
                                   value="<?= htmlspecialchars($book['title']) ?>" 
                                   placeholder="Enter book title"
                                   required
                                   maxlength="255">
                            <small class="text-muted">Maximum 255 characters</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label required-field fw-bold">ISBN</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-upc"></i></span>
                                    <input type="text" 
                                           name="isbn" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($book['isbn']) ?>" 
                                           placeholder="978-0-123456-78-9"
                                           required
                                           maxlength="20">
                                </div>
                                <small class="text-muted">International Standard Book Number</small>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Edition</label>
                                <input type="text" 
                                       name="edition" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($book['edition']) ?>"
                                       placeholder="e.g., 1st, 2nd, Special"
                                       maxlength="50">
                                <small class="text-muted">Optional field</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Publication Year</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                    <input type="number" 
                                           name="publication_year" 
                                           class="form-control" 
                                           value="<?= $book['publication_year'] ?>" 
                                           min="1000" 
                                           max="<?= date('Y') + 1 ?>"
                                           placeholder="<?= date('Y') ?>">
                                </div>
                                <small class="text-muted">Year between 1000 and <?= date('Y') + 1 ?></small>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label required-field fw-bold">Total Copies</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-stack"></i></span>
                                    <input type="number" 
                                           name="total_copies" 
                                           class="form-control" 
                                           value="<?= $book['total_copies'] ?>" 
                                           min="0" 
                                           max="10000"
                                           required>
                                </div>
                                <small class="text-muted">Number of copies available</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Category</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-tags"></i></span>
                                    <select name="category_id" class="form-select">
                                        <option value="">-- Select Category --</option>
                                        <?php while($cat = $categories->fetch_assoc()): ?>
                                            <option value="<?= $cat['category_id'] ?>" 
                                                    <?= $cat['category_id'] == $book['category_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat['category_name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <small class="text-muted">
                                    <a href="../categories/categories.php" target="_blank">Manage categories</a>
                                </small>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Publisher</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <select name="publisher_id" class="form-select">
                                        <option value="">-- Select Publisher --</option>
                                        <?php while($pub = $publishers->fetch_assoc()): ?>
                                            <option value="<?= $pub['publisher_id'] ?>" 
                                                    <?= $pub['publisher_id'] == $book['publisher_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($pub['publisher_name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <small class="text-muted">
                                    <a href="../publishers/publishers.php" target="_blank">Manage publishers</a>
                                </small>
                            </div>
                        </div>

                        <?php if ($book_authors->num_rows > 0): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-person"></i> Associated Authors
                            </label>
                            <div class="list-group">
                                <?php while($author = $book_authors->fetch_assoc()): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= htmlspecialchars($author['author_name']) ?></strong>
                                        <?php if (!empty($author['title'])): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($author['title']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">Author #<?= $author['author_id'] ?></span>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <small class="text-muted mt-2 d-block">
                                <a href="../authors/authors.php" target="_blank">Manage authors</a>
                            </small>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <div>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> Update Book
                                </button>
                                <button type="reset" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </button>
                            </div>
                            <div>
                                <a href="books.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="bi bi-arrow-left"></i> Back to Books
                                </a>
                                <a href="delete_book.php?id=<?= $book_id ?>" 
                                   class="btn btn-danger btn-lg"
                                   onclick="return confirm('Are you sure you want to delete this book?\n\nTitle: <?= htmlspecialchars($book['title']) ?>\nISBN: <?= htmlspecialchars($book['isbn']) ?>\n\nThis action cannot be undone!')">
                                    <i class="bi bi-trash"></i> Delete Book
                                </a>
                            </div>
                        </div>

                    </form>

                </div>
            </div>

            <div class="card mt-3 shadow-sm">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Book Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Book ID:</strong><br>
                            <span class="text-muted">#<?= $book['book_id'] ?></span>
                        </div>
                        <div class="col-md-4">
                            <strong>Date Added:</strong><br>
                            <?php if (isset($book['created_at'])): ?>
                                <?= date('M d, Y', strtotime($book['created_at'])) ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Last Modified:</strong><br>
                            <?php if (isset($book['created_at'])): ?>
                                <?= date('M d, Y', strtotime($book['created_at'])) ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById('editBookForm').addEventListener('submit', function(e) {
    const title = document.querySelector('input[name="title"]').value.trim();
    const isbn = document.querySelector('input[name="isbn"]').value.trim();
    const copies = document.querySelector('input[name="total_copies"]').value;

    if (!title || !isbn) {
        e.preventDefault();
        alert('Title and ISBN are required fields!');
        return false;
    }

    if (copies < 0) {
        e.preventDefault();
        alert('Total copies cannot be negative!');
        return false;
    }

    if (!confirm('Are you sure you want to update this book?')) {
        e.preventDefault();
        return false;
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(successAlert);
            bsAlert.close();
        }, 5000);
    }
});

document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
    if (!confirm('Are you sure you want to reset all changes?')) {
        e.preventDefault();
    }
});

const titleInput = document.querySelector('input[name="title"]');
if (titleInput) {
    titleInput.addEventListener('input', function() {
        const remaining = 255 - this.value.length;
        const small = this.nextElementSibling;
        if (small) {
            small.textContent = `${remaining} characters remaining`;
            if (remaining < 50) {
                small.classList.add('text-warning');
            } else {
                small.classList.remove('text-warning');
            }
        }
    });
}
</script>

</body>
</html>