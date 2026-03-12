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

$history_query = $conn->prepare("
    SELECT i.*, b.title, b.isbn, b.edition,
           c.category_name,
           DATEDIFF(
               COALESCE(i.return_date, CURDATE()),
               i.due_date
           ) as days_diff,
           COALESCE(f.amount, 0) as fine_amount,
           COALESCE(f.is_paid, 0) as fine_status
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    LEFT JOIN category c ON b.category_id = c.category_id
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    WHERE i.member_id = ?
    ORDER BY i.issue_date DESC
");
$history_query->bind_param("i", $member_id);
$history_query->execute();
$history = $history_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Borrowing History - Library</title>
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
                <h1 class="h2"><i class="bi bi-clock-history"></i> My Borrowing History</h1>
            </div>

            <ul class="nav nav-tabs mb-3" id="historyTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all">
                        All Records
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="current-tab" data-bs-toggle="tab" data-bs-target="#current">
                        Currently Borrowed
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="returned-tab" data-bs-toggle="tab" data-bs-target="#returned">
                        Returned
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="overdue-tab" data-bs-toggle="tab" data-bs-target="#overdue">
                        Overdue
                    </button>
                </li>
            </ul>

            <?php if ($history->num_rows > 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="historyTable">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Book Title</th>
                                        <th>ISBN</th>
                                        <th>Category</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Return Date</th>
                                        <th>Status</th>
                                        <th>Fine</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($record = $history->fetch_assoc()): 
                                        $is_returned = !empty($record['return_date']);
                                        $is_overdue = !$is_returned && $record['days_diff'] > 0;
                                        $is_current = !$is_returned && !$is_overdue;
                                        
                                        $status_class = $is_returned ? 'success' : ($is_overdue ? 'danger' : 'primary');
                                        $status_text = $is_returned ? 'Returned' : ($is_overdue ? 'Overdue' : 'Borrowed');
                                        $data_status = $is_returned ? 'returned' : ($is_overdue ? 'overdue' : 'current');
                                    ?>
                                    <tr data-status="<?= $data_status ?>">
                                        <td><strong><?= htmlspecialchars($record['title']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($record['isbn']) ?></code></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?= htmlspecialchars($record['category_name']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($record['issue_date'])) ?></td>
                                        <td>
                                            <?= date('M d, Y', strtotime($record['due_date'])) ?>
                                            <?php if ($is_overdue): ?>
                                                <br><small class="text-danger fw-bold">
                                                    <?= abs($record['days_diff']) ?> days overdue
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($is_returned): ?>
                                                <?= date('M d, Y', strtotime($record['return_date'])) ?>
                                                <?php if ($record['days_diff'] > 0): ?>
                                                    <br><small class="text-warning">
                                                        (<?= $record['days_diff'] ?> days late)
                                                    </small>
                                                <?php else: ?>
                                                    <br><small class="text-success">
                                                        (On time)
                                                    </small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not returned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $status_class ?>">
                                                <?= $status_text ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($record['fine_amount'] > 0): ?>
                                                <span class="badge bg-<?= $record['fine_status'] == 'paid' ? 'success' : 'danger' ?>">
                                                    $<?= number_format($record['fine_amount'], 2) ?>
                                                    <?php if ($record['fine_status'] == 'paid'): ?>
                                                        <i class="bi bi-check-circle"></i>
                                                    <?php endif; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">$0.00</span>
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
                        <i class="bi bi-inbox" style="font-size: 5rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">No Borrowing History</h4>
                        <p class="text-muted">You haven't borrowed any books yet</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('#historyTab button');
    const tableRows = document.querySelectorAll('#historyTable tbody tr');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const target = this.id.replace('-tab', '');
            
            tableRows.forEach(row => {
                const status = row.getAttribute('data-status');
                
                if (target === 'all') {
                    row.style.display = '';
                } else if (target === 'current') {
                    row.style.display = status === 'current' ? '' : 'none';
                } else if (target === 'returned') {
                    row.style.display = status === 'returned' ? '' : 'none';
                } else if (target === 'overdue') {
                    row.style.display = status === 'overdue' ? '' : 'none';
                }
            });
        });
    });
});
</script>
</body>
</html>