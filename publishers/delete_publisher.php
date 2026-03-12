<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (isset($_GET['id'])) {
    $publisher_id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM publisher WHERE publisher_id = ?");
    $stmt->bind_param("i", $publisher_id);
    
    if ($stmt->execute()) {
        header("Location: publishers.php?deleted=1");
    } else {
        header("Location: publishers.php?error=1");
    }
} else {
    header("Location: publishers.php");
}
exit();
?>