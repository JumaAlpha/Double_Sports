<?php
$host = 'localhost';
$dbname = 'double_sports';
$username = 'root'; // Replace with your database username
$password = ''; // Replace with your database password

// Create connection
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
