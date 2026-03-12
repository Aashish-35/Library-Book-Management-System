<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_name = trim($_POST["category_name"]);
    
    if (!empty($category_name)) {
        $stmt = $conn->prepare("INSERT INTO category (category_name) VALUES (?)");
        $stmt->bind_param("s", $category_name);
        
        if ($stmt->execute()) {
            header("Location: categories.php?success=1");
        } else {
            header("Location: categories.php?error=1");
        }
    } else {
        header("Location: categories.php");
    }
} else {
    header("Location: categories.php");
}
exit();
?>