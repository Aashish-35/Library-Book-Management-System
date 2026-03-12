<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (!isset($_GET['id'])) {
    header("Location: members.php");
    exit();
}

$member_id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM members WHERE member_id = ?");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    header("Location: members.php");
    exit();
}

$issues_query = "
    SELECT i.*, b.title, b.isbn,
           COALESCE(f.amount, 0) as fine_amount,
           COALESCE(f.is_paid, 0) as fine_status,
           f.fine_id,
           DATEDIFF(CURDATE(), i.due_date) as days_overdue
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    WHERE i.member_id = ?
    ORDER BY i.issue_date DESC
";
$stmt = $conn->prepare($issues_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$issues = $stmt->get_result();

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

$total_fines_query = "
    SELECT COALESCE(SUM(f.amount), 0) as total_fines,
           COALESCE(SUM(CASE WHEN f.is_paid = 0 THEN f.amount ELSE 0 END), 0) as pending_fines,
           COALESCE(SUM(CASE WHEN f.is_paid = 1 THEN f.amount ELSE 0 END), 0) as paid_fines
    FROM issue i
    LEFT JOIN fine f ON i.issue_id = f.issue_id
    WHERE i.member_id = ?
";
$stmt = $conn->prepare($total_fines_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$fines_data = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Details - <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .stat-card {
            height: 100%;
            min-height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border-radius: 10px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0.5rem 0;
        }
        
        .stat-card p {
            font-size: 0.95rem;
            margin: 0;
            opacity: 0.9;
        }
        
        @media (max-width: 767px) {
            .stat-card {
                min-height: 120px;
                margin-bottom: 1rem;
            }
            
            .stat-card i {
                font-size: 2rem;
            }
            
            .stat-card h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="members.php">Members</a></li>
            <li class="breadcrumb-item active">Member Details</li>
        </ol>
    </nav>

    <div class="card mb-4 shadow">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-person-circle"></i> Member Information</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Member ID:</th>
                            <td><span class="badge bg-secondary">#<?= $member['member_id'] ?></span></td>
                        </tr>
                        <tr>
                            <th>Name:</th>
                            <td><strong><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Username:</th>
                            <td><?= htmlspecialchars($member['username']) ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td><?= htmlspecialchars($member['email']) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Phone:</th>
                            <td><?= htmlspecialchars($member['phone']) ?></td>
                        </tr>
                        <tr>
                            <th>Address:</th>
                            <td><?= htmlspecialchars($member['address']) ?></td>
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
            <div class="mt-3">
                <a href="edit_member.php?id=<?= $member_id ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit Member
                </a>
                <a href="../issues/issue_book.php?member_id=<?= $member_id ?>" class="btn btn-primary">
                    <i class="bi bi-journal-arrow-up"></i> Issue Book
                </a>
                <a href="members.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Members
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card text-white bg-info stat-card">
                <div class="card-body text-center">
                    <i class="bi bi-book-fill"></i>
                    <h3><?= $stats['total_borrowed'] ?></h3>
                    <p>Total Borrowed</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card text-white bg-primary stat-card">
                <div class="card-body text-center">
                    <i class="bi bi-journal-check"></i>
                    <h3><?= $stats['currently_borrowed'] ?></h3>
                    <p>Currently Borrowed</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card text-white bg-success stat-card">
                <div class="card-body text-center">
                    <i class="bi bi-arrow-return-left"></i>
                    <h3><?= $stats['returned_books'] ?></h3>
                    <p>Returned Books</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card text-white bg-danger stat-card">
                <div class="card-body text-center">
                    <i class="bi bi-cash-coin"></i>
                    <h3>$<?= number_format($fines_data['pending_fines'], 2) ?></h3>
                    <p>Pending Fines</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-book"></i> Borrowing History</h5>
        </div>
        <div class="card-body">
            <?php if ($issues->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Issue ID</th>
                                <th>Book Title</th>
                                <th>ISBN</th>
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
                                $status_class = $issue['return_date'] ? 'success' : ($is_overdue ? 'danger' : 'primary');
                                $status_text = $issue['return_date'] ? 'Returned' : ($is_overdue ? 'Overdue' : 'Issued');
                            ?>
                            <tr>
                                <td><span class="badge bg-secondary">#<?= $issue['issue_id'] ?></span></td>
                                <td><strong><?= htmlspecialchars($issue['title']) ?></strong></td>
                                <td><code><?= htmlspecialchars($issue['isbn']) ?></code></td>
                                <td><?= date('M d, Y', strtotime($issue['issue_date'])) ?></td>
                                <td>
                                    <?= date('M d, Y', strtotime($issue['due_date'])) ?>
                                    <?php if ($is_overdue): ?>
                                        <br><small class="text-danger">(<?= $issue['days_overdue'] ?> days overdue)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($issue['return_date']): ?>
                                        <?= date('M d, Y', strtotime($issue['return_date'])) ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not returned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $status_class ?>"><?= $status_text ?></span>
                                </td>
                                <td>
                                    <?php if ($issue['fine_amount'] > 0): ?>
                                        <span class="badge bg-<?= $issue['is_paid'] == 1 ? 'success' : 'danger' ?>">
                                            $<?= number_format($issue['fine_amount'], 2) ?>
                                            <?php if ($issue['is_paid'] == 1): ?>
                                                <i class="bi bi-check-circle"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-success">$0.00</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$issue['return_date']): ?>
                                        <a href="../issues/return_book.php?issue_id=<?= $issue['issue_id'] ?>" 
                                           class="btn btn-sm btn-success">
                                            <i class="bi bi-arrow-return-left"></i> Return
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($issue['fine_amount'] > 0 && $issue['is_paid'] == 0): ?>
                                        <a href="../fines/pay_fine.php?fine_id=<?= $issue['fine_id'] ?>"
                                           class="btn btn-sm btn-warning">
                                            <i class="bi bi-cash"></i> Pay Fine
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3 text-muted">No borrowing history found.</h5>
                    <a href="../issues/issue_book.php?member_id=<?= $member_id ?>" class="btn btn-primary mt-2">
                        <i class="bi bi-plus-circle"></i> Issue First Book
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($fines_data['total_fines'] > 0): ?>
    <div class="card shadow">
        <div class="card-header bg-warning">
            <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Fine Summary</h5>
        </div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-4">
                    <h4 class="text-primary">$<?= number_format($fines_data['total_fines'], 2) ?></h4>
                    <p class="text-muted">Total Fines</p>
                </div>
                <div class="col-md-4">
                    <h4 class="text-danger">$<?= number_format($fines_data['pending_fines'], 2) ?></h4>
                    <p class="text-muted">Pending Fines</p>
                </div>
                <div class="col-md-4">
                    <h4 class="text-success">$<?= number_format($fines_data['paid_fines'], 2) ?></h4>
                    <p class="text-muted">Paid Fines</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>