<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'double_sports');

    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $rememberMe = isset($_POST['remember-me']);

    $user = $conn->query("SELECT * FROM users WHERE Email = '$email'")->fetch_assoc();

    if ($user && password_verify($password, $user['Password'])) {
        $_SESSION['user_id'] = $user['User_Id'];
        $_SESSION['role'] = $user['Role'];
        $_SESSION['verified'] = $user['Verified'];

        // Update last login
        $conn->query("UPDATE users SET Last_login = NOW() WHERE User_Id = {$user['User_Id']}");

        // Log login attempt
        $conn->query("INSERT INTO audit_logs (User_id, Action) VALUES ({$user['User_Id']}, 'Login Attempt')");

        if ($user['Verified']) {
            // Set cookie once if "Remember Me" is checked
            if ($rememberMe) {
                setcookie('remember_user', $email, time() + (86400 * 30), "/"); // 30 days
            }

            // Normalize role for case-insensitive comparison
            $role = strtolower($user['Role']);

            if ($role === 'admin') {
                header("Location: admin_dashboard.php");
                exit();
            } elseif ($role === 'coach') {
                header("Location: ../coach_dashboard.php");
                exit();
            } else {
                header("Location: ../user_dashboard.php");
                exit();
            }
        } else {
            header("Location: unverified.php");
            exit();
        }
    } else {
        echo "Invalid credentials";
    }
}
?>


<!DOCTYPE html>
<html>

<head>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }

        .logo-container {
            margin-bottom: 20px;
            text-align: center;
        }

        .logo {
            max-width: 180px;
            height: auto;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }

        form {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            width: 320px;
            max-width: 90%;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #4a74b5;
            box-shadow: 0 0 0 2px rgba(74, 116, 181, 0.2);
            outline: none;
        }

        .remember-me {
            display: flex;
            align-items: center;
            margin: 16px 0;
        }

        .remember-me input {
            margin-right: 10px;
            cursor: pointer;
        }

        .remember-me label {
            cursor: pointer;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: #4a74b5;
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            margin-top: 10px;
            transition: background-color 0.2s;
        }

        button:hover {
            background-color: #3a5e95;
        }

        button:active {
            transform: translateY(1px);
        }

        .links-container {
            margin-top: 20px;
        }

        .forgot-password,
        .register-link {
            text-align: center;
            margin-top: 12px;
            font-size: 14px;
        }

        .forgot-password a,
        .register-link a {
            color: #4a74b5;
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-password a:hover,
        .register-link a:hover {
            color: #3a5e95;
            text-decoration: underline;
        }

        .error-message {
            color: #e74c3c;
            text-align: center;
            margin-top: 15px;
            padding: 8px;
            background-color: rgba(231, 76, 60, 0.1);
            border-radius: 4px;
            font-size: 14px;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #777;
        }

        @media (max-width: 480px) {
            form {
                width: 100%;
                padding: 20px;
            }

            .logo {
                max-width: 150px;
            }
        }
    </style>
</head>

<body>
    <h2>Login</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <!-- Remember Me Checkbox -->
        <div class="remember-me">
            <input type="checkbox" id="remember-me" name="remember-me">
            <label for="remember-me">Remember Me</label>
        </div>

        <button type="submit">Login</button>

        <!-- Forgot Password Link -->
        <div class="forgot-password">
            <a href="forgot_password.php">Forgot Password?</a>
        </div>

        <!-- Register Link -->
        <div class="register-link">
            <p>Don't have an account? <a href="register.php">Register</a></p>
        </div>

        <!-- Error Message -->
        <?php if (isset($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
    </form>
</body>

</html>