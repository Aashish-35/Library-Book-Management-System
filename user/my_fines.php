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

$fines_query = $conn->prepare("
    SELECT f.*, i.issue_date, i.due_date, i.return_date,
           b.title, b.isbn
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    JOIN book b ON i.book_id = b.book_id
    WHERE i.member_id = ?
    ORDER BY f.fine_id DESC
");
$fines_query->bind_param("i", $member_id);
$fines_query->execute();
$fines = $fines_query->get_result();

$stats_query = "
    SELECT 
        COUNT(*) as total_fines,
        SUM(amount) as total_amount,
        SUM(CASE WHEN is_paid = 1 THEN amount ELSE 0 END) as paid_amount,
        SUM(CASE WHEN is_paid = 0 THEN amount ELSE 0 END) as unpaid_amount
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    WHERE i.member_id = ?
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Fines - Library</title>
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
                <h1 class="h2"><i class="bi bi-cash-coin"></i> My Fines</h1>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-secondary">
                        <div class="card-body text-center">
                            <i class="bi bi-cash-stack" style="font-size: 2rem;"></i>
                            <h3 class="mt-2">$<?= number_format($stats['total_amount'], 2) ?></h3>
                            <p class="mb-0">Total Fines</p>
                            <small><?= $stats['total_fines'] ?> records</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-danger">
                        <div class="card-body text-center">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i>
                            <h3 class="mt-2">$<?= number_format($stats['unpaid_amount'], 2) ?></h3>
                            <p class="mb-0">Unpaid Fines</p>
                            <small>Please pay at the library</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success">
                        <div class="card-body text-center">
                            <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                            <h3 class="mt-2">$<?= number_format($stats['paid_amount'], 2) ?></h3>
                            <p class="mb-0">Paid Fines</p>
                            <small>Thank you!</small>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($stats['unpaid_amount'] > 0): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> 
                    <strong>Attention:</strong> You have <strong>$<?= number_format($stats['unpaid_amount'], 2) ?></strong> 
                    in unpaid fines. Please visit the library to clear your dues.
                </div>
            <?php endif; ?>

            <ul class="nav nav-tabs mb-3" id="fineTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all">
                        All Fines
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="unpaid-tab" data-bs-toggle="tab" data-bs-target="#unpaid">
                        Unpaid
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="paid-tab" data-bs-toggle="tab" data-bs-target="#paid">
                        Paid
                    </button>
                </li>
            </ul>

            <?php if ($fines->num_rows > 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="finesTable">
                                <thead class="table-warning">
                                    <tr>
                                        <th>Fine ID</th>
                                        <th>Book Title</th>
                                        <th>ISBN</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Return Date</th>
                                        <th>Fine Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($fine = $fines->fetch_assoc()): ?>
                                    <tr data-status="<?= $fine['is_paid'] ?>">
                                        <td><span class="badge bg-secondary">#<?= $fine['fine_id'] ?></span></td>
                                        <td><strong><?= htmlspecialchars($fine['title']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($fine['isbn']) ?></code></td>
                                        <td><?= date('M d, Y', strtotime($fine['issue_date'])) ?></td>
                                        <td><?= date('M d, Y', strtotime($fine['due_date'])) ?></td>
                                        <td>
                                            <?php if ($fine['return_date']): ?>
                                                <?= date('M d, Y', strtotime($fine['return_date'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not returned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="text-danger">$<?= number_format($fine['amount'], 2) ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($fine['paid_status'] == 'paid'): ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> Paid
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-exclamation-circle"></i> Unpaid
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-emoji-smile" style="font-size: 5rem; color: #28a745;"></i>
                        <h4 class="mt-3 text-success">No Fines!</h4>
                        <p class="text-muted">You have no fines. Keep up the good work!</p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Fine Information</h6>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Late return fine: <strong>$1.00 per day</strong></li>
                        <li>Fines must be paid at the library counter</li>
                        <li>Contact the librarian for any disputes</li>
                        <li>Outstanding fines may restrict future borrowing</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('#fineTab button');
    const tableRows = document.querySelectorAll('#finesTable tbody tr');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const target = this.id.replace('-tab', '');
            
            tableRows.forEach(row => {
                const status = row.getAttribute('data-status');
                
                if (target === 'all') {
                    row.style.display = '';
                } else if (target === 'unpaid') {
                    row.style.display = status === 'unpaid' ? '' : 'none';
                } else if (target === 'paid') {
                    row.style.display = status === 'paid' ? '' : 'none';
                }
            });
        });
    });
});
</script>
</body>
</html>