<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $author_name = trim($_POST["author_name"]);
    $book_id = $_POST["book_id"];
    $title = trim($_POST["title"]);
    
    if (!empty($author_name) && !empty($book_id)) {
        $stmt = $conn->prepare("INSERT INTO authors (author_name, book_id, title) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $author_name, $book_id, $title);
        
        if ($stmt->execute()) {
            header("Location: authors.php?success=1");
        } else {
            header("Location: authors.php?error=1");
        }
    } else {
        header("Location: authors.php");
    }
} else {
    header("Location: authors.php");
}
exit();
?>