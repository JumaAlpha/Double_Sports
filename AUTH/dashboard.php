<?php
session_start();

require 'config.php';
require 'php/admin_functions.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --hover-color: #34495e;
        }

        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f6fa;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .success { 
            color: #27ae60;
            padding: 10px;
            margin: 10px 0;
            background: #e9f7ef;
            border-radius: 4px;
        }

        .error { 
            color: #c0392b;
            padding: 10px;
            margin: 10px 0;
            background: #fdecea;
            border-radius: 4px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }

        th {
            background-color: var(--primary-color);
            color: white;
        }

        tr:hover {
            background-color: #fafafa;
        }

        .action-icons {
            display: flex;
            gap: 15px;
        }

        .icon-btn {
            cursor: pointer;
            color: var(--primary-color);
            transition: color 0.3s ease;
            background: none;
            border: none;
            padding: 5px;
        }

        .icon-btn:hover {
            color: var(--hover-color);
        }

        .edit-input {
            padding: 5px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            width: 150px;
        }

        @media (max-width: 768px) {
            td, th {
                padding: 8px 10px;
            }
            
            .edit-input {
                width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
        <a href="dashboard.php?action=logout" class="icon-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Email</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                <tr>
                    <td><?php echo $admin['User_Id']; ?></td>
                    
                    <!-- First Name with Edit -->
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?php echo $admin['User_Id']; ?>">
                            <input type="text" class="edit-input" name="first_name" 
                                   value="<?php echo htmlspecialchars($admin['First_Name']); ?>">
                            <button type="submit" name="update_admin" class="icon-btn">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        <span class="static-text"><?php echo $admin['First_Name']; ?></span>
                        <i class="fas fa-edit edit-icon icon-btn"></i>
                    </td>

                    <!-- Last Name with Edit -->
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?php echo $admin['User_Id']; ?>">
                            <input type="text" class="edit-input" name="last_name" 
                                   value="<?php echo htmlspecialchars($admin['Last_Name']); ?>">
                            <button type="submit" name="update_admin" class="icon-btn">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        <span class="static-text"><?php echo $admin['Last_Name']; ?></span>
                        <i class="fas fa-edit edit-icon icon-btn"></i>
                    </td>

                    <!-- Email with Edit -->
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?php echo $admin['User_Id']; ?>">
                            <input type="email" class="edit-input" name="email" 
                                   value="<?php echo htmlspecialchars($admin['Email']); ?>">
                            <button type="submit" name="update_admin" class="icon-btn">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        <span class="static-text"><?php echo $admin['Email']; ?></span>
                        <i class="fas fa-edit edit-icon icon-btn"></i>
                    </td>

                    <td><?php echo $admin['Created_at']; ?></td>
                    
                    <!-- Actions -->
                    <td>
                        <div class="action-icons">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $admin['User_Id']; ?>">
                                <button type="submit" name="reset_password" class="icon-btn" 
                                        onclick="return confirm('Reset password?')">
                                    <i class="fas fa-key"></i>
                                </button>
                            </form>
                            <a href="?delete=<?php echo $admin['User_Id']; ?>" 
                               class="icon-btn" 
                               onclick="return confirm('Delete this admin?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Admin Form -->
    <h2 style="margin-top: 30px;">Add New Admin</h2>
    <form method="POST" style="max-width: 500px; background: white; padding: 20px; border-radius: 8px;">
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
            <input type="text" name="first_name" placeholder="First Name" required>
            <input type="text" name="last_name" placeholder="Last Name" required>
            <input type="email" name="email" placeholder="Email" required style="grid-column: span 2;">
            <input type="password" name="password" placeholder="Password" required style="grid-column: span 2;">
            <button type="submit" name="add_admin" style="grid-column: span 2; padding: 10px; background: var(--primary-color); color: white; border: none; border-radius: 4px;">
                Add Admin
            </button>
        </div>
    </form>

    <script>
        // Toggle edit mode
        document.querySelectorAll('.edit-icon').forEach(icon => {
            icon.addEventListener('click', (e) => {
                const row = e.target.closest('tr');
                row.querySelectorAll('.static-text').forEach(text => text.style.display = 'none');
                row.querySelectorAll('.edit-input').forEach(input => input.style.display = 'inline-block');
                row.querySelectorAll('.edit-icon').forEach(icon => icon.style.display = 'none');
                row.querySelectorAll('.fa-check').forEach(btn => btn.parentElement.style.display = 'inline-block');
            });
        });

        // Hide edit inputs on page load
        document.querySelectorAll('.inline-form').forEach(form => {
            form.querySelector('.edit-input').style.display = 'none';
            form.querySelector('.fa-check').parentElement.style.display = 'none';
        });
    </script>
</body>
</html>