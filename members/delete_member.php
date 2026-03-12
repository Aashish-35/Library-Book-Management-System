<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/db_config.php");

if (isset($_GET['id'])) {
    $member_id = $_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM members WHERE member_id = ?");
    $stmt->bind_param("i", $member_id);
    
    if ($stmt->execute()) {
        header("Location: members.php?deleted=1");
    } else {
        header("Location: members.php?error=1");
    }
} else {
    header("Location: members.php");
}
exit();
?>