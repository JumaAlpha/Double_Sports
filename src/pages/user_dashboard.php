<?php
session_start();
require '../assets/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$athlete_id = $_SESSION['user_id'];
$Selected_date = date('Y-m-d');
if (isset($_GET['date'])) {
    $Selected_date = $_GET['date'];
}

// Fetch user details
$stmt = $conn->prepare("SELECT First_Name, Last_Name, Email, Role, Profile_Picture, Verified FROM users WHERE User_Id = :user_id");
$stmt->execute(['user_id' => $athlete_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = htmlspecialchars($_POST['first_name']);
    $lastName = htmlspecialchars($_POST['last_name']);
    $email = htmlspecialchars($_POST['email']);

    $stmt = $conn->prepare("UPDATE users SET First_Name = :first_name, Last_Name = :last_name, Email = :email WHERE User_Id = :user_id");
    $stmt->execute([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'user_id' => $athlete_id
    ]);

    $_SESSION['success'] = "Profile updated successfully.";
    header("Location: user_dashboard.php");
    exit();
}

// Fetch workouts
$plannedWorkout = [];
$schedule_id = null;

$stmt = $conn->prepare(
    "SELECT sw.*
     FROM schedule_workouts sw
     JOIN training_plans tp ON sw.plan_Id = tp.Plan_Id
     WHERE tp.athlete_id = ?
     AND sw.workout_date = ?
     AND ? BETWEEN tp.startdate AND tp.enddate"
);
$stmt->execute([$athlete_id, $Selected_date, $Selected_date]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    $plannedWorkout = $row;
    $schedule_id = $row['schedule_id'];
}

// Fetch existing workout logs
$workoutLog = [];
if ($schedule_id) {
    $stmt = $conn->prepare("SELECT * FROM workout_logs WHERE schedule_id = ?");
    $stmt->execute([$schedule_id]);
    $workoutLog = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle workout log submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_workout'])) {
    $duration = $_POST['duration'];
    $intensity = $_POST['intensity'];
    $notes = $_POST['notes'] ?? '';

    if ($schedule_id) {
        if (!empty($workoutLog)) {
            // Update existing log (assumes only one log entry per schedule)
            $log_id = $workoutLog[0]['log_id'];
            $stmt = $conn->prepare(
                "UPDATE workout_logs SET 
                    actual_duration = ?,
                    actual_intensity = ?,
                    athlete_notes = ?,
                    submission_status = 'ATHLETE_MODIFIED',
                    completion_status = 'COMPLETED'
                 WHERE log_id = ?"
            );
            $stmt->execute([$duration, $intensity, $notes, $log_id]);
        } else {
            // Insert new log
            $stmt = $conn->prepare("
                INSERT INTO workout_logs (
                    schedule_id,
                    submission_status,
                    completion_status,
                    actual_duration,
                    actual_intensity,
                    athlete_notes
                ) VALUES (?, 'ATHLETE_SUBMITTED', 'COMPLETED', ?, ?, ?)
            ");
            $stmt->execute([$schedule_id, $duration, $intensity, $notes]);
        }
        header("Location: " . $_SERVER['REQUEST_URI']); // Refresh page
        exit();
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Double Sports - Dashboard</title>
    <style>
        body {
            font-family: 'Poppins', Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        /* Navigation Bar */
        .navbar {
            background-color: #28a745;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .navbar-brand {
            color: white;
            font-size: 24px;
            font-weight: 600;
            text-decoration: none;
        }

        .navbar-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
        }

        .navbar-links a:hover {
            text-decoration: underline;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            position: relative;
        }

        .navbar-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        .dropdown {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background-color: #28a745;
            padding: 10px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            min-width: 150px;
        }

        .dropdown.show {
            display: block;
        }

        .dropdown a {
            display: block;
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            padding: 8px 12px;
            border-radius: 4px;
            white-space: nowrap;
        }

        .dropdown a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 30px auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: auto auto auto;
            gap: 20px;
            padding: 20px;
            box-sizing: border-box;
        }

        .card {
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            padding: 20px;
            box-sizing: border-box;
        }

        .card1 {
            grid-column: span 2;
            grid-row: span 1;
        }

        .card2 {
            grid-column: span 2;
            grid-row: span 2;
            min-width: 600px;
            /* Fixed minimum width */
        }

        .card10 {
            grid-column: span 2;
            grid-row: span 1;
        }

        h2 {
            color: #333;
            font-weight: 600;
            margin: 0 0 20px 0;
            font-size: 1.5rem;
        }

        p {
            font-size: 16px;
            color: #555;
            margin: 10px 0;
            line-height: 1.5;
        }

        p strong {
            color: #333;
        }

        .verified {
            color: #28a745;
            font-weight: 600;
        }

        .not-verified {
            color: #dc3545;
            font-weight: 600;
        }

        a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }

        a:hover {
            text-decoration: underline;
        }

        /* Weekly Workout Container */
        .weekly-workout-container {
            width: 100%;
            box-sizing: border-box;
        }

        /* Day Pills */
        .day-pills {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 15px;
            overflow-x: auto;
            padding-bottom: 8px;
        }

        .pill {
            padding: 6px 12px;
            background-color: #e0e0e0;
            border: none;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
            font-size: 14px;
            white-space: nowrap;
        }

        .pill:hover {
            background-color: #c4c4c4;
        }

        .pill.active {
            background-color: #007bff;
            color: #fff;
        }

        /* Buttons */
        .btn {
            background-color: #007bff;
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .nav-buttons {
            display: flex;
            gap: 8px;
        }

        /* Workout Header */
        .workout-header {
            margin-bottom: 20px;
        }

        .workout-header h1 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        /* Tabs */
        .workout-tabs {
            display: flex;
            gap: 25px;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .tab {
            padding: 10px 0;
            color: #666;
            cursor: pointer;
            font-weight: 500;
            position: relative;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .tab.active {
            color: #333;
            font-weight: 600;
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 3px;
            background: #007bff;
        }

        /* Date Navigation */
        .date-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .current-date {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
        }

        /* Workout Sections */
        .daily-details {
            display: flex;
            gap: 20px;
            width: 100%;
            box-sizing: border-box;
        }

        .planned-workout {
            flex: 0 0 30%;
            background-color: #f1f1f1;
            padding: 15px;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .logged-workout {
            flex: 0 0 calc(70% - 20px);
            background-color: #f1f1f1;
            padding: 15px;
            border-radius: 8px;
            box-sizing: border-box;
        }

        /* Profile Modal */
        #profile-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .modal-content {
            background-color: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.5rem;
            color: #333;
        }

        .close-modal {
            cursor: pointer;
            font-size: 24px;
            color: #555;
            background: transparent;
            border: none;
            padding: 0;
            line-height: 1;
        }

        .modal-body input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 16px;
        }

        .modal-body button {
            width: 100%;
            padding: 12px;
            background-color: #28a745;
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-top: 15px;
            font-weight: 500;
        }

        .modal-body button:hover {
            background-color: #218838;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 992px) {
            .card2 {
                min-width: unset;
                grid-column: span 2;
            }

            .workout-tabs {
                gap: 15px;
            }

            .tab {
                font-size: 15px;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 15px;
                flex-wrap: wrap;
            }

            .navbar-links {
                width: 100%;
                margin-top: 15px;
            }

            .main-content {
                grid-template-columns: 1fr;
                padding: 15px;
            }

            .daily-details {
                flex-direction: column;
            }

            .planned-workout,
            .logged-workout {
                flex: 0 0 100%;
                width: 100%;
            }

            .workout-header h1 {
                font-size: 1.5rem;
            }

            .tab {
                font-size: 14px;
                padding: 8px 0;
            }

            .pill {
                padding: 4px 10px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .navbar-brand {
                font-size: 20px;
            }

            .btn {
                padding: 6px 12px;
                font-size: 13px;
            }

            .current-date {
                font-size: 1rem;
            }

            .workout-header h1 {
                font-size: 1.3rem;
            }

            .tab {
                font-size: 13px;
            }
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            width: 400px;
            padding: 20px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 8px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .log-button {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <div class="navbar">
        <a href="user_dashboard.php" class="navbar-brand">Double Sports</a>
        <div class="navbar-links">
            <a href="user_dashboard.php">Dashboard</a>
            <div class="navbar-user" onclick="toggleDropdown()">
                <img src="<?= !empty($user['Profile_Picture']) ? htmlspecialchars($user['Profile_Picture']) : '../../assets/default-avatar.png' ?>"
                    alt="Profile Picture">
                <div class="dropdown" id="dropdown">
                    <a href="#" onclick="openModal()">Profile</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="card card1">
            <h2>Welcome, <?= htmlspecialchars($user['First_Name']) ?>!</h2>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?></p>
            <p><strong>Role:</strong> <?= htmlspecialchars($user['Role']) ?></p>
            <p>Status: <span class="<?= $user['Verified'] ? 'verified' : 'not-verified' ?>">
                    <?= $user['Verified'] ? 'Verified' : 'Not Verified' ?>
                </span></p>
            <?php if (!$user['Verified']): ?>
                <a href="verification_request.php">Request Verification</a>
            <?php endif; ?>
        </div>

        <div class="card card2">
            <div class="weekly-workout-container">
                <div class="workout-header">
                    <h1>MyWorkout</h1>
                    <div class="workout-tabs">
                        <div class="tab active">Today</div>
                        <div class="tab">This Week</div>
                        <div class="tab">History</div>
                    </div>
                    <div class="day-pills">
                        <button class="pill">Sun</button>
                        <button class="pill">Mon</button>
                        <button class="pill active">Tue</button>
                    </div>
                    <div class="date-navigation">
                        <div class="current-date"><?php echo date('F j, Y'); ?></div>
                        <div class="nav-buttons">
                            <button class="btn" id="prev-day">&lt;</button>
                            <button class="btn" id="next-day">&gt;</button>
                        </div>
                    </div>
                </div>

                <div class="daily-details">
                    <div class="planned-workout">
                        <h3>Planned Workout</h3>
                        <div id="planned-content">
                            <?php if (!empty($plannedWorkout)): ?>
                                <p><strong>Activity:</strong> <?= htmlspecialchars($plannedWorkout['activity_type']) ?></p>
                                <p><strong>Target Duration:</strong> <?= htmlspecialchars($plannedWorkout['target_duration']) ?> minutes</p>
                                <p><strong>Target Intensity:</strong> <?= htmlspecialchars($plannedWorkout['target_intensity']) ?></p>
                                <?php if (!empty($plannedWorkout['notes'])): ?>
                                    <p><strong>Notes:</strong> <?= htmlspecialchars($plannedWorkout['notes']) ?></p>
                                <?php endif; ?>
                            <?php else: ?>
                                <p>No workout planned for today</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="logged-workout">
                        <h3>Your Log</h3>
                        <button class="log-button" onclick="openLogForm()">+ Log Workout</button>
                        <div id="logged-content">
                            <?php if (!empty($workoutLog)): ?>
                                <?= ($workoutLog) ?>
                            <?php else: ?>
                                <p>No workout logged yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card10">
            <h2>Quick Actions</h2>
            <p>Here are some quick actions you can take:</p>
            <div class="action-buttons">
                <button class="btn">Schedule Workout</button>
                <button class="btn">View Progress</button>
                <button class="btn">Nutrition Plan</button>
            </div>
        </div>
    </div>

    <!-- Profile Update Modal -->
    <div id="profile-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Profile</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="profile-form" method="POST" enctype="multipart/form-data">
                    <div class="profile-picture-upload">
                        <img id="profile-preview"
                            src="<?= !empty($user['Profile_Picture']) ? htmlspecialchars($user['Profile_Picture']) : '../../assets/default-avatar.png' ?>"
                            alt="Profile Picture">
                        <label for="profile-picture-input">Change Photo</label>
                        <input type="file" name="profile_picture" id="profile-picture-input" accept="image/*"
                            onchange="previewImage(event)">
                    </div>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($user['First_Name']) ?>"
                        placeholder="First Name" required>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($user['Last_Name']) ?>"
                        placeholder="Last Name" required>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['Email']) ?>" placeholder="Email"
                        required>
                    <button type="submit">Update Profile</button>
                </form>
            </div>
        </div>
    </div>

    <div id="logModal" class="modal">
        <div class="modal-content">
            <h3>Log Workout</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Activity Type:</label>
                    <select name="activity_type" required>
                        <option value="Running">Running</option>
                        <option value="Cycling">Cycling</option>
                        <option value="Swimming">Swimming</option>
                        <option value="Strength Training">Strength Training</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Duration (minutes):</label>
                    <input type="number" name="duration" min="1" required>
                </div>

                <div class="form-group">
                    <label>Intensity:</label>
                    <select name="intensity" required>
                        <option value="SLOW">Slow</option>
                        <option value="MEDIUM">Medium</option>
                        <option value="FAST">FAST</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Notes:</label>
                    <textarea name="notes" rows="3"></textarea>
                </div>

                <button type="submit" name="log_workout" class="log-button">Save Log</button>
                <button type="button" class="btn" onclick="closeLogForm()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Toggle dropdown menu
        function toggleDropdown() {
            const dropdown = document.getElementById('dropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.navbar-user') && !event.target.closest('.navbar-user')) {
                const dropdowns = document.getElementsByClassName('dropdown');
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

        // Modal functions
        function openModal() {
            document.getElementById('profile-modal').style.display = 'flex';
            document.getElementById('dropdown').classList.remove('show');
        }

        function closeModal() {
            document.getElementById('profile-modal').style.display = 'none';
        }


        // Log Workout Modal
        function openLogForm() {
            document.getElementById('logModal').style.display = 'flex';
        }

        function closeLogForm() {
            document.getElementById('logModal').style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('logModal')) {
                document.getElementById('logModal').style.display = 'none';
            }
        }
        // Image preview for profile picture upload
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('profile-preview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }

        // Day pill navigation
        const dayPills = document.querySelectorAll('.pill');
        dayPills.forEach(pill => {
            pill.addEventListener('click', function() {
                dayPills.forEach(p => p.classList.remove('active'));
                this.classList.add('active');
                // Update current day display
                document.getElementById('current-day').textContent = this.textContent + 'day, June 12';
            });
        });

        // Previous/Next day navigation
        document.getElementById('prev-day').addEventListener('click', function() {
            // Implementation for previous day
            console.log('Previous day clicked');
        });

        document.getElementById('next-day').addEventListener('click', function() {
            // Implementation for next day
            console.log('Next day clicked');
        });

        // Tab functionality
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');

                // Update content based on active tab
                const tabName = this.textContent.trim();
                switch (tabName) {
                    case 'Today':
                        showTodayContent();
                        break;
                    case 'This Week':
                        showWeeklyContent();
                        break;
                    case 'History':
                        showHistoryContent();
                        break;
                }
            });
        });

        function showTodayContent() {
            // Implementation for Today view
            document.querySelector('.daily-details').style.display = 'flex';
            document.querySelector('.weekly-view').style.display = 'none';
        }

        function showWeeklyContent() {
            // Implementation for Weekly view
            document.querySelector('.daily-details').style.display = 'none';
            document.querySelector('.weekly-view').style.display = 'block';
        }

        function showHistoryContent() {
            // Implementation for History view
            // You might need to add additional elements for history view
        }
    </script>
</body>

</html>