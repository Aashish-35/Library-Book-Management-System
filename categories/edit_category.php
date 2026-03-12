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
    header("Location: categories.php");
    exit();
}

$category_id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM category WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$category = $stmt->get_result()->fetch_assoc();

if (!$category) {
    header("Location: categories.php");
    exit();
}

$books_count = $conn->prepare("SELECT COUNT(*) as count FROM book WHERE category_id = ?");
$books_count->bind_param("i", $category_id);
$books_count->execute();
$total_books = $books_count->get_result()->fetch_assoc()['count'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_name = trim($_POST["category_name"]);

    if (empty($category_name)) {
        $error = "Category name is required.";
    } else {
        $stmt = $conn->prepare("UPDATE category SET category_name=? WHERE category_id=?");
        $stmt->bind_param("si", $category_name, $category_id);
        
        if ($stmt->execute()) {
            $success = "Category updated successfully!";
            $stmt = $conn->prepare("SELECT * FROM category WHERE category_id = ?");
            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $category = $stmt->get_result()->fetch_assoc();
        } else {
            if ($conn->errno == 1062) {
                $error = "Category name already exists.";
            } else {
                $error = "Failed to update category.";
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
    <title>Edit Category</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="categories.php">Categories</a></li>
            <li class="breadcrumb-item active">Edit Category</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-6 offset-md-3">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="bi bi-tags"></i> Edit Category</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info">
                        <strong><i class="bi bi-info-circle"></i> Category Info:</strong><br>
                        Category ID: <strong>#<?= $category['category_id'] ?></strong><br>
                        Total Books: <strong><?= $total_books ?></strong><br>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bi bi-check-circle"></i> <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Category Name *</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                <input type="text" 
                                       name="category_name" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($category['category_name']) ?>"
                                       placeholder="Enter category name"
                                       required>
                            </div>
                            <small class="text-muted">Category name must be unique</small>
                        </div>

                        <?php if ($total_books > 0): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> 
                            This category is currently used by <strong><?= $total_books ?></strong> book(s). 
                            Changing the name will update it for all associated books.
                        </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-save"></i> Update Category
                            </button>
                            <a href="categories.php" class="btn btn-secondary btn-lg">
                                <i class="bi bi-arrow-left"></i> Cancel
                            </a>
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