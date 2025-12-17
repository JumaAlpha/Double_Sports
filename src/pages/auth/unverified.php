<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Double Sports - Account Verification</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            color: #333;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background-color: #000;
            text-align: center;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        
        .logo {
            max-width: 250px;
            margin: 0 auto;
        }
        
        h2 {
            color: #333;
            text-align: center;
            margin-bottom: 15px;
        }
        
        .welcome-message {
            background-color: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .welcome-message h3 {
            color: #4a74b5;
            margin-top: 0;
        }
        
        form {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        textarea {
            width: 100%;
            min-height: 150px;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            font-family: inherit;
            box-sizing: border-box;
        }
        
        textarea:focus {
            outline: none;
            border-color: #4a74b5;
            box-shadow: 0 0 0 2px rgba(74, 116, 181, 0.2);
        }
        
        button {
            background-color: #4a74b5;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.2s;
            width: 100%;
        }
        
        button:hover {
            background-color: #3a5e95;
        }
        
        button:active {
            transform: translateY(1px);
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 12px;
            color: #777;
        }
    </style>
</head>
<body>
    <?php
    session_start();
    require '../../assets/config.php'; // Ensure correct path

    if (!isset($_SESSION['user_id']) || $_SESSION['verified']) {
        header("Location: login.php");
        exit();
    }

    $message = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $requestMessage = htmlspecialchars($_POST['message']); // Prevent XSS

        // Insert verification petition using prepared statement
        $stmt = $conn->prepare("INSERT INTO verification_petitions (User_Id, Message) VALUES (:user_id, :message)");
        $stmt->execute([
            'user_id' => $_SESSION['user_id'],
            'message' => $requestMessage
        ]);

        // Log petition
        $stmt = $conn->prepare("INSERT INTO audit_logs (User_id, Action) VALUES (:user_id, 'Verification Petition Submitted')");
        $stmt->execute([
            'user_id' => $_SESSION['user_id']
        ]);

        $message = "Your verification request has been submitted successfully. Our team will review it shortly.";
    }
    ?>

    <div class="header" style="position: sticky; top: 0;">
        <img src="../../assets/images/logo.png" alt="Double Sports Logo" class="logo">
    </div>

    <div class="container" >
        <?php if ($message): ?>
            <div class="welcome-message" style="text-align: center; color: #4a74b5; font-weight: bold;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="welcome-message">
            <h3>Welcome to Double Sports!</h3>
            <p>Thank you for registering with Double Sports System, your ultimate destination for secure and efficient Athletes' Performance Data Management.</p>
            <p>Before you can access all our features, we need to verify your account. This helps us maintain a secure environment for all our users.</p>
            <p>Please submit your verification request below and our team will review it as soon as possible, typically within 24-48 hours.</p>
        </div>

        <form method="POST">
            <h2>Account Verification Request</h2>
            <textarea name="message" placeholder="Submit your petition.." required></textarea>
            <button type="submit">Submit Verification Request</button>
        </form>

        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> Double Sports - SPORTS.PERFORMANCE.TRACK</p>
        </div>
    </div>
</body>
</html>