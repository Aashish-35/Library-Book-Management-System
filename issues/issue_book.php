<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

$selected_member_id = isset($_GET['member_id']) ? $_GET['member_id'] : '';
$members = $conn->query("SELECT member_id, first_name, last_name, username, email FROM members WHERE status = 1 ORDER BY first_name");
$books = $conn->query("SELECT book_id, title, isbn, total_copies FROM book ORDER BY title");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $book_id = $_POST["book_id"];
    $member_id = $_POST["member_id"];
    $issue_date = $_POST["issue_date"];
    $due_date = $_POST["due_date"];
    
    if (empty($book_id) || empty($member_id) || empty($issue_date) || empty($due_date)) {
        $error = "All fields are required.";
    } elseif (strtotime($due_date) <= strtotime($issue_date)) {
        $error = "Due date must be after issue date.";
    } else {
        $check_query = "
            SELECT b.total_copies,
                   COUNT(i.issue_id) as issued_copies
            FROM book b
            LEFT JOIN issue i ON b.book_id = i.book_id AND i.return_date IS NULL
            WHERE b.book_id = ?
            GROUP BY b.book_id
        ";
        $stmt = $conn->prepare($check_query);
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result && $result['issued_copies'] >= $result['total_copies']) {
            $error = "This book is not available. All copies are currently issued.";
        } else {
            $stmt = $conn->prepare("INSERT INTO issue (book_id, member_id, issue_date, due_date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiss", $book_id, $member_id, $issue_date, $due_date);
            
            if ($stmt->execute()) {
                $success = "Book issued successfully!";
                header("Location: issues.php?issued=1");
                exit();
            } else {
                $error = "Failed to issue book. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Book</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .book-availability {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85rem;
            margin-top: 5px;
        }
        .available {
            background-color: #d4edda;
            color: #155724;
        }
        .unavailable {
            background-color: #f8d7da;
            color: #721c24;
        }
        .select2-custom {
            width: 100% !important;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container-fluid">
    <div class="row">
        <?php include("../includes/sidebar.php"); ?>

        <main class="col-md-10 ms-sm-auto px-md-4 main-content">
            <nav aria-label="breadcrumb" class="pt-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="issues.php">Book Issues</a></li>
                    <li class="breadcrumb-item active">Issue Book</li>
                </ol>
            </nav>

            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="bi bi-journal-arrow-up"></i> Issue New Book</h4>
                        </div>
                        <div class="card-body p-4">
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

                            <form method="POST" id="issueForm">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-person"></i> Select Member *
                                    </label>
                                    <select name="member_id" class="form-select form-select-lg" required id="memberSelect">
                                        <option value="">-- Choose Member --</option>
                                        <?php while($member = $members->fetch_assoc()): ?>
                                            <option value="<?= $member['member_id'] ?>"
                                                    <?= $selected_member_id == $member['member_id'] ? 'selected' : '' ?>
                                                    data-email="<?= htmlspecialchars($member['email']) ?>">
                                                <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?>
                                                (<?= htmlspecialchars($member['username']) ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <small class="text-muted" id="memberEmail"></small>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-book"></i> Select Book *
                                    </label>
                                    <select name="book_id" class="form-select form-select-lg" required id="bookSelect">
                                        <option value="">-- Choose Book --</option>
                                        <?php while($book = $books->fetch_assoc()): ?>
                                            <option value="<?= $book['book_id'] ?>"
                                                    data-isbn="<?= htmlspecialchars($book['isbn']) ?>"
                                                    data-copies="<?= $book['total_copies'] ?>">
                                                <?= htmlspecialchars($book['title']) ?>
                                                (<?= $book['total_copies'] ?> copies)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <small class="text-muted" id="bookInfo"></small>
                                    <div id="bookAvailability"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-calendar-check"></i> Issue Date *
                                        </label>
                                        <input type="date"
                                               name="issue_date" 
                                               class="form-control form-control-lg" 
                                               value="<?= date('Y-m-d') ?>" 
                                               required 
                                               max="<?= date('Y-m-d') ?>"
                                               id="issueDate">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label fw-bold">
                                            <i class="bi bi-calendar-x"></i> Due Date *
                                        </label>
                                        <input type="date" 
                                               name="due_date" 
                                               class="form-control form-control-lg" 
                                               value="<?= date('Y-m-d', strtotime('+14 days')) ?>"
                                               required
                                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                               id="dueDate">
                                        <small class="text-muted">Default: 14 days from issue date</small>
                                    </div>
                                </div>

                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> <strong>Note:</strong> 
                                    <ul class="mb-0 mt-2">
                                        <li>Standard borrowing period is 14 days</li>
                                        <li>Late returns will incur fines at $1.00 per day</li>
                                        <li>Ensure the member has no outstanding fines</li>
                                        <li>Check book availability before issuing</li>
                                    </ul>
                                </div>

                                <div class="d-flex gap-2 justify-content-between pt-3 border-top">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Issue Book
                                    </button>
                                    <a href="issues.php" class="btn btn-secondary btn-lg">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h6 class="card-title"><i class="bi bi-graph-up"></i> Quick Stats</h6>
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <?php
                                    $total_active_issues = $conn->query("SELECT COUNT(*) as count FROM issue WHERE return_date IS NULL")->fetch_assoc()['count'];
                                    ?>
                                    <h4 class="text-primary"><?= $total_active_issues ?></h4>
                                    <small class="text-muted">Currently Issued</small>
                                </div>
                                <div class="col-md-4">
                                    <?php 
                                    $total_overdue = $conn->query("SELECT COUNT(*) as count FROM issue WHERE return_date IS NULL AND CURDATE() > due_date")->fetch_assoc()['count'];
                                    ?>
                                    <h4 class="text-danger"><?= $total_overdue ?></h4>
                                    <small class="text-muted">Overdue Books</small>
                                </div>
                                <div class="col-md-4">
                                    <?php
                                    $available_books = $conn->query("SELECT COUNT(*) as count FROM book")->fetch_assoc()['count'];
                                    ?>
                                    <h4 class="text-success"><?= $available_books ?></h4>
                                    <small class="text-muted">Total Books</small>
                                </div>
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
document.getElementById('memberSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const email = selectedOption.getAttribute('data-email');
    document.getElementById('memberEmail').textContent = email ? 'Email: ' + email : '';
});

document.getElementById('bookSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const isbn = selectedOption.getAttribute('data-isbn');
    const bookId = this.value;
    
    document.getElementById('bookInfo').textContent = isbn ? 'ISBN: ' + isbn : '';
    
    if (bookId) {
        checkBookAvailability(bookId);
    } else {
        document.getElementById('bookAvailability').innerHTML = '';
    }
});

function checkBookAvailability(bookId) {
    fetch('check_availability.php?book_id=' + bookId)
        .then(response => response.json())
        .then(data => {
            const availabilityDiv = document.getElementById('bookAvailability');
            if (data.available > 0) {
                availabilityDiv.innerHTML = `
                    <span class="book-availability available">
                        <i class="bi bi-check-circle"></i> Available: ${data.available} of ${data.total} copies
                    </span>
                `;
            } else {
                availabilityDiv.innerHTML = `
                    <span class="book-availability unavailable">
                        <i class="bi bi-x-circle"></i> Not Available (${data.issued} of ${data.total} copies issued)
                    </span>
                `;
            }
        })
        .catch(error => {
            console.error('Error checking availability:', error);
        });
}

document.getElementById('issueDate').addEventListener('change', function() {
    const issueDate = new Date(this.value);
    issueDate.setDate(issueDate.getDate() + 14); // Add 14 days
    
    const year = issueDate.getFullYear();
    const month = String(issueDate.getMonth() + 1).padStart(2, '0');
    const day = String(issueDate.getDate()).padStart(2, '0');
    
    document.getElementById('dueDate').value = `${year}-${month}-${day}`;
});

window.addEventListener('load', function() {
    document.getElementById('memberSelect').dispatchEvent(new Event('change'));
});

document.getElementById('issueForm').addEventListener('submit', function(e) {
    const issueDate = new Date(document.getElementById('issueDate').value);
    const dueDate = new Date(document.getElementById('dueDate').value);
    
    if (dueDate <= issueDate) {
        e.preventDefault();
        alert('Due date must be after issue date!');
        return false;
    }
    
    const memberSelect = document.getElementById('memberSelect');
    const bookSelect = document.getElementById('bookSelect');
    
    if (!memberSelect.value || !bookSelect.value) {
        e.preventDefault();
        alert('Please select both member and book!');
        return false;
    }
});
</script>
</body>
</html>