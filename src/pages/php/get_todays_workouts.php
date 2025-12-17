<?php
session_start();
require '../assets/config.php';

// Check if athlete is logged in
if (!isset($_SESSION['athlete_id'])) {
    header("Location: login.php");
    exit();
}

// Get today's date in YYYY-MM-DD format
$today = date('Y-m-d');

// Query scheduled workouts for the current day where the training plan belongs to the logged-in athlete
$stmt = $conn->prepare("
    SELECT sw.scheduled_id, sw.plan_id, sw.workout_date, sw.activity_type, sw.target_duration, sw.target_intensity, sw.notes
    FROM scheduled_workout_table sw
    JOIN training_plans tp ON sw.plan_id = tp.plan_id
    WHERE tp.athlete_id = :athlete_id AND sw.workout_date = :today
");
$stmt->execute([
    'athlete_id' => $_SESSION['athlete_id'],
    'today'      => $today
]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return the data as JSON (or render it in HTML as needed)
header('Content-Type: application/json');
echo json_encode($workouts);
?>
