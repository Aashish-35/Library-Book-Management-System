<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (!isset($_GET['fine_id'])) {
    header("Location: fines.php");
    exit();
}

$fine_id = $_GET['fine_id'];

$stmt = $conn->prepare("
    SELECT f.*,
           i.member_id,
           i.issue_date,
           i.due_date,
           i.return_date,
           CONCAT(m.first_name, ' ', m.last_name) AS member_name,
           m.email AS member_email,
           m.phone AS member_phone,
           m.address AS member_address,
           m.membership_date
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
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

$return_date = $fine['return_date'] ?: date('Y-m-d');
$days_overdue = max(0, (strtotime($return_date) - strtotime($fine['due_date'])) / 86400);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Fine #<?= $fine['fine_id'] ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background:#f8f9fa;
}

.sidebar {
    width: 240px;
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    z-index: 1000;
}

:root {
    --sidebar-width: 70px;
}

.page-header,
.main-content {
    margin-left: var(--sidebar-width);
}

.page-header {
    background:#343a40;
    color:white;
    padding:1rem 0;
    margin-bottom:1.5rem;
}

.status-badge {
    padding:.4rem 1rem;
    border-radius:20px;
    font-size:.85rem;
    font-weight:600;
}

.card {
    border-radius:10px;
}
</style>
</head>

<body>

<?php include("../includes/header.php"); ?>
<?php include("../includes/sidebar.php"); ?>

<div class="page-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">Fine #<?= $fine['fine_id'] ?></h4>
            <small>Created: <?= date('F d, Y', strtotime($fine['due_date'])) ?></small>
        </div>
        <span class="status-badge bg-<?= $fine['is_paid'] ? 'success' : 'danger' ?>">
            <?= $fine['is_paid'] ? 'PAID' : 'UNPAID' ?>
        </span>
    </div>
</div>

<div class="main-content">
    <div class="container">
        <div class="row">

            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Fine Amount</h6>
                        <h2>$<?= number_format($fine['amount'],2) ?></h2>
                        <small><?= (int)$days_overdue ?> day(s) overdue</small>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header fw-bold">Member Information</div>
                    <div class="card-body">
                        <p><strong>Name:</strong> <?= htmlspecialchars($fine['member_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($fine['member_email']) ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($fine['member_phone']) ?></p>
                        <p><strong>Address:</strong> <?= htmlspecialchars($fine['member_address']) ?></p>
                        <p><strong>Member Since:</strong> <?= date('F d, Y', strtotime($fine['membership_date'])) ?></p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header fw-bold">Dates</div>
                    <div class="card-body">
                        <p><strong>Issued:</strong> <?= date('M d, Y', strtotime($fine['issue_date'])) ?></p>
                        <p><strong>Due:</strong> <?= date('M d, Y', strtotime($fine['due_date'])) ?></p>
                        <p><strong>Returned:</strong>
                            <?= $fine['return_date'] ? date('M d, Y', strtotime($fine['return_date'])) : 'Not returned' ?>
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
