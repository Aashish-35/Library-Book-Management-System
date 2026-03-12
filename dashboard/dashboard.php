<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$total_books = $conn->query("SELECT COUNT(*) as count FROM book")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM category")->fetch_assoc()['count'];
$total_publishers = $conn->query("SELECT COUNT(*) as count FROM publisher")->fetch_assoc()['count'];
$total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
$total_members = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];

$issued_books = $conn->query("SELECT COUNT(*) as count FROM issue WHERE return_date IS NULL")->fetch_assoc()['count'];
$returned_books = $conn->query("SELECT COUNT(*) as count FROM issue WHERE return_date IS NOT NULL")->fetch_assoc()['count'];
$overdue_books = $conn->query("SELECT COUNT(*) as count FROM issue WHERE return_date IS NULL AND CURDATE() > due_date")->fetch_assoc()['count'];

$total_fines = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM fine")->fetch_assoc()['total'];
$unpaid_fines = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM fine WHERE is_paid = 0")->fetch_assoc()['total'];
$paid_fines = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM fine WHERE is_paid = 1")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto main-content">
            <div class="dashboard-header">
                <h1 class="h2">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </h1>
                <small>Welcome back, <?= htmlspecialchars($_SESSION["username"]) ?>! 👋</small>
            </div>

            <h5 class="section-header">📚 Library Overview</h5>
            <div class="row g-3 g-md-4 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card text-white bg-primary stat-card">
                        <div class="card-body">
                            <i class="bi bi-book-fill"></i>
                            <h3><?= $total_books ?></h3>
                            <p class="mb-0">Total Books</p>
                            <a href="../books/books.php" class="btn btn-sm btn-light">View All</a>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-white bg-success stat-card">
                        <div class="card-body">
                            <i class="bi bi-people-fill"></i>
                            <h3><?= $total_members ?></h3>
                            <p class="mb-0">Members</p>
                            <a href="../members/members.php" class="btn btn-sm btn-light">View All</a>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-white bg-warning stat-card">
                        <div class="card-body">
                            <i class="bi bi-tags-fill"></i>
                            <h3><?= $total_categories ?></h3>
                            <p class="mb-0">Categories</p>
                            <a href="../categories/categories.php" class="btn btn-sm btn-light">View All</a>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-white bg-info stat-card">
                        <div class="card-body">
                            <i class="bi bi-building"></i>
                            <h3><?= $total_publishers ?></h3>
                            <p class="mb-0">Publishers</p>
                            <a href="../publishers/publishers.php" class="btn btn-sm btn-light">View All</a>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="section-header">📖 Book Issues Status</h5>
            <div class="row g-3 g-md-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card issue-card border-primary">
                        <div class="card-body">
                            <i class="bi bi-journal-check text-primary"></i>
                            <h3 class="text-primary"><?= $issued_books ?></h3>
                            <p class="mb-0">Currently Issued</p>
                            <a href="../issues/issues.php" class="btn btn-sm btn-primary">View Details</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card issue-card border-success">
                        <div class="card-body">
                            <i class="bi bi-arrow-return-left text-success"></i>
                            <h3 class="text-success"><?= $returned_books ?></h3>
                            <p class="mb-0">Total Returned</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card issue-card border-danger">
                        <div class="card-body">
                            <i class="bi bi-exclamation-triangle text-danger"></i>
                            <h3 class="text-danger"><?= $overdue_books ?></h3>
                            <p class="mb-0">Overdue Books</p>
                            <?php if ($overdue_books > 0): ?>
                                <span class="badge bg-danger">Action Required!</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="section-header">💰 Fine Collection Status</h5>
            <div class="row g-3 g-md-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card text-white bg-secondary fine-card">
                        <div class="card-body">
                            <i class="bi bi-cash-stack"></i>
                            <h3>$<?= number_format($total_fines, 2) ?></h3>
                            <p class="mb-0">Total Fines</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card text-white bg-danger fine-card">
                        <div class="card-body">
                            <i class="bi bi-exclamation-circle"></i>
                            <h3>$<?= number_format($unpaid_fines, 2) ?></h3>
                            <p class="mb-0">Unpaid Fines</p>
                            <a href="../fines/fines.php" class="btn btn-sm btn-light">Collect Now</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card text-white bg-success fine-card">
                        <div class="card-body">
                            <i class="bi bi-check-circle"></i>
                            <h3>$<?= number_format($paid_fines, 2) ?></h3>
                            <p class="mb-0">Collected Fines</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card footer-stats mt-4 mb-4">
                <div class="card-body text-center py-3">
                    <p class="mb-0 text-muted">
                        <i class="bi bi-info-circle me-2"></i> 
                        <strong>Library Management System</strong>
                        <span class="d-none d-md-inline">
                            | Total Books: <strong><?= $total_books ?></strong> 
                            | Active Members: <strong><?= $total_members ?></strong> 
                            | Books Issued: <strong><?= $issued_books ?></strong> 
                            | Pending Fines: <strong>$<?= number_format($unpaid_fines, 2) ?></strong>
                        </span>
                    </p>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
setTimeout(function() {
    location.reload();
}, 300000);

<?php if ($overdue_books > 0): ?>
console.warn('⚠️ Alert: <?= $overdue_books ?> overdue books require attention!');
<?php endif; ?>
</script>
</body>
</html>