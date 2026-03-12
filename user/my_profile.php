<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

$stmt = $conn->prepare("SELECT * FROM members WHERE email = ? OR username = ?");
$stmt->bind_param("ss", $_SESSION["username"], $_SESSION["username"]);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    header("Location: index.php");
    exit();
}

$member_id = $member['member_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);

    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required.";
    } else {
        $stmt = $conn->prepare("UPDATE members SET first_name=?, last_name=?, email=?, phone=?, address=? WHERE member_id=?");
        $stmt->bind_param("sssssi", $first_name, $last_name, $email, $phone, $address, $member_id);
        
        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            $stmt = $conn->prepare("SELECT * FROM members WHERE member_id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $member = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Failed to update profile.";
        }
    }
}

$stats_query = "
    SELECT
        COUNT(*) as total_borrowed,
        SUM(CASE WHEN return_date IS NULL THEN 1 ELSE 0 END) as currently_borrowed,
        SUM(CASE WHEN return_date IS NOT NULL THEN 1 ELSE 0 END) as returned_books
    FROM issue
    WHERE member_id = ?
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

$fines_query = "
    SELECT COALESCE(SUM(amount), 0) as pending_fines
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    WHERE i.member_id = ? AND f.is_paid = 0
";
$stmt = $conn->prepare($fines_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$pending_fines = $stmt->get_result()->fetch_assoc()['pending_fines'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stat-box {
            border-left: 4px solid #667eea;
            padding: 15px;
            background: #f8f9fa;
            margin-bottom: 10px;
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
                <h1 class="h2"><i class="bi bi-person"></i> My Profile</h1>
            </div>

            <div class="profile-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2><i class="bi bi-person-circle"></i> <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></h2>
                        <p class="mb-0">
                            <i class="bi bi-envelope"></i> <?= htmlspecialchars($member['email']) ?> |
                            <i class="bi bi-phone"></i> <?= htmlspecialchars($member['phone']) ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <h3 class="mb-1">Member #<?= $member['member_id'] ?></h3>
                        <p class="mb-0">
                            <?php if ($member['status'] == 1): ?>
                                <span class="badge bg-success fs-6">Active Member</span>
                            <?php else: ?>
                                <span class="badge bg-secondary fs-6">Inactive</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Personal Information</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <i class="bi bi-exclamation-triangle"></i> <strong>Error!</strong> <?= $error ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success alert-dismissible fade show">
                                    <i class="bi bi-check-circle"></i> <strong>Success!</strong> <?= $success ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-person"></i> First Name *
                                        </label>
                                        <input type="text" name="first_name" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($member['first_name']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-person"></i> Last Name *
                                        </label>
                                        <input type="text" name="last_name" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($member['last_name']) ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-envelope"></i> Email Address *
                                        </label>
                                        <input type="email" name="email" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($member['email']) ?>" required>
                                        <small class="text-muted">Used for library notifications</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-phone"></i> Phone Number
                                        </label>
                                        <input type="tel" name="phone" class="form-control form-control-lg" 
                                               value="<?= htmlspecialchars($member['phone']) ?>"
                                               placeholder="+1 (555) 123-4567">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-person-badge"></i> Username (Read-only)
                                    </label>
                                    <input type="text" class="form-control form-control-lg bg-light" 
                                           value="<?= htmlspecialchars($member['username']) ?>" readonly>
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i> Contact administrator to change username
                                    </small>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-geo-alt"></i> Address
                                    </label>
                                    <textarea name="address" class="form-control" rows="3" 
                                              placeholder="Enter your full address"><?= htmlspecialchars($member['address']) ?></textarea>
                                </div>

                                <div class="d-flex gap-2 pt-3 border-top">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-save"></i> Update Profile
                                    </button>
                                    <button type="reset" class="btn btn-secondary btn-lg">
                                        <i class="bi bi-arrow-counterclockwise"></i> Reset Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card shadow mt-3">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activity</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $recent_activity = $conn->prepare("
                                SELECT i.*, b.title, b.isbn
                                FROM issue i
                                JOIN book b ON i.book_id = b.book_id
                                WHERE i.member_id = ?
                                ORDER BY i.issue_date DESC
                                LIMIT 5
                            ");
                            $recent_activity->bind_param("i", $member_id);
                            $recent_activity->execute();
                            $activities = $recent_activity->get_result();
                            ?>

                            <?php if ($activities->num_rows > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php while($activity = $activities->fetch_assoc()): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($activity['title']) ?></h6>
                                                <small class="text-muted">
                                                    Issued: <?= date('M d, Y', strtotime($activity['issue_date'])) ?>
                                                </small>
                                            </div>
                                            <?php if ($activity['return_date']): ?>
                                                <span class="badge bg-success">Returned</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Borrowed</span>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                    <?php endwhile; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted text-center mb-0">No recent activity</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow mb-3">
                        <div class="card-header bg-dark text-white">
                            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Account Details</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless table-sm mb-0">
                                <tr>
                                    <th width="50%">Member ID:</th>
                                    <td><span class="badge bg-secondary">#<?= $member['member_id'] ?></span></td>
                                </tr>
                                <tr>
                                    <th>Member Since:</th>
                                    <td><?= date('M d, Y', strtotime($member['membership_date'])) ?></td>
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
                                <tr>
                                    <th>Account Age:</th>
                                    <td>
                                        <?php
                                        $member_since = new DateTime($member['membership_date']);
                                        $now = new DateTime();
                                        $diff = $now->diff($member_since);
                                        echo $diff->y . ' years, ' . $diff->m . ' months';
                                        ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="card shadow mb-3">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="bi bi-graph-up"></i> My Statistics</h6>
                        </div>
                        <div class="card-body">
                            <div class="stat-box">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><i class="bi bi-book"></i> Total Borrowed</span>
                                    <strong class="fs-4 text-primary"><?= $stats['total_borrowed'] ?></strong>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-info" style="width: 100%"></div>
                                </div>
                            </div>

                            <div class="stat-box">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><i class="bi bi-journal-check"></i> Currently Borrowed</span>
                                    <strong class="fs-4 text-primary"><?= $stats['currently_borrowed'] ?></strong>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-primary" 
                                         style="width: <?= $stats['total_borrowed'] > 0 ? ($stats['currently_borrowed'] / $stats['total_borrowed'] * 100) : 0 ?>%"></div>
                                </div>
                            </div>

                            <div class="stat-box">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><i class="bi bi-check-circle"></i> Books Returned</span>
                                    <strong class="fs-4 text-success"><?= $stats['returned_books'] ?></strong>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?= $stats['total_borrowed'] > 0 ? ($stats['returned_books'] / $stats['total_borrowed'] * 100) : 0 ?>%"></div>
                                </div>
                            </div>

                            <?php if ($pending_fines > 0): ?>
                            <div class="alert alert-warning mt-3 mb-0">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>Pending Fines:</strong> $<?= number_format($pending_fines, 2) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card shadow">
                        <div class="card-header bg-warning">
                            <h6 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="my_books.php" class="btn btn-primary">
                                    <i class="bi bi-book"></i> View My Books
                                </a>
                                <a href="my_history.php" class="btn btn-info">
                                    <i class="bi bi-clock-history"></i> Borrowing History
                                </a>
                                <a href="my_fines.php" class="btn btn-warning">
                                    <i class="bi bi-cash-coin"></i> View Fines
                                </a>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="bi bi-speedometer2"></i> Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(successAlert);
            bsAlert.close();
        }, 5000);
    }
});

document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
    if (!confirm('Are you sure you want to reset all changes? Your unsaved changes will be lost.')) {
        e.preventDefault();
    }
});

document.querySelector('form').addEventListener('submit', function(e) {
    const firstName = document.querySelector('input[name="first_name"]').value.trim();
    const lastName = document.querySelector('input[name="last_name"]').value.trim();
    const email = document.querySelector('input[name="email"]').value.trim();
    
    if (!firstName || !lastName || !email) {
        e.preventDefault();
        alert('First name, last name, and email are required fields!');
        return false;
    }
    
    if (!confirm('Are you sure you want to update your profile?')) {
        e.preventDefault();
        return false;
    }
});
</script>
</body>
</html>