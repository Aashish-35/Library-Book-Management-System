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
    header("Location: issues.php");
    exit();
}

$issue_id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT i.*, b.title as book_title, b.isbn,
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           m.email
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

$books = $conn->query("SELECT book_id, title, isbn FROM book ORDER BY title");
$members = $conn->query("SELECT member_id, first_name, last_name, email FROM members WHERE status = 1 ORDER BY first_name");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $book_id = $_POST["book_id"];
    $member_id = $_POST["member_id"];
    $issue_date = $_POST["issue_date"];
    $due_date = $_POST["due_date"];
    $return_date = !empty($_POST["return_date"]) ? $_POST["return_date"] : null;

    if (empty($book_id) || empty($member_id) || empty($issue_date) || empty($due_date)) {
        $error = "Book, member, issue date, and due date are required.";
    } elseif (strtotime($due_date) <= strtotime($issue_date)) {
        $error = "Due date must be after issue date.";
    } elseif ($return_date && strtotime($return_date) < strtotime($issue_date)) {
        $error = "Return date cannot be before issue date.";
    } else {
        $stmt = $conn->prepare("UPDATE issue SET book_id=?, member_id=?, issue_date=?, due_date=?, return_date=? WHERE issue_id=?");
        $stmt->bind_param("iisssi", $book_id, $member_id, $issue_date, $due_date, $return_date, $issue_id);
        
        if ($stmt->execute()) {
            $success = "Issue updated successfully!";
            $stmt = $conn->prepare("
                SELECT i.*, b.title as book_title, b.isbn,
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.email
                FROM issue i
                JOIN book b ON i.book_id = b.book_id
                JOIN members m ON i.member_id = m.member_id
                WHERE i.issue_id = ?
            ");
            $stmt->bind_param("i", $issue_id);
            $stmt->execute();
            $issue = $stmt->get_result()->fetch_assoc();
            
            $books = $conn->query("SELECT book_id, title, isbn FROM book ORDER BY title");
            $members = $conn->query("SELECT member_id, first_name, last_name, email FROM members WHERE status = 'active' ORDER BY first_name");
        } else {
            $error = "Failed to update issue.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Issue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="issues.php">Book Issues</a></li>
            <li class="breadcrumb-item active">Edit Issue</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-10 offset-md-1">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Book Issue</h4>
                </div>
                <div class="card-body p-4">
                    <div class="info-box">
                        <strong><i class="bi bi-info-circle"></i> Current Issue Information</strong><br>
                        <small class="text-muted">
                            Issue ID: <strong>#<?= $issue['issue_id'] ?></strong> | 
                            Current Book: <strong><?= htmlspecialchars($issue['book_title']) ?></strong> |
                            Member: <strong><?= htmlspecialchars($issue['member_name']) ?></strong>
                        </small>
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
                                <label class="form-label fw-bold">Select Book *</label>
                                <select name="book_id" class="form-select form-select-lg" required>
                                    <option value="">-- Choose Book --</option>
                                    <?php while($book = $books->fetch_assoc()): ?>
                                        <option value="<?= $book['book_id'] ?>" 
                                                <?= $book['book_id'] == $issue['book_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($book['title']) ?> (<?= htmlspecialchars($book['isbn']) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold">Select Member *</label>
                                <select name="member_id" class="form-select form-select-lg" required>
                                    <option value="">-- Choose Member --</option>
                                    <?php while($member = $members->fetch_assoc()): ?>
                                        <option value="<?= $member['member_id'] ?>"
                                                <?= $member['member_id'] == $issue['member_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <label class="form-label fw-bold">Issue Date *</label>
                                <input type="date" name="issue_date" class="form-control form-control-lg"
                                       value="<?= $issue['issue_date'] ?>" required>
                            </div>

                            <div class="col-md-4 mb-4">
                                <label class="form-label fw-bold">Due Date *</label>
                                <input type="date" name="due_date" class="form-control form-control-lg" 
                                       value="<?= $issue['due_date'] ?>" required>
                            </div>

                            <div class="col-md-4 mb-4">
                                <label class="form-label fw-bold">Return Date</label>
                                <input type="date" name="return_date" class="form-control form-control-lg" 
                                       value="<?= $issue['return_date'] ?? '' ?>">
                                <small class="text-muted">Leave empty if not returned</small>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> <strong>Note:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Ensure dates are correct before updating</li>
                                <li>If return date is set, the book will be marked as returned</li>
                                <li>Fines will be recalculated if dates change</li>
                            </ul>
                        </div>

                        <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                            <div>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> Update Issue
                                </button>
                                <button type="reset" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </button>
                            </div>
                            <a href="issues.php" class="btn btn-outline-secondary btn-lg">
                                <i class="bi bi-arrow-left"></i> Back to Issues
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
document.querySelector('form').addEventListener('submit', function(e) {
    const issueDate = new Date(document.querySelector('input[name="issue_date"]').value);
    const dueDate = new Date(document.querySelector('input[name="due_date"]').value);
    const returnDate = document.querySelector('input[name="return_date"]').value;
    
    if (dueDate <= issueDate) {
        e.preventDefault();
        alert('Due date must be after issue date!');
        return false;
    }
    
    if (returnDate) {
        const returnDateObj = new Date(returnDate);
        if (returnDateObj < issueDate) {
            e.preventDefault();
            alert('Return date cannot be before issue date!');
            return false;
        }
    }
});
</script>
</body>
</html>