<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$stmt = $conn->prepare("
    SELECT m.*, u.first_name, u.last_name, u.username, u.email, u.phone
    FROM member m
    JOIN users u ON m.user_id = u.user_id
    WHERE u.user_id = ?
");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    header("Location: index.php");
    exit();
}

$member_id = $member['member_id'];

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$base_query = "
    SELECT i.*,
           b.title, b.isbn, b.edition, b.publication_year,
           c.category_name, p.publisher_name,
           DATEDIFF(
               COALESCE(i.return_date, CURDATE()), 
               i.due_date
           ) as days_diff,
           COALESCE(f.amount, 0) as fine_amount,
           COALESCE(f.is_paid, 0) as fine_status,
           CASE
               WHEN i.return_date IS NOT NULL THEN 'returned'
               WHEN CURDATE() > i.due_date THEN 'overdue'
               ELSE 'borrowed'
           END as status
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    LEFT JOIN category c ON b.category_id = c.category_id
    LEFT JOIN publisher p ON b.publisher_id = p.publisher_id
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    WHERE i.member_id = ?
";

if ($filter == 'borrowed') {
    $base_query .= " AND i.return_date IS NULL AND CURDATE() <= i.due_date";
} elseif ($filter == 'overdue') {
    $base_query .= " AND i.return_date IS NULL AND CURDATE() > i.due_date";
} elseif ($filter == 'returned') {
    $base_query .= " AND i.return_date IS NOT NULL";
} elseif ($filter == 'fines') {
    $base_query .= " AND f.amount > 0";
}

$base_query .= " ORDER BY i.issue_date DESC";

