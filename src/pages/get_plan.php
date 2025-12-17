<?php
require_once 'db_connection.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coach') {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

if (isset($_GET['id'])) {
    $plan_id = $_GET['id'];
    $coach_id = $conn->query("
        SELECT Coach_id FROM coaches 
        WHERE User_id = {$_SESSION['user_id']}
    ")->fetch_assoc()['Coach_id'];
    
    $stmt = $conn->prepare("
        SELECT * FROM training_plans 
        WHERE Plan_id = ? AND Coach_id = ?
    ");
    $stmt->bind_param("ii", $plan_id, $coach_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    header('Content-Type: application/json');
    echo json_encode($result->fetch_assoc());
}
?>