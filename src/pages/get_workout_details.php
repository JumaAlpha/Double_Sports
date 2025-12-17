<?php
require_once 'db_connection.php';

if(isset($_GET['schedule_id'])) {
    $schedule_id = $_GET['schedule_id'];
    
    $query = $conn->prepare("
        SELECT sw.*, wl.* 
        FROM schedule_workouts sw
        LEFT JOIN workout_logs wl ON sw.schedule_id = wl.scheduled_it
        WHERE sw.schedule_id = ?
    ");
    $query->bind_param("i", $schedule_id);
    $query->execute();
    $result = $query->get_result();
    $workout = $result->fetch_assoc();

    if($workout) {
        echo "<p><strong>Date:</strong> ".$workout['workout_date']."</p>";
        echo "<p><strong>Planned Activity:</strong> ".$workout['activity_type']."</p>";
        echo "<p><strong>Target Duration:</strong> ".$workout['target_duration']." min</p>";
        echo "<p><strong>Target Intensity:</strong> ".$workout['target_intensity']."</p>";
        
        if($workout['log_id']) {
            echo "<h4>Athlete's Log</h4>";
            echo "<p><strong>Actual Duration:</strong> ".$workout['actual_duration']." min</p>";
            echo "<p><strong>Actual Intensity:</strong> ".$workout['actual_intensity']."</p>";
            echo "<p><strong>Athlete Notes:</strong> ".nl2br($workout['athletes_notes'])."</p>";
            echo "<p><strong>Status:</strong> ".$workout['submission_status']."</p>";
        } else {
            echo "<p>No log submitted yet</p>";
        }
    }
}