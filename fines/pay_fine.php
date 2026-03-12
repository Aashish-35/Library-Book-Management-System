<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

$error = "";
$success = "";

if (!isset($_GET['fine_id'])) {
    header("Location: fines.php");
    exit();
}

$fine_id = $_GET['fine_id'];

$stmt = $conn->prepare("
    SELECT f.*,
           i.member_id,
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
    WHERE f.fine_id = ?
");
$stmt->bind_param("i", $fine_id);
$stmt->execute();
$fine = $stmt->get_result()->fetch_assoc();

if (!$fine) {
    header("Location: fines.php");
    exit();
}

if ($fine['is_paid'] == 1) {
    header("Location: fines.php?error=already_paid");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $payment_method = $_POST["payment_method"];
    $notes = trim($_POST["notes"]);
    
    if (empty($payment_method)) {
        $error = "Payment method is required.";
    } else {
        $stmt = $conn->prepare("UPDATE fine SET is_paid = 1 WHERE fine_id = ?");
        $stmt->bind_param("i", $fine_id);
        
        if ($stmt->execute()) {
            header("Location: fines.php?paid=1");
            exit();
        } else {
            $error = "Failed to record payment. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Fine - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .fine-amount-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 30px;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .payment-option {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #e0e0e0;
        }
        .payment-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .payment-option.selected {
            border-color: #667eea;
            background-color: #f0f4ff;
        }
    </style>
</head>
<body>

<?php include("../includes/header.php"); ?>

<div class="container mt-4 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="fines.php">Fines</a></li>
            <li class="breadcrumb-item active">Pay Fine</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card shadow-lg">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="bi bi-cash-coin"></i> Pay Fine
                    </h4>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <strong>Error!</strong> <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="fine-amount-display text-center mb-4">
                        <h6 class="text-uppercase mb-3">Total Fine Amount</h6>
                        <h1 class="display-2 mb-0">
                            <i class="bi bi-currency-dollar"></i><?= number_format($fine['amount'], 2) ?>
                        </h1>
                    </div>

                    <div class="card mb-4 border-warning">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Fine Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <th width="40%"><i class="bi bi-hash"></i> Fine ID:</th>
                                            <td><span class="badge bg-secondary">#<?= $fine['fine_id'] ?></span></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-person"></i> Member:</th>
                                            <td><strong><?= htmlspecialchars($fine['member_name']) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-envelope"></i> Email:</th>
                                            <td><?= htmlspecialchars($fine['member_email']) ?></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-telephone"></i> Phone:</th>
                                            <td><?= htmlspecialchars($fine['member_phone']) ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <th width="40%"><i class="bi bi-book"></i> Book:</th>
                                            <td><strong><?= htmlspecialchars($fine['book_title']) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-upc"></i> ISBN:</th>
                                            <td><code><?= htmlspecialchars($fine['isbn']) ?></code></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-calendar-check"></i> Due Date:</th>
                                            <td><?= date('M d, Y', strtotime($fine['due_date'])) ?></td>
                                        </tr>
                                        <tr>
                                            <th><i class="bi bi-calendar-x"></i> Return Date:</th>
                                            <td>
                                                <?php if ($fine['return_date']): ?>
                                                    <?= date('M d, Y', strtotime($fine['return_date'])) ?>
                                                <?php else: ?>
                                                    <span class="text-danger">Not Yet Returned</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <?php 
                            $return_date = $fine['return_date'] ? $fine['return_date'] : date('Y-m-d');
                            $due_date = $fine['due_date'];
                            $days_overdue = max(0, (strtotime($return_date) - strtotime($due_date)) / (60 * 60 * 24));
                            ?>
                            
                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>Overdue Information:</strong> 
                                This book was <strong><?= (int)$days_overdue ?> day(s)</strong> overdue.
                                <br>
                                <small>Fine Rate: $1.00 per day × <?= (int)$days_overdue ?> days = $<?= number_format($fine['amount'], 2) ?></small>
                            </div>
                        </div>
                    </div>

                    <form method="POST" id="paymentForm">
                        <div class="mb-4">
                            <label class="form-label fw-bold fs-5">
                                <i class="bi bi-credit-card"></i> Select Payment Method *
                            </label>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card payment-option" onclick="selectPayment('cash', this)">
                                        <div class="card-body text-center">
                                            <i class="bi bi-cash-stack text-success" style="font-size: 3rem;"></i>
                                            <h5 class="mt-2">Cash</h5>
                                            <p class="text-muted mb-0">Pay with cash</p>
                                            <input type="radio" name="payment_method" value="cash" style="display:none;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card payment-option" onclick="selectPayment('credit_card', this)">
                                        <div class="card-body text-center">
                                            <i class="bi bi-credit-card text-primary" style="font-size: 3rem;"></i>
                                            <h5 class="mt-2">Credit Card</h5>
                                            <p class="text-muted mb-0">Visa, Mastercard</p>
                                            <input type="radio" name="payment_method" value="credit_card" style="display:none;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card payment-option" onclick="selectPayment('debit_card', this)">
                                        <div class="card-body text-center">
                                            <i class="bi bi-credit-card-2-front text-info" style="font-size: 3rem;"></i>
                                            <h5 class="mt-2">Debit Card</h5>
                                            <p class="text-muted mb-0">Bank debit card</p>
                                            <input type="radio" name="payment_method" value="debit_card" style="display:none;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card payment-option" onclick="selectPayment('bank_transfer', this)">
                                        <div class="card-body text-center">
                                            <i class="bi bi-bank text-warning" style="font-size: 3rem;"></i>
                                            <h5 class="mt-2">Bank Transfer</h5>
                                            <p class="text-muted mb-0">Direct transfer</p>
                                            <input type="radio" name="payment_method" value="bank_transfer" style="display:none;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="card payment-option" onclick="selectPayment('mobile_payment', this)">
                                        <div class="card-body text-center">
                                            <i class="bi bi-phone text-danger" style="font-size: 3rem;"></i>
                                            <h5 class="mt-2">Mobile Payment</h5>
                                            <p class="text-muted mb-0">Apple Pay, Google Pay, etc.</p>
                                            <input type="radio" name="payment_method" value="mobile_payment" style="display:none;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <input type="hidden" name="selected_payment" id="selected_payment" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-journal-text"></i> Payment Notes (Optional)
                            </label>
                            <textarea name="notes"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Add any additional notes about this payment (e.g., receipt number, transaction ID, etc.)"></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> <strong>Important Notice:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Once payment is confirmed, this fine will be marked as <strong>PAID</strong></li>
                                <li>This action cannot be undone</li>
                                <li>A receipt will be generated for your records</li>
                                <li>The member will be notified of the payment</li>
                            </ul>
                        </div>

                        <div class="d-flex gap-2 justify-content-between pt-4 border-top">
                            <button type="submit" class="btn btn-success btn-lg" id="confirmBtn" disabled>
                                <i class="bi bi-check-circle"></i> Confirm Payment of $<?= number_format($fine['amount'], 2) ?>
                            </button>
                            <a href="fines.php" class="btn btn-secondary btn-lg">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">Additional Actions</h6>
                    <div class="d-flex gap-2">
                        <a href="../members/view_member.php?id=<?= $fine['member_id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-person"></i> View Member Profile
                        </a>
                        <a href="fines.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to All Fines
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let selectedPaymentMethod = null;

function selectPayment(method, element) {
    document.querySelectorAll('.payment-option').forEach(option => {
        option.classList.remove('selected');
    });
    
    element.classList.add('selected');
    
    element.querySelector('input[type="radio"]').checked = true;
    
    document.getElementById('selected_payment').value = method;
    selectedPaymentMethod = method;
    
    document.getElementById('confirmBtn').disabled = false;
}

document.getElementById('paymentForm').addEventListener('submit', function(e) {
    if (!selectedPaymentMethod) {
        e.preventDefault();
        alert('Please select a payment method!');
        return false;
    }
    
    const amount = <?= $fine['amount'] ?>;
    const method = selectedPaymentMethod.replace('_', ' ').toUpperCase();
    
    if (!confirm(`Confirm payment of $${amount.toFixed(2)} via ${method}?\n\nThis action cannot be undone.`)) {
        e.preventDefault();
        return false;
    }
});

window.addEventListener('beforeunload', function (e) {
    if (selectedPaymentMethod && !document.getElementById('paymentForm').submitted) {
        e.preventDefault();
        e.returnValue = '';
    }
});

document.getElementById('paymentForm').addEventListener('submit', function() {
    this.submitted = true;
});
</script>
</body>
</html>