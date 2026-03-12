<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (isset($_GET['id'])) {
    $book_id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM book WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    
    if ($stmt->execute()) {
        header("Location: book.php?deleted=1");
    } else {
        header("Location: book.php?error=1");
    }
} else {
    header("Location: book.php");
}
exit();
?>