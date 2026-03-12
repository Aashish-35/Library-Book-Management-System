<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$stmt = $conn->prepare("SELECT * FROM members WHERE email = ? OR username = ?");
$stmt->bind_param("ss", $_SESSION["username"], $_SESSION["username"]);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    $error_message = "Your account is not linked to a library member. Please contact the administrator.";
    $member_id = null;
} else {
    $member_id = $member['member_id'];
    
    $stats_query = "
        SELECT
            COUNT(*) as total_borrowed,
            SUM(CASE WHEN return_date IS NULL THEN 1 ELSE 0 END) as currently_borrowed,
            SUM(CASE WHEN return_date IS NOT NULL THEN 1 ELSE 0 END) as returned_books,
            SUM(CASE WHEN return_date IS NULL AND CURDATE() > due_date THEN 1 ELSE 0 END) as overdue_books
        FROM issue
        WHERE member_id = ?
    ";
    $stmt = $conn->prepare($stats_query);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();

    $fines_query = "
        SELECT COALESCE(SUM(f.amount), 0) as total_fines,
               COALESCE(SUM(CASE WHEN f.is_paid = 0 THEN f.amount ELSE 0 END), 0) as pending_fines
        FROM issue i
        LEFT JOIN fine f ON i.issue_id = f.issue_id
        WHERE i.member_id = ?
    ";
    $stmt = $conn->prepare($fines_query);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $fines_data = $stmt->get_result()->fetch_assoc();

    $current_books = $conn->prepare("
        SELECT i.*, b.title, b.isbn, b.edition,
               DATEDIFF(CURDATE(), i.due_date) as days_overdue,
               COALESCE(f.amount, 0) as fine_amount
        FROM issue i
        JOIN book b ON i.book_id = b.book_id
        LEFT JOIN fine f ON i.issue_id = f.issue_id
        WHERE i.member_id = ? AND i.return_date IS NULL
        ORDER BY i.due_date ASC
    ");
    $current_books->bind_param("i", $member_id);
    $current_books->execute();
    $borrowed_books = $current_books->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .stat-card {
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .book-card {
            border-left: 4px solid #0d6efd;
        }
        .overdue-card {
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/user_sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-speedometer2"></i> My Dashboard
                    <small class="text-muted">Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>!</small>
                </h1>
            </div>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> <?= $error_message ?>
                </div>
            <?php else: ?>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-book-fill" style="font-size: 2.5rem;"></i>
                            <h3 class="mt-2"><?= $stats['currently_borrowed'] ?></h3>
                            <p class="mb-0">Currently Borrowed</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-arrow-return-left" style="font-size: 2.5rem;"></i>
                            <h3 class="mt-2"><?= $stats['returned_books'] ?></h3>
                            <p class="mb-0">Books Returned</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-danger stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2.5rem;"></i>
                            <h3 class="mt-2"><?= $stats['overdue_books'] ?></h3>
                            <p class="mb-0">Overdue Books</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-cash-coin" style="font-size: 2.5rem;"></i>
                            <h3 class="mt-2">$<?= number_format($fines_data['pending_fines'], 2) ?></h3>
                            <p class="mb-0">Pending Fines</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-book"></i> Currently Borrowed Books</h5>
                </div>
                <div class="card-body">
                    <?php if ($borrowed_books->num_rows > 0): ?>
                        <div class="row g-3">
                            <?php while($book = $borrowed_books->fetch_assoc()):
                                $is_overdue = $book['days_overdue'] > 0;
                            ?>
                            <div class="col-md-6">
                                <div class="card <?= $is_overdue ? 'overdue-card' : 'book-card' ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars($book['title']) ?></h5>
                                        <p class="card-text">
                                            <strong>ISBN:</strong> <?= htmlspecialchars($book['isbn']) ?><br>
                                            <strong>Issue Date:</strong> <?= date('M d, Y', strtotime($book['issue_date'])) ?><br>
                                            <strong>Due Date:</strong> <?= date('M d, Y', strtotime($book['due_date'])) ?>
                                            <?php if ($is_overdue): ?>
                                                <br><span class="badge bg-danger">
                                                    <i class="bi bi-exclamation-triangle"></i> 
                                                    <?= $book['days_overdue'] ?> days overdue
                                                </span>
                                            <?php else: ?>
                                                <br><span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> On time
                                                </span>
                                            <?php endif; ?>
                                        </p>
                                        <?php if ($book['fine_amount'] > 0): ?>
                                            <div class="alert alert-warning mb-0">
                                                <i class="bi bi-cash"></i> Fine: $<?= number_format($book['fine_amount'], 2) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                            <h5 class="mt-3 text-muted">No books currently borrowed</h5>
                            <p class="text-muted">Visit the library to borrow books</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="my_history.php" class="btn btn-primary">
                                    <i class="bi bi-clock-history"></i> View Borrowing History
                                </a>
                                <a href="my_fines.php" class="btn btn-warning">
                                    <i class="bi bi-cash-coin"></i> View My Fines
                                </a>
                                <a href="my_profile.php" class="btn btn-info text-white">
                                    <i class="bi bi-person"></i> My Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Account Summary</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <th>Member ID:</th>
                                    <td>#<?= $member['member_id'] ?></td>
                                </tr>
                                <tr>
                                    <th>Name:</th>
                                    <td><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?= htmlspecialchars($member['email']) ?></td>
                                </tr>
                                <tr>
                                    <th>Member Since:</th>
                                    <td><?= date('F d, Y', strtotime($member['membership_date'])) ?></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        <?php if ($member['status'] == 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>