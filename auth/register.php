<?php
session_start();

if (isset($_SESSION["username"])) {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

include('../config/db_config.php');

$first_name = $last_name = $username = $email = $phone = "";
$userPassword = $confirmPassword = "";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $first_name        = trim($_POST["first_name"]);
    $last_name        = trim($_POST["last_name"]);
    $username         = trim($_POST["username"]);
    $email            = trim($_POST["email"]);
    $phone            = trim($_POST["phone"]);
    $userPassword     = trim($_POST["password"]);
    $confirmPassword  = trim($_POST["confirmPassword"]);

    if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($phone) || empty($userPassword) || empty($confirmPassword)) {
        $error = "Please fill out all fields.";
    }
    elseif ($userPassword !== $confirmPassword) {
        $error = "Password and Confirm Password do not match.";
    }
    else {
        $hashedPassword = password_hash($userPassword, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (first_name, last_name, username, email, phone, password) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $first_name, $last_name, $username, $email, $phone, $hashedPassword);

        if ($stmt->execute()) {
            $success = "Your account has been created successfully!";
            $first_name = $last_name = $username = $email = $phone = "";
        } else {
            $error = "Registration failed. Username or Email might already exist.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Create Your Account</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="register.css">
</head>

<body>

<div class="register-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">

                <div class="register-card">
                    <div class="register-header">
                        <h3>Create Account</h3>
                        <p>Join us today! Fill in your details below</p>
                    </div>

                    <div class="register-body">

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?><br>
                                <a href="./login.php">Login here</a>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="./register.php" id="registerForm">

                            <div class="name-row">
                                <div class="mb-3">
                                    <label class="form-label">First Name</label>
                                    <div class="input-group-custom">
                                        <i class="bi bi-person input-icon"></i>
                                        <input type="text" 
                                               name="first_name" 
                                               class="form-control"
                                               placeholder="Enter first name"
                                               value="<?= htmlspecialchars($first_name) ?>"
                                               autocomplete="given-name"
                                               required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Last Name</label>
                                    <div class="input-group-custom">
                                        <i class="bi bi-person input-icon"></i>
                                        <input type="text" 
                                               name="last_name" 
                                               class="form-control"
                                               placeholder="Enter last name"
                                               value="<?= htmlspecialchars($last_name) ?>"
                                               autocomplete="family-name"
                                               required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-at input-icon"></i>
                                    <input type="text" 
                                           name="username" 
                                           class="form-control"
                                           placeholder="Choose a username"
                                           value="<?= htmlspecialchars($username) ?>"
                                           autocomplete="username"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-envelope input-icon"></i>
                                    <input type="email" 
                                           name="email" 
                                           class="form-control"
                                           placeholder="your.email@example.com"
                                           value="<?= htmlspecialchars($email) ?>"
                                           autocomplete="email"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-telephone input-icon"></i>
                                    <input type="tel" 
                                           name="phone" 
                                           class="form-control"
                                           placeholder="+977 9812345678"
                                           value="<?= htmlspecialchars($phone) ?>"
                                           autocomplete="tel"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-lock input-icon"></i>
                                    <input type="password" 
                                           id="password"
                                           name="password" 
                                           class="form-control"
                                           placeholder="Create a strong password"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleIcon1')">
                                        <i id="toggleIcon1" class="bi bi-eye-fill"></i>
                                    </button>
                                </div>
                                <div id="passwordStrength" class="password-strength"></div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Confirm Password</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-lock-fill input-icon"></i>
                                    <input type="password" 
                                           id="confirmPassword"
                                           name="confirmPassword" 
                                           class="form-control"
                                           placeholder="Re-enter your password"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword', 'toggleIcon2')">
                                        <i id="toggleIcon2" class="bi bi-eye-fill"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-register w-100">
                                <i class="bi bi-person-plus me-2"></i>Create Account
                            </button>

                            <div class="login-link">
                                <span class="text-muted">Already have an account?</span>
                                <a href="./login.php">Login here</a>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    
    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        toggleIcon.classList.remove("bi-eye-fill");
        toggleIcon.classList.add("bi-eye-slash-fill");
    } else {
        passwordInput.type = "password";
        toggleIcon.classList.remove("bi-eye-slash-fill");
        toggleIcon.classList.add("bi-eye-fill");
    }
}

document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrength');
    
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    strengthBar.className = 'password-strength';
    if (strength === 0) {
        strengthBar.style.width = '0%';
    } else if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
    } else if (strength === 3) {
        strengthBar.classList.add('strength-medium');
    } else {
        strengthBar.classList.add('strength-strong');
    }
});

document.getElementById('confirmPassword').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && password !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
        this.classList.add('is-invalid');
    } else {
        this.setCustomValidity('');
        this.classList.remove('is-invalid');
    }
});
</script>

</body>
</html>