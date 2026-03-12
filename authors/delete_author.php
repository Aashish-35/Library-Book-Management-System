<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (isset($_GET['id'])) {
    $author_id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM authors WHERE author_id = ?");
    $stmt->bind_param("i", $author_id);
    
    if ($stmt->execute()) {
        header("Location: authors.php?deleted=1");
    } else {
        header("Location: authors.php?error=1");
    }
} else {
    header("Location: authors.php");
}
exit();
?>