$stmt = $conn->prepare($base_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$records = $stmt->get_result();

$counts = [];
$count_queries = [
    'all' => "SELECT COUNT(*) as count FROM issue WHERE member_id = ?",
    'borrowed' => "SELECT COUNT(*) as count FROM issue WHERE member_id = ? AND return_date IS NULL AND CURDATE() <= due_date",
    'overdue' => "SELECT COUNT(*) as count FROM issue WHERE member_id = ? AND return_date IS NULL AND CURDATE() > due_date",
    'returned' => "SELECT COUNT(*) as count FROM issue WHERE member_id = ? AND return_date IS NOT NULL",
    'fines' => "SELECT COUNT(*) as count FROM issue i JOIN fine f ON i.issue_id = f.issue_id WHERE i.member_id = ? AND f.amount > 0"
];

foreach ($count_queries as $key => $query) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $counts[$key] = $stmt->get_result()->fetch_assoc()['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Records - Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .filter-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #e0e0e0;
        }
        .filter-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .filter-card.active {
            border-color: #0d6efd;
            background-color: #e7f1ff;
        }
        .record-card {
            transition: all 0.3s;
        }
        .record-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .status-returned {
            border-left: 4px solid #28a745;
        }
        .status-borrowed {
            border-left: 4px solid #007bff;
        }
        .status-overdue {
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
                <h1 class="h2"><i class="bi bi-journal-text"></i> View All Records</h1>
                <p class="text-muted">Complete overview of your borrowing history and fines</p>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <a href="view_records.php?filter=all" class="text-decoration-none">
                        <div class="card filter-card <?= $filter == 'all' ? 'active' : '' ?>">
                            <div class="card-body text-center">
                                <i class="bi bi-collection text-primary" style="font-size: 2rem;"></i>
                                <h4 class="mt-2 mb-0"><?= $counts['all'] ?></h4>
                                <small class="text-muted">All Records</small>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="view_records.php?filter=borrowed" class="text-decoration-none">
                        <div class="card filter-card <?= $filter == 'borrowed' ? 'active' : '' ?>">
                            <div class="card-body text-center">
                                <i class="bi bi-book text-primary" style="font-size: 2rem;"></i>
                                <h4 class="mt-2 mb-0"><?= $counts['borrowed'] ?></h4>
                                <small class="text-muted">Borrowed</small>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="view_records.php?filter=overdue" class="text-decoration-none">
                        <div class="card filter-card <?= $filter == 'overdue' ? 'active' : '' ?>">
                            <div class="card-body text-center">
                                <i class="bi bi-exclamation-triangle text-danger" style="font-size: 2rem;"></i>
                                <h4 class="mt-2 mb-0"><?= $counts['overdue'] ?></h4>
                                <small class="text-muted">Overdue</small>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="view_records.php?filter=returned" class="text-decoration-none">
                        <div class="card filter-card <?= $filter == 'returned' ? 'active' : '' ?>">
                            <div class="card-body text-center">
                                <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                                <h4 class="mt-2 mb-0"><?= $counts['returned'] ?></h4>
                                <small class="text-muted">Returned</small>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="view_records.php?filter=fines" class="text-decoration-none">
                        <div class="card filter-card <?= $filter == 'fines' ? 'active' : '' ?>">
                            <div class="card-body text-center">
                                <i class="bi bi-cash-coin text-warning" style="font-size: 2rem;"></i>
                                <h4 class="mt-2 mb-0"><?= $counts['fines'] ?></h4>
                                <small class="text-muted">With Fines</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-funnel"></i> <strong>Current View:</strong> 
                <?php 
                $filter_names = [
                    'all' => 'All Records',
                    'borrowed' => 'Currently Borrowed Books',
                    'overdue' => 'Overdue Books',
                    'returned' => 'Returned Books',
                    'fines' => 'Records with Fines'
                ];
                echo $filter_names[$filter];
                ?>
                (<?= $records->num_rows ?> record<?= $records->num_rows != 1 ? 's' : '' ?>)
                <?php if ($filter != 'all'): ?>
                    <a href="view_records.php?filter=all" class="btn btn-sm btn-outline-primary ms-2">
                        <i class="bi bi-x"></i> Clear Filter
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($records->num_rows > 0): ?>
                <div class="row g-3">
                    <?php while($record = $records->fetch_assoc()): 
                        $status_class = 'status-' . $record['status'];
                    ?>
                    <div class="col-md-6">
                        <div class="card record-card <?= $status_class ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($record['title']) ?></h5>
                                    <?php if ($record['status'] == 'returned'): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle"></i> Returned
                                        </span>
                                    <?php elseif ($record['status'] == 'overdue'): ?>
                                        <span class="badge bg-danger">
                                            <i class="bi bi-exclamation-triangle"></i> Overdue
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">
                                            <i class="bi bi-book"></i> Borrowed
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><small class="text-muted">ISBN:</small> <code><?= htmlspecialchars($record['isbn']) ?></code></p>
                                        <p class="mb-1"><small class="text-muted">Edition:</small> <?= htmlspecialchars($record['edition']) ?></p>
                                        <p class="mb-1"><small class="text-muted">Year:</small> <?= $record['publication_year'] ?></p>
                                        <p class="mb-1">
                                            <small class="text-muted">Category:</small> 
                                            <span class="badge bg-info"><?= htmlspecialchars($record['category_name']) ?></span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1"><small class="text-muted">Publisher:</small> <?= htmlspecialchars($record['publisher_name']) ?></p>
                                        <p class="mb-1"><small class="text-muted">Issue Date:</small> <?= date('M d, Y', strtotime($record['issue_date'])) ?></p>
                                        <p class="mb-1"><small class="text-muted">Due Date:</small> <?= date('M d, Y', strtotime($record['due_date'])) ?></p>
                                        <?php if ($record['return_date']): ?>
                                            <p class="mb-1">
                                                <small class="text-muted">Return Date:</small> 
                                                <?= date('M d, Y', strtotime($record['return_date'])) ?>
                                                <?php if ($record['days_diff'] > 0): ?>
                                                    <br><small class="text-warning">(<?= $record['days_diff'] ?> days late)</small>
                                                <?php else: ?>
                                                    <br><small class="text-success">(On time)</small>
                                                <?php endif; ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="mb-1">
                                                <small class="text-muted">Status:</small>
                                                <?php if ($record['status'] == 'overdue'): ?>
                                                    <span class="text-danger fw-bold"><?= abs($record['days_diff']) ?> days overdue</span>
                                                <?php else: ?>
                                                    <span class="text-success"><?= abs($record['days_diff']) ?> days left</span>
                                                <?php endif; ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($record['fine_amount'] > 0): ?>
                                    <div class="alert alert-warning mt-3 mb-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>
                                                <i class="bi bi-cash"></i> <strong>Fine:</strong> $<?= number_format($record['fine_amount'], 2) ?>
                                            </span>
                                            <span class="badge bg-<?= $record['fine_status'] == 'paid' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($record['fine_status']) ?>
                                                <?php if ($record['fine_status'] == 'paid'): ?>
                                                    <i class="bi bi-check-circle"></i>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="bi bi-hash"></i> Issue ID: <?= $record['issue_id'] ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 5rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">No Records Found</h4>
                        <p class="text-muted">
                            <?php 
                            if ($filter == 'all') {
                                echo "You haven't borrowed any books yet.";
                            } else {
                                echo "No records match the current filter.";
                            }
                            ?>
                        </p>
                        <?php if ($filter != 'all'): ?>
                            <a href="view_records.php?filter=all" class="btn btn-primary mt-2">
                                <i class="bi bi-arrow-left"></i> View All Records
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($records->num_rows > 0): ?>
            <div class="card mt-4">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-download"></i> Export Options</h6>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="window.print()">
                            <i class="bi bi-printer"></i> Print Records
                        </button>
                        <button class="btn btn-outline-success" onclick="exportToCSV()">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export to CSV
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function exportToCSV() {
    alert('CSV export functionality would be implemented here.\nThis would download all your records as a CSV file.');
}

window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.main-content').forEach(function(el) {
        el.style.marginLeft = '0';
    });
});
</script>

<style media="print">
    .sidebar, .toggle-sidebar-btn, nav.navbar, .btn, .alert-info {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
    }
    .record-card {
        page-break-inside: avoid;
    }
</style>

</body>
</html>