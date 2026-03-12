<?php
session_start();

if (isset($_SESSION["username"])) {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

include("../config/db_config.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $form_username = trim($_POST["username"]);
    $form_password = trim($_POST["password"]);

    if (empty($form_username) || empty($form_password)) {
        $error = "Please provide both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $form_username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $record = $result->fetch_assoc();

            if (password_verify($form_password, $record["password"])) {

                $_SESSION["username"]  = $record["username"];
                $_SESSION["user_id"]        = $record["user_id"];
                $_SESSION["role"]      = $record["role"];
                if ($record["role"] == "admin") {
                    header("Location: ../dashboard/dashboard.php");
                } else {
                    header("Location: ../user/index.php");
                }
                exit();
            } else {
                $error = "Incorrect username or password.";
            }
        } else {
            $error = "Incorrect username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Welcome Back</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="login.css">
</head>

<body>

<div class="login-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">

                <div class="login-card">
                    <div class="login-header">
                        <h3>Welcome Back!</h3>
                        <p>Please login to your account</p>
                    </div>

                    <div class="login-body">

                        <?php if (!empty($error)) : ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="./login.php">

                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-person-fill input-icon"></i>
                                    <input
                                        type="text"
                                        class="form-control"
                                        name="username"
                                        placeholder="Enter your username"
                                        value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                                        required
                                        autocomplete="username">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <div class="input-group-custom">
                                    <i class="bi bi-lock-fill input-icon"></i>
                                    <input
                                        id="userInputPassword"
                                        type="password"
                                        name="password"
                                        class="form-control"
                                        placeholder="Enter your password"
                                        required
                                        autocomplete="current-password">
                                    <button type="button" class="password-toggle" onclick="togglePassword()">
                                        <i id="toggleIcon" class="bi bi-eye-fill"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-login w-100">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </button>

                            <div class="register-link">
                                <span class="text-muted">Don't have an account?</span>
                                <a href="register.php">Register here</a>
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
function togglePassword() {
    const passwordInput = document.getElementById("userInputPassword");
    const toggleIcon = document.getElementById("toggleIcon");
    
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
</script>

</body>
</html>