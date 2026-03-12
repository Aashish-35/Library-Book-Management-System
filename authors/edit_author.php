<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

if (!isset($_GET['id'])) {
    header("Location: authors.php");
    exit();
}

$author_id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT a.*, b.title as book_title, b.isbn
    FROM authors a
    JOIN book b ON a.book_id = b.book_id
    WHERE a.author_id = ?
");
$stmt->bind_param("i", $author_id);
$stmt->execute();
$author = $stmt->get_result()->fetch_assoc();

if (!$author) {
    header("Location: authors.php");
    exit();
}

$books = $conn->query("SELECT book_id, title, isbn FROM book ORDER BY title");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $author_name = trim($_POST["author_name"]);
    $book_id = $_POST["book_id"];
    $title = trim($_POST["title"]);

    if (empty($author_name) || empty($book_id)) {
        $error = "Author name and book are required.";
    } else {
        $stmt = $conn->prepare("UPDATE authors SET author_name=?, book_id=?, title=? WHERE author_id=?");
        $stmt->bind_param("sisi", $author_name, $book_id, $title, $author_id);
        
        if ($stmt->execute()) {
            $success = "Author updated successfully!";
            $stmt = $conn->prepare("
                SELECT a.*, b.title as book_title, b.isbn
                FROM authors a
                JOIN book b ON a.book_id = b.book_id
                WHERE a.author_id = ?
            ");
            $stmt->bind_param("i", $author_id);
            $stmt->execute();
            $author = $stmt->get_result()->fetch_assoc();
            
            $books = $conn->query("SELECT book_id, title, isbn FROM book ORDER BY title");
        } else {
            $error = "Failed to update author.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Author</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .info-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <nav aria-label="breadcrumb" class="pt-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="authors.php">Authors</a></li>
                    <li class="breadcrumb-item active">Edit Author</li>
                </ol>
            </nav>

            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <div class="card shadow">
                        <div class="card-header bg-info text-white">
                            <h4 class="mb-0"><i class="bi bi-person-badge"></i> Edit Author</h4>
                        </div>
                        <div class="card-body p-4">
                            <div class="info-box">
                                <h5 class="mb-3"><i class="bi bi-info-circle"></i> Current Author Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>Author ID:</strong> #<?= $author['author_id'] ?></p>
                                        <p class="mb-2"><strong>Name:</strong> <?= htmlspecialchars($author['author_name']) ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>Current Book:</strong> <?= htmlspecialchars($author['book_title']) ?></p>
                                        <p class="mb-2"><strong>ISBN:</strong> <?= htmlspecialchars($author['isbn']) ?></p>
                                    </div>
                                </div>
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

                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-person"></i> Author Name *
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text"><i class="bi bi-pen"></i></span>
                                        <input type="text" 
                                               name="author_name" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($author['author_name']) ?>"
                                               placeholder="Enter author's full name"
                                               required
                                               maxlength="200">
                                    </div>
                                    <small class="text-muted">Full name of the author (e.g., J.K. Rowling, Stephen King)</small>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-book"></i> Associated Book *
                                    </label>
                                    <select name="book_id" class="form-select form-select-lg" required id="bookSelect">
                                        <option value="">-- Select Book --</option>
                                        <?php while($book = $books->fetch_assoc()): ?>
                                            <option value="<?= $book['book_id'] ?>" 
                                                    <?= $book['book_id'] == $author['book_id'] ? 'selected' : '' ?>
                                                    data-isbn="<?= htmlspecialchars($book['isbn']) ?>">
                                                <?= htmlspecialchars($book['title']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <small class="text-muted" id="selectedBookInfo">
                                        <?php if ($author['isbn']): ?>
                                            ISBN: <?= htmlspecialchars($author['isbn']) ?>
                                        <?php endif; ?>
                                    </small>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-journal-text"></i> Specific Title (Optional)
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text"><i class="bi bi-bookmark"></i></span>
                                        <input type="text" 
                                               name="title" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($author['title']) ?>"
                                               placeholder="Specific work/contribution by this author"
                                               maxlength="255">
                                    </div>
                                    <small class="text-muted">
                                        Optional: Specify a particular work or contribution (e.g., "Author", "Co-Author", "Editor")
                                    </small>
                                </div>

                                <div class="alert alert-info">
                                    <i class="bi bi-lightbulb"></i> <strong>Tips:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Use full legal name when possible</li>
                                        <li>For pen names, you can add both (e.g., "Mark Twain (Samuel Clemens)")</li>
                                        <li>The specific title field can indicate role: Author, Co-Author, Editor, Translator</li>
                                        <li>One author entry represents one author's work on one book</li>
                                    </ul>
                                </div>

                                <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                                    <div>
                                        <button type="submit" class="btn btn-info btn-lg text-white">
                                            <i class="bi bi-save"></i> Update Author
                                        </button>
                                        <button type="reset" class="btn btn-secondary btn-lg">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                                        </button>
                                    </div>
                                    <div>
                                        <a href="authors.php" class="btn btn-outline-secondary btn-lg">
                                            <i class="bi bi-arrow-left"></i> Back to Authors
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Related Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Author ID:</strong> #<?= $author['author_id'] ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Current Book:</strong> <?= htmlspecialchars($author['book_title']) ?></p>
                                    <p><strong>Book ISBN:</strong> <?= htmlspecialchars($author['isbn']) ?></p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="../books/edit_book.php?id=<?= $author['book_id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-book"></i> View/Edit Book
                                </a>
                                <a href="authors.php" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-list"></i> View All Authors
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('bookSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const isbn = selectedOption.getAttribute('data-isbn');
    const infoElement = document.getElementById('selectedBookInfo');
    
    if (isbn) {
        infoElement.textContent = 'ISBN: ' + isbn;
        infoElement.style.display = 'block';
    } else {
        infoElement.textContent = '';
        infoElement.style.display = 'none';
    }
});

document.querySelector('form').addEventListener('submit', function(e) {
    const authorName = document.querySelector('input[name="author_name"]').value.trim();
    const bookId = document.querySelector('select[name="book_id"]').value;
    
    if (!authorName) {
        e.preventDefault();
        alert('Author name is required!');
        return false;
    }
    
    if (!bookId) {
        e.preventDefault();
        alert('Please select a book!');
        return false;
    }
    
    if (!confirm('Are you sure you want to update this author information?')) {
        e.preventDefault();
        return false;
    }
});

document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
    if (!confirm('Are you sure you want to reset all changes?')) {
        e.preventDefault();
    }
});

const authorNameInput = document.querySelector('input[name="author_name"]');
if (authorNameInput) {
    authorNameInput.addEventListener('input', function() {
        const remaining = 200 - this.value.length;
        const parent = this.closest('.mb-4');
        let counter = parent.querySelector('.char-counter');
        
        if (!counter) {
            counter = document.createElement('small');
            counter.className = 'char-counter text-muted d-block mt-1';
            parent.appendChild(counter);
        }
        
        counter.textContent = `${remaining} characters remaining`;
        
        if (remaining < 20) {
            counter.classList.remove('text-muted');
            counter.classList.add('text-warning');
        } else {
            counter.classList.remove('text-warning');
            counter.classList.add('text-muted');
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(successAlert);
            bsAlert.close();
        }, 5000);
    }
});
</script>
</body>
</html>