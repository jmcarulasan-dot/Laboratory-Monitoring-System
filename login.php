<?php
session_start();
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];

        if ($user['role'] === 'teacher') {
            header("Location: teacher/dashboard.php");
        } else {
            header("Location: student/dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | LabSystem - ACLC Mandaue</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ACLC Header */
        .header {
            background: #0F136E;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .header-text h1 {
            color: #FD070C;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1px;
        }
        .header-text p {
            color: #ffffff;
            font-size: 12px;
            opacity: 0.85;
        }

        /* Main */
        .main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .login-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }

        .login-card-header {
            background: #0F136E;
            padding: 28px 30px;
            text-align: center;
        }
        .login-card-header h2 {
            color: #fff;
            font-size: 22px;
            font-weight: 700;
        }
        .login-card-header p {
            color: rgba(255,255,255,0.75);
            font-size: 13px;
            margin-top: 4px;
        }

        .login-card-body {
            padding: 30px;
        }

        .error-msg {
            background: #ffe5e5;
            border-left: 4px solid #FD070C;
            color: #c0392b;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            transition: border 0.2s;
            outline: none;
        }
        .form-group input:focus {
            border-color: #0F136E;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: #FD070C;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 0.5px;
        }
        .btn-login:hover { background: #c0000a; }

        .register-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #666;
        }
        .register-link a {
            color: #0F136E;
            font-weight: 600;
            text-decoration: none;
        }
        .register-link a:hover { text-decoration: underline; }

        .footer {
            background: #0F136E;
            color: rgba(255,255,255,0.6);
            text-align: center;
            padding: 12px;
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="header">
    <div class="header-text">
        <h1>ACLC COLLEGE OF MANDAUE</h1>
        <p>Laboratory Attendance & PC Monitoring System</p>
    </div>
</div>

<div class="main">
    <div class="login-card">
        <div class="login-card-header">
            <h2>Welcome Back</h2>
            <p>Sign in to your account to continue</p>
        </div>
        <div class="login-card-body">
            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-login">LOGIN</button>
            </form>

            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>
</div>

<div class="footer">
    &copy; <?= date('Y') ?> ACLC College of Mandaue. All rights reserved.
</div>

</body>
</html>
