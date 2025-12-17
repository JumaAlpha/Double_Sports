<?php
// db_connection.php
$servername = "localhost"; 
$username = "root"; 
$password = "";
$dbname = "double_sports";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

error_reporting(E_ALL);
ini_set('display_errors', 1);