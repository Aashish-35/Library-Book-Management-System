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
    header("Location: fines.php");
    exit();
}

$fine_id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT f.*,
           i.issue_date, i.due_date, i.return_date,
           b.title as book_title, b.isbn,
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           m.email
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    JOIN book b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    WHERE f.fine_id = ?
");
$stmt->bind_param("i", $fine_id);
$stmt->execute();
$fine = $stmt->get_result()->fetch_assoc();

if (!$fine) {
    header("Location: fines.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $amount = floatval($_POST["amount"]);
    $is_pai = $_POST["is_paid"];

    if ($amount <= 0) {
        $error = "Fine amount must be greater than 0.";
    } else {
        $stmt = $conn->prepare("UPDATE fine SET amount=?, is_paid=? WHERE fine_id=?");
        $stmt->bind_param("dsi", $amount, $is_paid, $fine_id);
        
        if ($stmt->execute()) {
            $success = "Fine updated successfully!";
            $stmt = $conn->prepare("
                SELECT f.*,
                       i.issue_date, i.due_date, i.return_date,
                       b.title as book_title, b.isbn,
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.email
                FROM fine f
                JOIN issue i ON f.issue_id = i.issue_id
                JOIN book b ON i.book_id = b.book_id
                JOIN members m ON i.member_id = m.member_id
                WHERE f.fine_id = ?
            ");
            $stmt->bind_param("i", $fine_id);
            $stmt->execute();
            $fine = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Failed to update fine.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Fine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="fines.php">Fines</a></li>
            <li class="breadcrumb-item active">Edit Fine</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0"><i class="bi bi-cash-coin"></i> Edit Fine</h4>
                </div>
                <div class="card-body p-4">
                    <div class="card mb-4 bg-light">
                        <div class="card-body">
                            <h5 class="card-title">Fine Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Fine ID:</strong> #<?= $fine['fine_id'] ?></p>
                                    <p><strong>Member:</strong> <?= htmlspecialchars($fine['member_name']) ?></p>
                                    <p><strong>Email:</strong> <?= htmlspecialchars($fine['email']) ?></p>
                                    <p><strong>Book:</strong> <?= htmlspecialchars($fine['book_title']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>ISBN:</strong> <code><?= htmlspecialchars($fine['isbn']) ?></code></p>
                                    <p><strong>Issue Date:</strong> <?= date('M d, Y', strtotime($fine['issue_date'])) ?></p>
                                    <p><strong>Due Date:</strong> <?= date('M d, Y', strtotime($fine['due_date'])) ?></p>
                                    <p><strong>Return Date:</strong> 
                                        <?php if ($fine['return_date']): ?>
                                            <?= date('M d, Y', strtotime($fine['return_date'])) ?>
                                        <?php else: ?>
                                            <span class="text-danger">Not returned</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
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
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Fine Amount ($) *</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                                    <input type="number" 
                                           name="amount" 
                                           class="form-control" 
                                           value="<?= $fine['amount'] ?>"
                                           step="0.01"
                                           min="0.01"
                                           required>
                                </div>
                                <small class="text-muted">Enter fine amount in dollars</small>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Payment Status *</label>
                                <select name="is_paid" class="form-select form-select-lg" required>
                                    <option value="0" <?= $fine['is_paid'] == 0 ? 'selected' : '' ?>>
                                        Unpaid
                                    </option>
                                    <option value="1" <?= $fine['is_paid'] == 1 ? 'selected' : '' ?>>
                                        Paid
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> <strong>Note:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Fine amount should reflect actual overdue charges</li>
                                <li>Standard rate: $1.00 per day overdue</li>
                                <li>Changing status to "Paid" will mark this fine as collected</li>
                            </ul>
                        </div>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <button type="submit" class="btn btn-warning btn-lg text-dark">
                                <i class="bi bi-save"></i> Update Fine
                            </button>
                            <a href="fines.php" class="btn btn-secondary btn-lg">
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