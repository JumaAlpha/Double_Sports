<?php
session_start();
require_once 'db_connection.php';

// Authentication and authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coach' || !$_SESSION['verified']) {
    header("Location: login.php");
    exit();
}

$coach_id = $conn->query("SELECT Coach_id FROM coaches WHERE User_id = {$_SESSION['user_id']}")->fetch_assoc()['Coach_id'];

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create/Update Training Plan
    if (isset($_POST['save_plan'])) {
        try {
            $conn->begin_transaction();

            if (!empty($_POST['plan_id'])) {
                // Update existing plan
                $stmt = $conn->prepare("UPDATE training_plans SET Plan_name=?, Startdate=?, EndDate=?, Details=? WHERE Plan_id=? AND Coach_id=?");
                $stmt->bind_param("ssssii", $_POST['plan_name'], $_POST['start_date'], $_POST['end_date'], $_POST['details'], $_POST['plan_id'], $coach_id);
            } else {
                // Create new plan
                $stmt = $conn->prepare("INSERT INTO training_plans (Athlete_id, Coach_id, Plan_name, Startdate, EndDate, Details) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iissss", $_POST['athlete_id'], $coach_id, $_POST['plan_name'], $_POST['start_date'], $_POST['end_date'], $_POST['details']);
            }
            $stmt->execute();
            $plan_id = $stmt->insert_id ?? $_POST['plan_id'];
            $stmt->close();

            // Handle workouts
            if (!empty($_POST['workouts'])) {
                foreach ($_POST['workouts'] as $workout) {
                    if (!empty($workout['delete'])) {
                        $stmt = $conn->prepare("DELETE FROM schedule_workouts WHERE schedule_id=? AND plan_id=?");
                        $stmt->bind_param("ii", $workout['schedule_id'], $plan_id);
                        $stmt->execute();
                    } else {
                        if (empty($workout['schedule_id'])) {
                            $stmt = $conn->prepare("INSERT INTO schedule_workouts (plan_id, workout_date, activity_type, target_duration, target_intensity, notes) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("ississ", $plan_id, $workout['date'], $workout['activity'], $workout['duration'], $workout['intensity'], $workout['notes']);
                        } else {
                            $stmt = $conn->prepare("UPDATE schedule_workouts SET workout_date=?, activity_type=?, target_duration=?, target_intensity=?, notes=? WHERE schedule_id=? AND plan_id=?");
                            $stmt->bind_param("ssissii", $workout['date'], $workout['activity'], $workout['duration'], $workout['intensity'], $workout['notes'], $workout['schedule_id'], $plan_id);
                        }
                        $stmt->execute();
                    }
                }
            }
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error saving plan: " . $e->getMessage();
        }
    }
}

