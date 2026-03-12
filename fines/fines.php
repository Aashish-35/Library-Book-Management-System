<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$query = "
    SELECT f.*,
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           m.email as member_email,
           m.phone as member_phone,
           b.title as book_title,
           b.isbn,
           i.issue_date,
           i.due_date,
           i.return_date
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    JOIN members m ON i.member_id = m.member_id
    JOIN book b ON i.book_id = b.book_id
    ORDER BY f.fine_id DESC
";
$fines = $conn->query($query);

$stats_query = "
    SELECT
        COUNT(*) as total_fines,
        SUM(amount) as total_amount,
        SUM(CASE WHEN is_paid = 1 THEN amount ELSE 0 END) as paid_amount,
        SUM(CASE WHEN is_paid = 0 THEN amount ELSE 0 END) as unpaid_amount,
        COUNT(CASE WHEN is_paid = 0 THEN 1 END) as unpaid_count,
        COUNT(CASE WHEN is_paid = 1 THEN 1 END) as paid_count
    FROM fine
";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fines Management - Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="./fines.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">
                        <i class="bi bi-cash-coin me-2"></i>Fines Management
                    </h1>
                    <p class="page-subtitle">Track and manage library fines efficiently</p>
                </div>
                <div class="header-actions">
                    <button class="btn btn-outline-primary" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>Print Report
                    </button>
                </div>
            </div>

            <?php if (isset($_GET['paid'])): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Success!</strong> Fine payment recorded successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Success!</strong> Fine updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 g-md-4 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value">$<?= number_format($stats['total_amount'], 2) ?></h3>
                            <p class="stats-label">Total Fines</p>
                            <small class="stats-detail"><?= $stats['total_fines'] ?> records</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-danger">
                        <div class="stats-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value">$<?= number_format($stats['unpaid_amount'], 2) ?></h3>
                            <p class="stats-label">Unpaid Fines</p>
                            <small class="stats-detail"><?= $stats['unpaid_count'] ?> pending</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-success">
                        <div class="stats-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value">$<?= number_format($stats['paid_amount'], 2) ?></h3>
                            <p class="stats-label">Paid Fines</p>
                            <small class="stats-detail"><?= $stats['paid_count'] ?> paid</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-info">
                        <div class="stats-icon">
                            <i class="bi bi-percent"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value">
                                <?php
                                $collection_rate = $stats['total_amount'] > 0
                                    ? ($stats['paid_amount'] / $stats['total_amount']) * 100
                                    : 0;
                                echo number_format($collection_rate, 1);
                                ?>%
                            </h3>
                            <p class="stats-label">Collection Rate</p>
                            <small class="stats-detail">Payment efficiency</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card table-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <ul class="nav nav-pills custom-tabs" id="fineTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="all-tab" data-bs-toggle="tab"
                                        data-bs-target="#all" data-filter="all">
                                    <i class="bi bi-list-ul me-2"></i>All Fines
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="unpaid-tab" data-bs-toggle="tab"
                                        data-bs-target="#unpaid" data-filter="0">
                                    <i class="bi bi-exclamation-circle me-2"></i>Unpaid
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="paid-tab" data-bs-toggle="tab"
                                        data-bs-target="#paid" data-filter="1">
                                    <i class="bi bi-check-circle me-2"></i>Paid
                                </button>
                            </li>
                        </ul>
                        
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control" id="searchInput"
                                   placeholder="Search fines...">
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover custom-table mb-0" id="finesTable">
                            <thead>
                                <tr>
                                    <th>Fine ID</th>
                                    <th>Member</th>
                                    <th>Book</th>
                                    <th>Issue Date</th>
                                    <th>Due Date</th>
                                    <th>Return Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($fine = $fines->fetch_assoc()): ?>
                                <tr data-status="<?= $fine['is_paid'] ?>">
                                    <td>
                                        <span class="fine-id">#<?= $fine['fine_id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="member-info">
                                            <strong><?= htmlspecialchars($fine['member_name']) ?></strong>
                                            <small><?= htmlspecialchars($fine['member_email']) ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="book-info">
                                            <strong><?= htmlspecialchars($fine['book_title']) ?></strong>
                                            <small>ISBN: <?= htmlspecialchars($fine['isbn']) ?></small>
                                        </div>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($fine['issue_date'])) ?></td>
                                    <td>
                                        <span class="date-badge">
                                            <?= date('M d, Y', strtotime($fine['due_date'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($fine['return_date']): ?>
                                            <?= date('M d, Y', strtotime($fine['return_date'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not returned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="amount-badge">
                                            $<?= number_format($fine['amount'], 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($fine['is_paid'] == 1): ?>
                                            <span class="status-badge status-paid">
                                                <i class="bi bi-check-circle"></i> Paid
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-unpaid">
                                                <i class="bi bi-exclamation-circle"></i> Unpaid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit_fine.php?id=<?= $fine['fine_id'] ?>"
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if ($fine['is_paid'] == 0): ?>
                                                <a href="pay_fine.php?fine_id=<?= $fine['fine_id'] ?>"
                                                   class="btn btn-sm btn-success" title="Pay">
                                                    <i class="bi bi-cash"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="view_fine.php?fine_id=<?= $fine['fine_id'] ?>"
                                               class="btn btn-sm btn-info" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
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
    const searchInput = document.getElementById('searchInput');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            
            tableRows.forEach(row => {
                const status = row.getAttribute('data-status');
                
                if (filter === 'all') {
                    row.style.display = '';
                } else {
                    row.style.display = status === filter ? '' : 'none';
                }
            });
            
            searchInput.value = '';
        });
    });
    
    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const activeFilter = document.querySelector('#fineTab button.active').getAttribute('data-filter');
        
        tableRows.forEach(row => {
            const status = row.getAttribute('data-status');
            const text = row.textContent.toLowerCase();
            const matchesSearch = text.includes(searchTerm);
            const matchesFilter = activeFilter === 'all' || status === activeFilter;
            
            row.style.display = matchesSearch && matchesFilter ? '' : 'none';
        });
    });
});
</script>
</body>
</html>