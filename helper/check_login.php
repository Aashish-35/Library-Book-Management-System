<?php

session_start();

$isUserLoggedIn = isset($_SESSION['username']);

if(!isset($_SESSION['username'])){

    header("Location: ../dashboard/dashboard.php");

} else{
    echo"Welcome ".$_SESSION["username"];
}
?>