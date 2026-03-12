<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$query = "
    SELECT i.*,
           b.title, b.isbn,
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           m.email as member_email,
           COALESCE(f.amount, 0) as fine_amount,
           COALESCE(f.is_paid, 0) as fine_status,
           DATEDIFF(CURDATE(), i.due_date) as days_overdue
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    ORDER BY i.issue_date DESC
";
$issues = $conn->query($query);

$stats_query = "
    SELECT
        COUNT(*) as total_issues,
        COUNT(CASE WHEN return_date IS NULL THEN 1 END) as active_issues,
        COUNT(CASE WHEN return_date IS NOT NULL THEN 1 END) as returned_issues,
        COUNT(CASE WHEN return_date IS NULL AND CURDATE() > due_date THEN 1 END) as overdue_issues
    FROM issue
";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Issues - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="./issues.css">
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
                        <i class="bi bi-journal-arrow-up me-2"></i>Book Issues Management
                    </h1>
                    <p class="page-subtitle">Track and manage all book issues and returns</p>
                </div>
                <div class="header-actions">
                    <a href="issue_book.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Issue New Book
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['issued'])): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Success!</strong> Book issued successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['returned'])): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Success!</strong> Book returned successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Success!</strong> Issue updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 g-md-4 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-primary">
                        <div class="stats-icon">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value"><?= $stats['total_issues'] ?></h3>
                            <p class="stats-label">Total Issues</p>
                            <small class="stats-detail">All time records</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-info">
                        <div class="stats-icon">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value"><?= $stats['active_issues'] ?></h3>
                            <p class="stats-label">Active Issues</p>
                            <small class="stats-detail">Currently issued</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-danger">
                        <div class="stats-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value"><?= $stats['overdue_issues'] ?></h3>
                            <p class="stats-label">Overdue</p>
                            <small class="stats-detail">Need attention</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stats-card stats-success">
                        <div class="stats-icon">
                            <i class="bi bi-arrow-return-left"></i>
                        </div>
                        <div class="stats-content">
                            <h3 class="stats-value"><?= $stats['returned_issues'] ?></h3>
                            <p class="stats-label">Returned</p>
                            <small class="stats-detail">Completed</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card table-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <ul class="nav nav-pills custom-tabs" id="issueTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="all-tab" data-bs-toggle="tab" 
                                        data-bs-target="#all" data-filter="all">
                                    <i class="bi bi-list-ul me-2"></i>All Issues
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="issued-tab" data-bs-toggle="tab" 
                                        data-bs-target="#issued" data-filter="issued">
                                    <i class="bi bi-journal-check me-2"></i>Active
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="overdue-tab" data-bs-toggle="tab" 
                                        data-bs-target="#overdue" data-filter="overdue">
                                    <i class="bi bi-exclamation-circle me-2"></i>Overdue
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="returned-tab" data-bs-toggle="tab" 
                                        data-bs-target="#returned" data-filter="returned">
                                    <i class="bi bi-check-circle me-2"></i>Returned
                                </button>
                            </li>
                        </ul>
                        
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control" id="searchInput" 
                                   placeholder="Search issues...">
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover custom-table mb-0" id="issuesTable">
                            <thead>
                                <tr>
                                    <th>Issue ID</th>
                                    <th>Book Title</th>
                                    <th>ISBN</th>
                                    <th>Member</th>
                                    <th>Issue Date</th>
                                    <th>Due Date</th>
                                    <th>Return Date</th>
                                    <th>Status</th>
                                    <th>Fine</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($issue = $issues->fetch_assoc()):
                                    $is_overdue = ($issue['return_date'] == null && $issue['days_overdue'] > 0);
                                    $is_returned = ($issue['return_date'] != null);
                                    $status_class = $is_returned ? 'success' : ($is_overdue ? 'danger' : 'primary');
                                    $status_text = $is_returned ? 'Returned' : ($is_overdue ? 'Overdue' : 'Issued');
                                ?>
                                <tr data-status="<?= strtolower($status_text) ?>">
                                    <td>
                                        <span class="issue-id">#<?= $issue['issue_id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="book-info">
                                            <strong><?= htmlspecialchars($issue['title']) ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <code class="isbn-code"><?= htmlspecialchars($issue['isbn']) ?></code>
                                    </td>
                                    <td>
                                        <div class="member-info">
                                            <strong><?= htmlspecialchars($issue['member_name']) ?></strong>
                                            <small><?= htmlspecialchars($issue['member_email']) ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="date-text">
                                            <?= date('M d, Y', strtotime($issue['issue_date'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="date-badge">
                                            <?= date('M d, Y', strtotime($issue['due_date'])) ?>
                                        </span>
                                        <?php if ($is_overdue): ?>
                                            <br><small class="overdue-text">
                                                <i class="bi bi-exclamation-circle"></i>
                                                <?= $issue['days_overdue'] ?> days overdue
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_returned): ?>
                                            <span class="date-text">
                                                <?= date('M d, Y', strtotime($issue['return_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Not returned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $status_class ?>">
                                            <?php if ($is_returned): ?>
                                                <i class="bi bi-check-circle"></i>
                                            <?php elseif ($is_overdue): ?>
                                                <i class="bi bi-exclamation-triangle"></i>
                                            <?php else: ?>
                                                <i class="bi bi-journal-check"></i>
                                            <?php endif; ?>
                                            <?= $status_text ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($issue['fine_amount'] > 0): ?>
                                            <span class="fine-badge fine-<?= $issue['fine_status'] == 1 ? 'paid' : 'unpaid' ?>">
                                                $<?= number_format($issue['fine_amount'], 2) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">$0.00</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit_issue.php?id=<?= $issue['issue_id'] ?>"
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if (!$is_returned): ?>
                                                <a href="return_book.php?issue_id=<?= $issue['issue_id'] ?>"
                                                   class="btn btn-sm btn-success" title="Return Book">
                                                    <i class="bi bi-arrow-return-left"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="../members/view_member.php?id=<?= $issue['member_id'] ?>"
                                               class="btn btn-sm btn-info" title="View Member">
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
    const tabs = document.querySelectorAll('#issueTab button');
    const tableRows = document.querySelectorAll('#issuesTable tbody tr');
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
        const activeFilter = document.querySelector('#issueTab button.active').getAttribute('data-filter');
        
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