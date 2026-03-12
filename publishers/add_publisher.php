<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $publisher_name = trim($_POST["publisher_name"]);
    $phone = trim($_POST["phone"]);
    
    if (!empty($publisher_name)) {
        $stmt = $conn->prepare("INSERT INTO publisher (publisher_name, phone) VALUES (?, ?)");
        $stmt->bind_param("ss", $publisher_name, $phone);
        
        if ($stmt->execute()) {
            header("Location: publishers.php?success=1");
        } else {
            header("Location: publishers.php?error=1");
        }
    } else {
        header("Location: publishers.php");
    }
} else {
    header("Location: publishers.php");
}
exit();
?>