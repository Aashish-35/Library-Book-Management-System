<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

if (!isset($_GET['issue_id'])) {
    header("Location: issues.php");
    exit();
}

$issue_id = $_GET['issue_id'];

$stmt = $conn->prepare("
    SELECT i.*, b.title, b.isbn,
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           m.email,
           DATEDIFF(CURDATE(), i.due_date) as days_overdue
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    WHERE i.issue_id = ?
");
$stmt->bind_param("i", $issue_id);
$stmt->execute();
$issue = $stmt->get_result()->fetch_assoc();

if (!$issue) {
    header("Location: issues.php");
    exit();
}

if ($issue['return_date']) {
    header("Location: issues.php?error=already_returned");
    exit();
}

$fine_amount = 0;
$fine_per_day = 1.00;
if ($issue['days_overdue'] > 0) {
    $fine_amount = $issue['days_overdue'] * $fine_per_day;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $return_date = $_POST["return_date"];
    $notes = trim($_POST["notes"]);
    
    if (empty($return_date)) {
        $error = "Return date is required.";
    } elseif (strtotime($return_date) < strtotime($issue['issue_date'])) {
        $error = "Return date cannot be before issue date.";
    } else {
        $conn->begin_transaction();
        
        try {
            $stmt = $conn->prepare("UPDATE issue SET return_date = ? WHERE issue_id = ?");
            $stmt->bind_param("si", $return_date, $issue_id);
            $stmt->execute();
            
            if ($fine_amount > 0) {
                $stmt = $conn->prepare("INSERT INTO fine (issue_id, amount, paid_status) VALUES (?, ?, 'unpaid')");
                $stmt->bind_param("id", $issue_id, $fine_amount);
                $stmt->execute();
            }
            
            $conn->commit();
            header("Location: issues.php?returned=1");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to return book. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Book</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="issues.php">Book Issues</a></li>
            <li class="breadcrumb-item active">Return Book</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="bi bi-arrow-return-left"></i> Return Book</h4>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="card mb-4 bg-light">
                        <div class="card-body">
                            <h5 class="card-title">Issue Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Issue ID:</strong> #<?= $issue['issue_id'] ?></p>
                                    <p><strong>Book:</strong> <?= htmlspecialchars($issue['title']) ?></p>
                                    <p><strong>ISBN:</strong> <code><?= htmlspecialchars($issue['isbn']) ?></code></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Member:</strong> <?= htmlspecialchars($issue['member_name']) ?></p>
                                    <p><strong>Issue Date:</strong> <?= date('M d, Y', strtotime($issue['issue_date'])) ?></p>
                                    <p><strong>Due Date:</strong> <?= date('M d, Y', strtotime($issue['due_date'])) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($issue['days_overdue'] > 0): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> <strong>Overdue!</strong><br>
                            This book is <strong><?= $issue['days_overdue'] ?> day(s)</strong> overdue.<br>
                            Fine: <strong>$<?= number_format($fine_amount, 2) ?></strong> 
                            (<?= $issue['days_overdue'] ?> days × $<?= number_format($fine_per_day, 2) ?> per day)
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> This book is being returned on time. No fine applicable.
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Return Date *</label>
                            <input type="date" name="return_date" class="form-control form-control-lg" 
                                   value="<?= date('Y-m-d') ?>" 
                                   min="<?= $issue['issue_date'] ?>" 
                                   max="<?= date('Y-m-d') ?>"
                                   required>
                            <small class="text-muted">Return date must be between issue date and today</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Notes (Optional)</label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Any additional notes about the book condition or return..."></textarea>
                        </div>

                        <?php if ($fine_amount > 0): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> <strong>Important:</strong> 
                                A fine of <strong>$<?= number_format($fine_amount, 2) ?></strong> will be 
                                automatically added to the member's account. The member needs to pay this fine.
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-check-circle"></i> Confirm Return
                                <?php if ($fine_amount > 0): ?>
                                    (with Fine: $<?= number_format($fine_amount, 2) ?>)
                                <?php endif; ?>
                            </button>
                            <a href="issues.php" class="btn btn-secondary btn-lg">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelector('input[name="return_date"]').addEventListener('change', function() {
    const issueDate = new Date('<?= $issue['issue_date'] ?>');
    const dueDate = new Date('<?= $issue['due_date'] ?>');
    const returnDate = new Date(this.value);
    
    if (returnDate > dueDate) {
        const diffTime = Math.abs(returnDate - dueDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        const fine = diffDays * <?= $fine_per_day ?>;
        
        console.log('Days overdue:', diffDays, 'Fine:', fine);
    }
});
</script>
</body>
</html>