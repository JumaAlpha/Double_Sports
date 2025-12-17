<?php
require_once 'db_connection.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coach') {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

if (isset($_GET['id'])) {
    $schedule_id = $_GET['id'];
    $coach_id = $conn->query("
        SELECT Coach_id FROM coaches 
        WHERE User_id = {$_SESSION['user_id']}
    ")->fetch_assoc()['Coach_id'];
    
    $stmt = $conn->prepare("
        SELECT sw.* 
        FROM schedule_workouts sw
        JOIN training_plans tp ON sw.plan_id = tp.Plan_id
        WHERE sw.schedule_id = ? AND tp.Coach_id = ?
    ");
    $stmt->bind_param("ii", $schedule_id, $coach_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    header('Content-Type: application/json');
    echo json_encode($result->fetch_assoc());
}
?>