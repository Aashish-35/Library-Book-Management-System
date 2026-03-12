<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $status = $_POST["status"];
    
    if (!empty($first_name) && !empty($last_name) && !empty($username) && !empty($email)) {
        $stmt = $conn->prepare("INSERT INTO members (first_name, last_name, username, email, phone, address, status, membership_date) VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssssss", $first_name, $last_name, $username, $email, $phone, $address, $status);
        
        if ($stmt->execute()) {
            header("Location: members.php?success=1");
        } else {
            header("Location: members.php?error=1");
        }
    } else {
        header("Location: members.php");
    }
} else {
    header("Location: members.php");
}
exit();
?>