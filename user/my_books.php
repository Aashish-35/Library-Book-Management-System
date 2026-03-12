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
    header("Location: index.php");
    exit();
}

$member_id = $member['member_id'];

$current_books = $conn->prepare("
    SELECT i.*, b.title, b.isbn, b.edition, b.publication_year,
           c.category_name, p.publisher_name,
           DATEDIFF(CURDATE(), i.due_date) as days_overdue,
           COALESCE(f.amount, 0) as fine_amount,
           COALESCE(f.is_paid, 0) as fine_status
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    LEFT JOIN category c ON b.category_id = c.category_id
    LEFT JOIN publisher p ON b.publisher_id = p.publisher_id
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    WHERE i.member_id = ? AND i.return_date IS NULL
    ORDER BY i.due_date ASC
");
$current_books->bind_param("i", $member_id);
$current_books->execute();
$borrowed_books = $current_books->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books - Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/user_sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-book"></i> My Currently Borrowed Books</h1>
            </div>

            <?php if ($borrowed_books->num_rows > 0): ?>
                <div class="row g-4">
                    <?php while($book = $borrowed_books->fetch_assoc()):
                        $is_overdue = $book['days_overdue'] > 0;
                    ?>
                    <div class="col-md-6">
                        <div class="card h-100 <?= $is_overdue ? 'border-danger' : 'border-primary' ?>">
                            <div class="card-header <?= $is_overdue ? 'bg-danger' : 'bg-primary' ?> text-white">
                                <h5 class="mb-0"><?= htmlspecialchars($book['title']) ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>ISBN:</strong> <code><?= htmlspecialchars($book['isbn']) ?></code></p>
                                        <p class="mb-2"><strong>Edition:</strong> <?= htmlspecialchars($book['edition']) ?></p>
                                        <p class="mb-2"><strong>Year:</strong> <?= $book['publication_year'] ?></p>
                                        <p class="mb-2"><strong>Category:</strong>
                                            <span class="badge bg-info"><?= htmlspecialchars($book['category_name']) ?></span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2"><strong>Publisher:</strong> <?= htmlspecialchars($book['publisher_name']) ?></p>
                                        <p class="mb-2"><strong>Issue Date:</strong> <?= date('M d, Y', strtotime($book['issue_date'])) ?></p>
                                        <p class="mb-2"><strong>Due Date:</strong> <?= date('M d, Y', strtotime($book['due_date'])) ?></p>
                                        <?php if ($is_overdue): ?>
                                            <p class="mb-2">
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-exclamation-triangle"></i>
                                                    <?= $book['days_overdue'] ?> days overdue
                                                </span>
                                            </p>
                                        <?php else: ?>
                                            <?php
                                            $days_left = -$book['days_overdue'];
                                            ?>
                                            <p class="mb-2">
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i>
                                                    <?= $days_left ?> days left
                                                </span>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if ($book['fine_amount'] > 0): ?>
                                    <div class="alert alert-warning mt-3 mb-0">
                                        <i class="bi bi-cash"></i> <strong>Fine:</strong> $<?= number_format($book['fine_amount'], 2) ?>
                                        <span class="badge bg-<?= $book['fine_status'] == 'paid' ? 'success' : 'danger' ?> ms-2">
                                            <?= ucfirst($book['fine_status']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 5rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">No Books Currently Borrowed</h4>
                        <p class="text-muted">Visit the library to borrow books</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>