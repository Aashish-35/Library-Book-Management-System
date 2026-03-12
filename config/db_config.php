<?php

$server = "127.0.0.1";
$username = "root";
$password = "";
$database = "library_management_system";
$port = "3306";

$conn = new mysqli(
    $server,
    $username,
    $password,
    $database,
    $port
);

$isError = $conn->connect_error;

if($isError) {
    die("Cannot connect to database: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>