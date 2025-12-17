<?php
session_start();
require '../assets/config.php';

// Check if athlete is logged in
if (!isset($_SESSION['athlete_id'])) {
    header("Location: login.php");
    exit();
}

// Ensure a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form data
    $schedule_id      = isset($_POST['schedule_id']) ? (int)$_POST['schedule_id'] : 0;
    $actual_duration  = htmlspecialchars($_POST['actual_duration']);
    $actual_intensity = htmlspecialchars($_POST['actual_intensity']);
    $athlete_notes    = htmlspecialchars($_POST['athlete_notes']);

    // Optional: Validate that $schedule_id belongs to a workout for this athlete by joining with training_plans
    // (validation code can be added here if needed)

    // Insert the workout log record with default statuses
    $stmt = $conn->prepare("
        INSERT INTO workout_logs_table (
            schedule_id, 
            submission_status, 
            completion_status, 
            approval_stats, 
            actual_duration, 
            actual_intensity, 
            athlete_notes, 
            is_locked
        ) VALUES (
            :schedule_id, 
            :submission_status, 
            :completion_status, 
            :approval_stats, 
            :actual_duration, 
            :actual_intensity, 
            :athlete_notes, 
            :is_locked
        )
    ");

    $stmt->execute([
        'schedule_id'      => $schedule_id,
        'submission_status'=> 'athlete_submitted',
        'completion_status'=> 'Completed',
        'approval_stats'   => false,
        'actual_duration'  => $actual_duration,
        'actual_intensity' => $actual_intensity,
        'athlete_notes'    => $athlete_notes,
        'is_locked'        => true,
    ]);

    // Optionally set a success message and redirect
    $_SESSION['success'] = "Workout log submitted successfully.";
    header("Location: athlete_dashboard.php");
    exit();
}
?>
