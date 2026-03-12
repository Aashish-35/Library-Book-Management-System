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
    header("Location: publishers.php");
    exit();
}

$publisher_id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM publisher WHERE publisher_id = ?");
$stmt->bind_param("i", $publisher_id);
$stmt->execute();
$publisher = $stmt->get_result()->fetch_assoc();

if (!$publisher) {
    header("Location: publishers.php");
    exit();
}

$books_count = $conn->prepare("SELECT COUNT(*) as count FROM book WHERE publisher_id = ?");
$books_count->bind_param("i", $publisher_id);
$books_count->execute();
$total_books = $books_count->get_result()->fetch_assoc()['count'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $publisher_name = trim($_POST["publisher_name"]);
    $phone = trim($_POST["phone"]);

    if (empty($publisher_name)) {
        $error = "Publisher name is required.";
    } else {
        $stmt = $conn->prepare("UPDATE publisher SET publisher_name=?, phone=? WHERE publisher_id=?");
        $stmt->bind_param("ssi", $publisher_name, $phone, $publisher_id);
        
        if ($stmt->execute()) {
            $success = "Publisher updated successfully!";
            $stmt = $conn->prepare("SELECT * FROM publisher WHERE publisher_id = ?");
            $stmt->bind_param("i", $publisher_id);
            $stmt->execute();
            $publisher = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Failed to update publisher.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Publisher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="publishers.php">Publishers</a></li>
            <li class="breadcrumb-item active">Edit Publisher</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-6 offset-md-3">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0"><i class="bi bi-building"></i> Edit Publisher</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info">
                        <strong><i class="bi bi-info-circle"></i> Publisher Info:</strong><br>
                        Publisher ID: <strong>#<?= $publisher['publisher_id'] ?></strong><br>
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
                            <label class="form-label fw-bold">Publisher Name *</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" 
                                       name="publisher_name" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($publisher['publisher_name']) ?>"
                                       placeholder="Enter publisher name"
                                       required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Phone Number</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" 
                                       name="phone" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($publisher['phone']) ?>"
                                       placeholder="Enter phone number">
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <button type="submit" class="btn btn-warning btn-lg text-dark">
                                <i class="bi bi-save"></i> Update Publisher
                            </button>
                            <a href="publishers.php" class="btn btn-secondary btn-lg">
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