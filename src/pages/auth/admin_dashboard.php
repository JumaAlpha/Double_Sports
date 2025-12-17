<?php
session_start();

require '../../assets/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin' || !$_SESSION['verified']) {
    header("Location: login.php");
    exit();
}

// Handle verification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE users SET Verified = 1 WHERE User_Id = :user_id");
        $stmt->execute(['user_id' => $userId]);

        $stmt = $conn->prepare("UPDATE verification_petitions SET Status = 'approved' WHERE User_Id = :user_id");
        $stmt->execute(['user_id' => $userId]);
    } else {
        $stmt = $conn->prepare("UPDATE verification_petitions SET Status = 'denied' WHERE User_Id = :user_id");
        $stmt->execute(['user_id' => $userId]);
    }

    // Log admin action
    $stmt = $conn->prepare("INSERT INTO audit_logs (User_id, Action) VALUES (:admin_id, :action)");
    $stmt->execute([
        'admin_id' => $_SESSION['user_id'],
        'action' => "Verification $action for user $userId"
    ]);
}

// Fetch pending petitions
$petitions = $conn->query("SELECT * FROM verification_petitions WHERE Status = 'pending'")->fetchAll(PDO::FETCH_ASSOC);
$unverifiedUsers = $conn->query("SELECT * FROM users WHERE Verified = 0")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>

<head>
    <style>
        body {
            font-family: 'Poppins', Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #000;
            color: white;
            padding: 15px 0;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-content {
            display: flex;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            max-height: 50px;
            margin-right: 20px;
        }

        .user-info {
            margin-left: auto;
            padding-right: 20px;
            text-align: right;
        }

        h2 {
            color: #333;
            margin: 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #4a74b5;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            margin-top: 0;
            color: #4a74b5;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }

        .petitions {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .petition {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            flex-direction: column;
        }

        .petition:last-child {
            border-bottom: none;
        }

        .petition-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .user-details {
            font-weight: 500;
        }

        .user-role {
            background-color: #e8f0fe;
            color: #4a74b5;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin-left: 10px;
        }

        .message-box {
            background-color: #f9f9f9;
            padding: 10px 15px;
            border-radius: 6px;
            margin: 10px 0;
            font-style: italic;
            color: #555;
        }

        .petition form,
        .user form {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 10px;
        }

        button {
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        button[value="approve"] {
            background-color: #4a74b5;
            color: white;
        }

        button[value="approve"]:hover {
            background-color: #3a5e95;
        }

        button[value="deny"] {
            background-color: #e74c3c;
            color: white;
        }

        button[value="deny"]:hover {
            background-color: #c0392b;
        }

        .user {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .user table {
            width: 100%;
            border-collapse: collapse;
        }

        .user td {
            padding: 10px;
            vertical-align: middle;
        }

        .user td:last-child {
            text-align: right;
            white-space: nowrap;
        }

        .no-petitions {
            text-align: center;
            padding: 30px;
            color: #777;
            font-style: italic;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px 0;
            border-top: 1px solid #eee;
            color: #777;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .petition {
                flex-direction: column;
            }

            .petition-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .petition form {
                justify-content: flex-start;
            }

            .user td {
                display: block;
                width: 100%;
            }

            .user td:last-child {
                text-align: left;
                padding-top: 5px;
            }
        }
    </style>
</head>

<body>
    <h2>Admin Dashboard</h2>
    <div class="petitions">
        <?php foreach ($petitions as $petition): ?>
            <div class="petition">
                <?php
                $stmt = $conn->prepare("SELECT * FROM users WHERE User_Id = :user_id");
                $stmt->execute(['user_id' => $petition['User_Id']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                echo "User: {$user['First_Name']} {$user['Last_Name']} ({$user['Role']})<br>";
                echo "Message: {$petition['Message']}<br>";
                ?>
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['User_Id']) ?>">
                    <button type="submit" name="action" value="approve">Approve</button>
                    <button type="submit" name="action" value="deny">Deny</button>
                </form>
            </div>
        <?php endforeach; ?>
        <?php foreach ($unverifiedUsers as $user): ?>
            <div class="user">
                <table>
                    <tr>
                        <td> <?= "{$user['First_Name']} {$user['Last_Name']} ({$user['Role']})" ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['User_Id']) ?>">
                                <button type="submit" name="action" value="approve">Approve</button>
                                <button type="submit" name="action" value="deny">Deny</button>
                            </form>
                    </tr>
                </table>
            <?php endforeach; ?>
        </div>
</body>

</html>