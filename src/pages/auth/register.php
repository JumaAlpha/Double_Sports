<?php
session_start();
require '../../assets/config.php'; // Ensure correct path

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Input validation
    $firstName = htmlspecialchars($_POST['first_name']);
    $lastName = htmlspecialchars($_POST['last_name']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = htmlspecialchars($_POST['role']);

    // File upload handling
    $uploadDir = '../uploads/profile_pictures/'; // Store file one level above
    $dbPath = ''; // Path stored in the database

    // Create upload directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!empty($_FILES['profile_picture']['name'])) {
        $fileName = basename($_FILES['profile_picture']['name']);
        $fileTmp = $_FILES['profile_picture']['tmp_name'];
        $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Generate unique filename
        $newFileName = uniqid() . '.' . $fileType;
        $targetPath = $uploadDir . $newFileName; // Save file one directory up
        $dbPath = 'uploads/profile_pictures/' . $newFileName; // Save relative path in DB

        // Validate image file
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileSize = getimagesize($fileTmp);

        if ($fileSize !== false && in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($fileTmp, $targetPath)) {
                // Successfully uploaded, $dbPath is already set
            } else {
                die("Error uploading file");
            }
        } else {
            die("Invalid file type. Only JPG, JPEG, PNG & GIF are allowed.");
        }
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT Email FROM users WHERE Email = :email");
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        die("Email already exists");
    }

    // Insert new user using prepared statements
    $stmt = $conn->prepare("INSERT INTO users (First_Name, Last_Name, Password, Role, Email, Profile_Picture) 
                            VALUES (:first_name, :last_name, :password, :role, :email, :profile_picture)");

    $stmt->execute([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'password' => $password,
        'role' => $role,
        'email' => $email,
        'profile_picture' => $dbPath // Save relative path in DB
    ]);

    // Get the last inserted user ID
    $newUserId = $conn->lastInsertId();

    // Log registration
    $stmt = $conn->prepare("INSERT INTO audit_logs (User_id, Action) VALUES (:user_id, 'Registration')");
    $stmt->execute(['user_id' => $newUserId]);

    // Insert into role-specific table if the role is 'athlete'
    if ($role === 'athlete') {
        $dob = htmlspecialchars($_POST['dob']);
        $height = htmlspecialchars($_POST['height']);
        $weight = htmlspecialchars($_POST['weight']);
        $medicalHistory = htmlspecialchars($_POST['medical_history']);
        $team = htmlspecialchars($_POST['team']);

        $stmt = $conn->prepare("INSERT INTO athletes (User_id, Dob, Height, Weight, Medical_history, Team) 
                                VALUES (:user_id, :dob, :height, :weight, :medical_history, :team)");
        $stmt->execute([
            'user_id' => $newUserId,
            'dob' => $dob,
            'height' => $height,
            'weight' => $weight,
            'medical_history' => $medicalHistory,
            'team' => $team,
        ]);
    }

    if ($role === 'coach') {
        $specialization = htmlspecialchars($_POST['specialization']);
        $years_of_experience = htmlspecialchars($_POST['years_of_experience']);

        $stmt = $conn->prepare("INSERT INTO coaches (User_id, Specialization, Years_Of_Experience) 
                                VALUES (:user_id, :Specialization, :years_of_experience)");
        $stmt->execute([
            'user_id' => $newUserId,
            'Specialization' => $specialization,
            'years_of_experience' => $years_of_experience,
        ]);
    }

    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }

        form {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 400px;
            max-width: 100%;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="date"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 16px;
        }

        textarea {
            resize: vertical;
            height: 100px;
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #28a745;
            border: none;
            border-radius: 4px;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }

        button:hover {
            background-color: #218838;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .close-modal {
            float: right;
            font-size: 24px;
            cursor: pointer;
        }

        .uploaded-image {
            max-width: 100%;
            height: auto;
            margin-top: 10px;
        }

        .image {
            display: flex;
            flex-direction: row;
        }

        .view-image-button {
            background-color: rgb(118, 56, 86);
            color: white;
            border: none;
            padding: 5px;
            border-radius: 4px;
            cursor: pointer;
        }

        .view-image-button:hover {
            background-color: #0056b3;
        }

        /* Responsive Design */
        @media (max-width: 600px) {
            form {
                width: 90%;
                padding: 15px;
            }

            .modal-content {
                width: 95%;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <h2>Registration</h2>
    <form method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)">
        <input type="text" name="first_name" placeholder="First Name" required>
        <input type="text" name="last_name" placeholder="Last Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" id="role" required>
            <option value="" disabled selected>Select your role</option>
            <option value="athlete">Athlete</option>
            <option value="coach">Coach</option>
            <option value="sports-scientist">Sports Scientist</option>
            <option value="Athlete Kenya">Athlete Kenya</option>
        </select>

        <div class="image">
            <input type="file" name="profile_picture" id="profile_picture" accept="image/*" onchange="handleImageUpload(event)">
            <button type="button" id="view-image-button" class="view-image-button" style="display: none;" onclick="openModal('image-modal')">View Image</button>
        </div>

        <button type="submit">Register</button>
    </form>

    <!-- Modal for Role-Specific Fields -->
    <div id="role-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('role-modal')">&times;</span>
            <h3 id="modal-title">Role-Specific Fields</h3>
            <div id="modal-fields"></div>
            <button type="button" onclick="closeModal('role-modal')">Close</button>
        </div>
    </div>

    <!-- Modal for Uploaded Image -->
    <div id="image-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('image-modal')">&times;</span>
            <h3>Uploaded Image</h3>
            <img id="uploaded-image-preview" class="uploaded-image" src="#" alt="Uploaded Image Preview">
        </div>
    </div>

    <script>
        // Role-specific fields
        const roleFields = {
            athlete: `
                <input type="date" name="dob" placeholder="Date of Birth">
                <input type="number" name="height" placeholder="Height (cm)">
                <input type="number" name="weight" placeholder="Weight (kg)">
                <textarea name="medical_history" placeholder="Medical History"></textarea>
                <input type="text" name="team" placeholder="Team">
            `,
            coach: `
                <input type="text" name="specialization" placeholder="Specialization">
                <input type="number" name="years_of_experience" placeholder="Years Of Experience">
            `,
            "sports-scientist": ``,
            "Athlete Kenya": ``
        };

        let uploadedImage = null;

        // Show modal with role-specific fields
        document.querySelector('select[name="role"]').addEventListener('change', function() {
            const role = this.value;
            const modalFields = document.getElementById('modal-fields');
            const modalTitle = document.getElementById('modal-title');

            if (roleFields[role]) {
                modalFields.innerHTML = roleFields[role];
                modalTitle.textContent = `${role.charAt(0).toUpperCase() + role.slice(1)} Fields`;
                openModal('role-modal');
            }
        });

        // Handle image upload
        function handleImageUpload(event) {
            const file = event.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    uploadedImage = e.target.result;
                    document.getElementById('uploaded-image-preview').src = uploadedImage;
                    document.getElementById('view-image-button').style.display = 'block';
                    openModal('image-modal'); // Show the image in a popup after upload
                };
                reader.readAsDataURL(file);
            } else {
                alert("Please upload a valid image file.");
                event.target.value = ''; // Clear the file input
            }
        }

        // Open modal function
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        // Close modal function
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Handle form submission
        function handleFormSubmit(event) {
            if (!uploadedImage) {
                alert("Please upload a profile picture.");
                event.preventDefault(); // Prevent form submission
                return false;
            }
            return true;
        }

        // Close modal when clicking outside the modal content
        document.addEventListener('click', function (event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        });
    </script>
</body>
</html>