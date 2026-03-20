<?php
session_start();
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name   = trim($_POST['full_name']);
    $student_no  = trim($_POST['student_no']);
    $email       = trim($_POST['email']);
    $course      = trim($_POST['course']);
    $year_level  = trim($_POST['year_level']);
    $section     = trim($_POST['section']);
    $password    = $_POST['password'];
    $confirm     = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (student_no, full_name, email, password, role, course, year_level, section) VALUES (?, ?, ?, ?, 'student', ?, ?, ?)");
            $stmt->execute([$student_no, $full_name, $email, $hashed, $course, $year_level, $section]);
            $success = "Account created successfully! You can now log in.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | LabSystem - ACLC Mandaue</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: #0F136E;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .header-text h1 { color: #FD070C; font-size: 18px; font-weight: 800; letter-spacing: 1px; }
        .header-text p { color: #fff; font-size: 12px; opacity: 0.85; }

        .main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .register-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 500px;
            overflow: hidden;
        }

        .card-header {
            background: #0F136E;
            padding: 24px 30px;
            text-align: center;
        }
        .card-header h2 { color: #fff; font-size: 22px; font-weight: 700; }
        .card-header p { color: rgba(255,255,255,0.75); font-size: 13px; margin-top: 4px; }

        .card-body { padding: 30px; }

        .error-msg {
            background: #ffe5e5;
            border-left: 4px solid #FD070C;
            color: #c0392b;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .success-msg {
            background: #e5f9e5;
            border-left: 4px solid #27ae60;
            color: #1e8449;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s;
        }
        .form-group input:focus,
        .form-group select:focus { border-color: #0F136E; }

        .btn-register {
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
        }
        .btn-register:hover { background: #c0000a; }

        .login-link {
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
            color: #666;
        }
        .login-link a { color: #0F136E; font-weight: 600; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }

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
    <div class="register-card">
        <div class="card-header">
            <h2>Create Account</h2>
            <p>Student Registration</p>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success-msg"><?= $success ?> <a href="login.php">Login now</a></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="e.g. Juan Dela Cruz" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Student No.</label>
                        <input type="text" name="student_no" placeholder="e.g. C26-01-0001">
                    </div>
                    <div class="form-group">
                        <label>Course</label>
                        <select name="course">
                            <option value="">-- Select --</option>
                            <option value="BSIT">BSIT</option>
                            <option value="BSCS">BSCS</option>
                            <option value="BSBA">BSBA</option>
                            <option value="BSHM">BSHM</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Year Level</label>
                        <select name="year_level">
                            <option value="">-- Select --</option>
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Section</label>
                        <input type="text" name="section" placeholder="e.g. IT22F">
                    </div>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Create password" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Repeat password" required>
                    </div>
                </div>

                <button type="submit" class="btn-register">REGISTER</button>
            </form>

            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>
</div>

<div class="footer">
    &copy; <?= date('Y') ?> ACLC College of Mandaue. All rights reserved.
</div>

</body>
</html>