// Get athletes and plans
$athletes = $conn->query("SELECT a.Athlete_id, u.First_Name, u.Last_Name FROM athletes a JOIN users u ON a.User_id = u.User_Id WHERE a.Coach_id = $coach_id");
$plans = $conn->query("
    SELECT tp.*, CONCAT(u.First_Name, ' ', u.Last_Name) AS athlete_name 
    FROM training_plans tp
    JOIN athletes a ON tp.Athlete_id = a.Athlete_id
    JOIN users u ON a.User_id = u.User_Id
    WHERE tp.Coach_id = $coach_id
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <style>
        :root {
            --primary: #3498db;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --dark: #2c3e50;
            --light: #ecf0f1;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            color: #333;
        }

        .container {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }

        .sidebar {
            background-color: var(--dark);
            color: white;
            padding: 20px;
        }

        .main-content {
            padding: 20px;
        }

        .header {
            background-color: white;
            padding: 15px 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card {
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            font-weight: bold;
        }

        .badge-success {
            background-color: #d5f5e3;
            color: var(--success);
        }

        .badge-warning {
            background-color: #fdebd0;
            color: var(--warning);
        }

        .badge-danger {
            background-color: #fadbd8;
            color: var(--danger);
        }

        .badge-info {
            background-color: #d6eaf8;
            color: var(--primary);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .btn {
            padding: 8px 15px;
            border-radius: 3px;
            border: none;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8em;
        }

        .nav-link {
            display: block;
            color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 3px;
            text-decoration: none;
        }

        .nav-link:hover,
        .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background-color: white;
            border-radius: 5px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .stat-card h3 {
            margin-top: 0;
            color: var(--dark);
        }

        .stat-card .value {
            font-size: 1.8em;
            font-weight: bold;
        }

        .progress-bar {
            height: 5px;
            background-color: #e0e0e0;
            border-radius: 3px;
            margin-top: 10px;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background-color: var(--primary);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 15px;
        }

        .tab {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }

        .tab.active {
            border-bottom: 2px solid var(--primary);
            font-weight: 600;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
    <!-- Keep the same CSS styles from previous mockup -->
</head>

<body>
    <div class="container">
        <!-- Sidebar remains same -->

        <div class="main-content">
            <div class="header">
                <h1>Training Plan Management</h1>
                <button class="btn btn-primary" onclick="openPlanModal()">+ New Plan</button>
            </div>

            <!-- Training Plans List -->
            <div class="card">
                <h2>Active Training Plans</h2>
                <table class="compliance-table">
                    <thead>
                        <tr>
                            <th>Athlete</th>
                            <th>Plan Name</th>
                            <th>Duration</th>
                            <th>Workouts</th>
                            <th>Compliance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($plan = $plans->fetch_assoc()):
                            $workouts = $conn->query("
                                SELECT COUNT(*) AS total,
                                       SUM(CASE WHEN wl.completion_status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed
                                FROM schedule_workouts sw
                                LEFT JOIN workout_logs wl ON sw.schedule_id = wl.scheduled_id
                                WHERE sw.plan_id = {$plan['Plan_id']}
                            ")->fetch_assoc();
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($plan['athlete_name']) ?></td>
                                <td><?= htmlspecialchars($plan['Plan_name']) ?></td>
                                <td><?= date('M j', strtotime($plan['Startdate'])) ?> - <?= date('M j', strtotime($plan['EndDate'])) ?></td>
                                <td><?= $workouts['completed'] ?>/<?= $workouts['total'] ?></td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress" style="width: <?= ($workouts['completed'] / $workouts['total']) * 100 ?>%"></div>
                                    </div>
                                    <?= round(($workouts['completed'] / $workouts['total']) * 100) ?>%
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="openPlanModal(<?= $plan['Plan_id'] ?>)">Edit</button>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="plan_id" value="<?= $plan['Plan_id'] ?>">
                                        <button type="submit" name="delete_plan" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Plan Modal -->
    <div class="modal" id="plan-modal">
        <div class="modal-content">
            <h2 id="modal-title">New Training Plan</h2>
            <form method="POST" id="plan-form">
                <input type="hidden" name="plan_id" id="plan-id">

                <div class="form-group">
                    <label>Athlete</label>
                    <select name="athlete_id" required id="athlete-select">
                        <?php while ($athlete = $athletes->fetch_assoc()): ?>
                            <option value="<?= $athlete['Athlete_id'] ?>"><?= htmlspecialchars($athlete['First_Name'] . ' ' . $athlete['Last_Name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Plan Name</label>
                    <input type="text" name="plan_name" id="plan-name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" id="start-date" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" id="end-date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Plan Details</label>
                    <textarea name="details" id="plan-details" rows="3"></textarea>
                </div>

                <h3>Daily Workouts</h3>
                <div id="workouts-container">
                    <!-- Workout fields will be added here -->
                </div>

                <button type="button" class="btn btn-secondary" onclick="addWorkoutField()">+ Add Workout</button>
                <button type="submit" name="save_plan" class="btn btn-primary">Save Plan</button>
                <button type="button" class="btn" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        async function openPlanModal(planId) {
            const modal = document.getElementById('plan-modal');
            if (planId) {
                // Fetch plan details
                const response = await fetch(`get_plan.php?id=${planId}`);
                const plan = await response.json();

                // Populate form fields
                document.getElementById('plan-id').value = plan.Plan_id;
                document.getElementById('athlete-select').value = plan.Athlete_id;
                document.getElementById('plan-name').value = plan.Plan_name;
                document.getElementById('start-date').value = plan.Startdate;
                document.getElementById('end-date').value = plan.EndDate;
                document.getElementById('plan-details').value = plan.Details;

                // Populate workouts
                const workouts = await fetch(`get_workouts.php?plan_id=${planId}`).then(r => r.json());
                const container = document.getElementById('workouts-container');
                container.innerHTML = '';
                workouts.forEach(workout => addWorkoutField(workout));
            } else {
                document.getElementById('plan-form').reset();
                document.getElementById('workouts-container').innerHTML = '';
                addWorkoutField();
            }
            modal.style.display = 'flex';
        }

        function addWorkoutField(workout = {}) {
            const container = document.getElementById('workouts-container');
            const id = workout.schedule_id || Date.now();

            const html = `
                <div class="workout-field" data-id="${id}">
                    <input type="hidden" name="workouts[${id}][schedule_id]" value="${workout.schedule_id || ''}">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="workouts[${id}][date]" value="${workout.workout_date || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Activity</label>
                            <input type="text" name="workouts[${id}][activity]" value="${workout.activity_type || ''}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Duration (min)</label>
                            <input type="number" name="workouts[${id}][duration]" value="${workout.target_duration || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Intensity</label>
                            <select name="workouts[${id}][intensity]">
                                <option value="slow" ${workout.target_intensity === 'slow' ? 'selected' : ''}>Slow</option>
                                <option value="moderate" ${workout.target_intensity === 'moderate' ? 'selected' : ''}>Moderate</option>
                                <option value="fast" ${workout.target_intensity === 'fast' ? 'selected' : ''}>Fast</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="workouts[${id}][notes]" rows="2">${workout.notes || ''}</textarea>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" onclick="deleteWorkoutField(this)">Delete</button>
                    <hr>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }

        function deleteWorkoutField(btn) {
            const field = btn.closest('.workout-field');
            if (field.dataset.id) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `workouts[${field.dataset.id}][delete]`;
                input.value = '1';
                field.appendChild(input);
                field.style.display = 'none';
            } else {
                field.remove();
            }
        }
    </script>
</body>

</html>