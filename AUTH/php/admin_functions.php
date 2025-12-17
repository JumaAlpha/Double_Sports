<?php
require 'config.php'; // Include database connection

$success = $error = "";

// Handle Admin Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash password
    $role = 'Admin'; // Only adding Admins

    try {
        $stmt = $conn->prepare("INSERT INTO users (First_Name, Last_Name, Email, Password, Role, Verified) 
                                VALUES (:first_name, :last_name, :email, :password, :role, 1)");
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password);
        $stmt->bindParam(':role', $role);

        if ($stmt->execute()) {
            $success = "Admin added successfully!";
        } else {
            $error = "Failed to add admin.";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Admin Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin'])) {
    $user_id = $_POST['user_id'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];

    try {
        $stmt = $conn->prepare("UPDATE users SET First_Name = :first_name, Last_Name = :last_name, Email = :email WHERE User_Id = :user_id AND Role = 'Admin'");
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $success = "Admin updated successfully!";
        } else {
            $error = "Failed to update admin.";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Password Reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    try {
        $stmt = $conn->prepare("UPDATE users SET Password = :password WHERE User_Id = :user_id AND Role = 'Admin'");
        $stmt->bindParam(':password', $new_password);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $success = "Password reset successfully!";
        } else {
            $error = "Failed to reset password.";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Admin Deletion
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];

    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE User_Id = :user_id AND Role = 'Admin'");
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $success = "Admin deleted successfully!";
        } else {
            $error = "Failed to delete admin.";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all admins
try {
    $stmt = $conn->prepare("SELECT User_Id, First_Name, Last_Name, Email, Created_at FROM users WHERE Role = 'Admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $admins = [];
    $error = "Error fetching admins: " . $e->getMessage();
}
?>