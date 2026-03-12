<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (isset($_GET['id'])) {
    $category_id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM category WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    
    if ($stmt->execute()) {
        header("Location: categories.php?deleted=1");
    } else {
        header("Location: categories.php?error=1");
    }
} else {
    header("Location: categories.php");
}
exit();
?>