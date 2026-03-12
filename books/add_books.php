<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

$categories = $conn->query("SELECT * FROM category ORDER BY category_name");
$publishers = $conn->query("SELECT * FROM publisher ORDER BY publisher_name");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST["title"]);
    $isbn = trim($_POST["isbn"]);
    $edition = trim($_POST["edition"]);
    $publication_year = trim($_POST["publication_year"]);
    $total_copies = trim($_POST["total_copies"]);
    $category_id = $_POST["category_id"];
    $publisher_id = $_POST["publisher_id"];

    if (empty($title) || empty($isbn)) {
        $error = "Title and ISBN are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO book (title, isbn, edition, publication_year, total_copies, category_id, publisher_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiiii", $title, $isbn, $edition, $publication_year, $total_copies, $category_id, $publisher_id);
        
        if ($stmt->execute()) {
            $success = "Book added successfully!";
        } else {
            $error = "Failed to add book. ISBN might already exist.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Book</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header">
                    <h4>Add New Book</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <?= $success ?> 
                            <a href="books.php" class="fw-bold">View all books</a>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ISBN *</label>
                                <input type="text" name="isbn" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Edition</label>
                                <input type="text" name="edition" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Publication Year</label>
                                <input type="number" name="publication_year" class="form-control" min="1900" max="2100">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Total Copies</label>
                                <input type="number" name="total_copies" class="form-control" value="1" min="1">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php while($cat = $categories->fetch_assoc()): ?>
                                        <option value="<?= $cat['category_id'] ?>">
                                            <?= htmlspecialchars($cat['category_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Publisher</label>
                                <select name="publisher_id" class="form-select">
                                    <option value="">Select Publisher</option>
                                    <?php while($pub = $publishers->fetch_assoc()): ?>
                                        <option value="<?= $pub['publisher_id'] ?>">
                                            <?= htmlspecialchars($pub['publisher_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Add Book</button>
                            <a href="books.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>