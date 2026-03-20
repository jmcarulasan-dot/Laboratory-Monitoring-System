<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$msg_type = '';

// Check if student has an active session
$active = $pdo->prepare("SELECT s.*, p.pc_number FROM sessions s JOIN pc_units p ON s.pc_id = p.id WHERE s.user_id = ? AND s.status = 'active'");
$active->execute([$user_id]);
$active_session = $active->fetch();

// Handle Check In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in'])) {
    $pc_id = (int)$_POST['pc_id'];

    // Check if PC is available
    $pc = $pdo->prepare("SELECT * FROM pc_units WHERE id = ? AND status = 'available'");
    $pc->execute([$pc_id]);
    $pc_row = $pc->fetch();

    if (!$pc_row) {
        $message = "This PC is already in use or unavailable. Please choose another.";
        $msg_type = 'error';
    } elseif ($active_session) {
        $message = "You already have an active session on " . $active_session['pc_number'] . ". Please check out first.";
        $msg_type = 'error';
    } else {
        // Start session
        $pdo->prepare("INSERT INTO sessions (user_id, pc_id) VALUES (?, ?)")->execute([$user_id, $pc_id]);
        $pdo->prepare("UPDATE pc_units SET status = 'in_use' WHERE id = ?")->execute([$pc_id]);

        // Mark attendance
        $check = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = CURDATE()");
        $check->execute([$user_id]);
        if (!$check->fetch()) {
            $pdo->prepare("INSERT INTO attendance (user_id, date, status) VALUES (?, CURDATE(), 'present')")->execute([$user_id]);
        }

        header("Location: dashboard.php?msg=checkin");
        exit();
    }
}

// Handle Check Out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_out'])) {
    if ($active_session) {
        $pdo->prepare("UPDATE sessions SET time_out = NOW(), status = 'done' WHERE id = ?")->execute([$active_session['id']]);
        $pdo->prepare("UPDATE pc_units SET status = 'available' WHERE id = ?")->execute([$active_session['pc_id']]);
        header("Location: dashboard.php?msg=checkout");
        exit();
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'checkin') { $message = "✅ Successfully checked in! Your session has started."; $msg_type = 'success'; }
    if ($_GET['msg'] === 'checkout') { $message = "👋 You have checked out. Session ended."; $msg_type = 'success'; }
}

// Re-fetch active session after actions
$active->execute([$user_id]);
$active_session = $active->fetch();

// Get available PCs
$available_pcs = $pdo->query("SELECT * FROM pc_units WHERE status = 'available' ORDER BY pc_number ASC")->fetchAll();

// Student info
$student = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$student->execute([$user_id]);
$student = $student->fetch();

// Recent sessions
$history = $pdo->prepare("
    SELECT s.*, p.pc_number FROM sessions s
    JOIN pc_units p ON s.pc_id = p.id
    WHERE s.user_id = ?
    ORDER BY s.time_in DESC LIMIT 5
");
$history->execute([$user_id]);
$my_history = $history->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | LabSystem</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; min-height: 100vh; display: flex; flex-direction: column; }

        .header { background: #0F136E; padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.3); }
        .header-left h1 { color: #FD070C; font-size: 16px; font-weight: 800; }
        .header-left p { color: rgba(255,255,255,0.7); font-size: 11px; }
        .header-right { display: flex; align-items: center; gap: 16px; }
        .header-right span { color: rgba(255,255,255,0.8); font-size: 13px; }
        .header-right strong { color: #fff; }
        .btn-nav { padding: 7px 16px; background: rgba(255,255,255,0.1); color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-nav:hover { background: rgba(255,255,255,0.2); }
        .btn-logout { padding: 7px 16px; background: #FD070C; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-logout:hover { background: #c0000a; }

        .content { flex: 1; padding: 28px; max-width: 900px; margin: 0 auto; width: 100%; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #e5f9e5; color: #27ae60; border-left: 4px solid #27ae60; }
        .alert-error { background: #ffe5e5; color: #c0392b; border-left: 4px solid #FD070C; }

        .student-info {
            background: #0F136E;
            border-radius: 12px;
            padding: 22px 24px;
            color: #fff;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .student-avatar {
            width: 56px;
            height: 56px;
            background: #FD070C;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .student-details h2 { font-size: 18px; font-weight: 700; }
        .student-details p { font-size: 13px; color: rgba(255,255,255,0.7); margin-top: 3px; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; }

        .card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); overflow: hidden; }
        .card-header { padding: 14px 20px; border-bottom: 1px solid #eee; }
        .card-header h3 { font-size: 15px; color: #0F136E; font-weight: 700; }
        .card-body { padding: 20px; }

        /* Active session display */
        .active-session-box {
            background: #e5f9e5;
            border: 2px solid #27ae60;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
        .active-session-box .pc-big { font-size: 36px; font-weight: 900; color: #0F136E; }
        .active-session-box .since { font-size: 13px; color: #555; margin: 6px 0 16px; }
        .btn-checkout {
            padding: 10px 28px;
            background: #FD070C;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-checkout:hover { background: #c0000a; }

        /* PC selector */
        .pc-select {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            margin-bottom: 14px;
            outline: none;
        }
        .pc-select:focus { border-color: #0F136E; }
        .btn-checkin {
            width: 100%;
            padding: 11px;
            background: #0F136E;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-checkin:hover { background: #0a0f55; }
        .no-pc { color: #aaa; font-size: 13px; text-align: center; padding: 10px 0; }

        /* History table */
        table { width: 100%; border-collapse: collapse; }
        th { background: #0F136E; color: #fff; padding: 9px 14px; font-size: 11px; text-align: left; font-weight: 600; text-transform: uppercase; }
        td { padding: 10px 14px; font-size: 13px; color: #444; border-bottom: 1px solid #f0f0f0; }
        tr:last-child td { border-bottom: none; }

        .badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-active { background: #e5f9e5; color: #27ae60; }
        .badge-done { background: #f0f0f0; color: #888; }

        .footer { background: #0F136E; color: rgba(255,255,255,0.5); text-align: center; padding: 12px; font-size: 12px; }
    </style>
</head>
<body>

<div class="header">
    <div class="header-left">
        <h1>ACLC COLLEGE OF MANDAUE</h1>
        <p>Laboratory Attendance & PC Monitoring System</p>
    </div>
    <div class="header-right">
        <span>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></span>
        <a href="/LabSystem/student/profile.php" class="btn-nav">👤 My Profile</a>
        <a href="/LabSystem/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="content">
    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <div class="student-info">
        <div class="student-avatar"><?= strtoupper(substr($student['full_name'], 0, 1)) ?></div>
        <div class="student-details">
            <h2><?= htmlspecialchars($student['full_name']) ?></h2>
            <p>
                <?= htmlspecialchars($student['student_no'] ?? 'No Student No.') ?> &nbsp;|&nbsp;
                <?= htmlspecialchars($student['course'] ?? '') ?> - <?= htmlspecialchars($student['year_level'] ?? '') ?> &nbsp;|&nbsp;
                Section: <?= htmlspecialchars($student['section'] ?? '—') ?>
            </p>
        </div>
    </div>

    <div class="grid-2">
        <!-- Current Session / Check In -->
        <div class="card">
            <div class="card-header">
                <h3><?= $active_session ? '🟢 Active Session' : '🖥️ Check In to a PC' ?></h3>
            </div>
            <div class="card-body">
                <?php if ($active_session): ?>
                    <div class="active-session-box">
                        <div class="pc-big"><?= htmlspecialchars($active_session['pc_number']) ?></div>
                        <div class="since">Session started at <?= date('h:i A', strtotime($active_session['time_in'])) ?></div>
                        <form method="POST">
                            <button type="submit" name="check_out" class="btn-checkout">Check Out</button>
                        </form>
                    </div>
                <?php else: ?>
                    <?php if (empty($available_pcs)): ?>
                        <div class="no-pc">No PCs available at the moment.</div>
                    <?php else: ?>
                        <form method="POST">
                            <select name="pc_id" class="pc-select" required>
                                <option value="">-- Select a PC --</option>
                                <?php foreach ($available_pcs as $pc): ?>
                                    <option value="<?= $pc['id'] ?>"><?= htmlspecialchars($pc['pc_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="check_in" class="btn-checkin">✅ Check In</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Today's Status -->
        <div class="card">
            <div class="card-header"><h3>📅 Today's Summary</h3></div>
            <div class="card-body">
                <?php
                $today_att = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()");
                $today_att->execute([$user_id]);
                $today_att = $today_att->fetch();

                $today_sessions = $pdo->prepare("SELECT COUNT(*) FROM sessions WHERE user_id = ? AND DATE(time_in) = CURDATE()");
                $today_sessions->execute([$user_id]);
                $today_count = $today_sessions->fetchColumn();
                ?>
                <p style="font-size:14px; color:#333; margin-bottom:12px;">
                    <strong>Attendance:</strong>
                    <?php if ($today_att): ?>
                        <span style="color:#27ae60; font-weight:700;">✅ Present</span>
                    <?php else: ?>
                        <span style="color:#aaa;">Not yet recorded</span>
                    <?php endif; ?>
                </p>
                <p style="font-size:14px; color:#333; margin-bottom:12px;">
                    <strong>Sessions Today:</strong> <?= $today_count ?>
                </p>
                <p style="font-size:14px; color:#333;">
                    <strong>Date:</strong> <?= date('F d, Y') ?>
                </p>
            </div>
        </div>
    </div>

    <!-- My Recent Sessions -->
    <div class="card">
        <div class="card-header"><h3>📊 My Recent Sessions</h3></div>
        <table>
            <thead>
                <tr>
                    <th>PC</th>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Duration</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($my_history)): ?>
                    <tr><td colspan="6" style="text-align:center; color:#aaa; padding:20px;">No sessions yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($my_history as $row): ?>
                    <?php
                        $dur = '—';
                        if ($row['time_out']) {
                            $diff = strtotime($row['time_out']) - strtotime($row['time_in']);
                            $hrs = floor($diff / 3600);
                            $mins = floor(($diff % 3600) / 60);
                            $dur = ($hrs > 0 ? "{$hrs}h " : '') . "{$mins}m";
                        }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['pc_number']) ?></td>
                        <td><?= date('M d, Y', strtotime($row['time_in'])) ?></td>
                        <td><?= date('h:i A', strtotime($row['time_in'])) ?></td>
                        <td><?= $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '—' ?></td>
                        <td><?= $dur ?></td>
                        <td><span class="badge <?= $row['status'] === 'active' ? 'badge-active' : 'badge-done' ?>"><?= ucfirst($row['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="footer">&copy; <?= date('Y') ?> ACLC College of Mandaue. All rights reserved.</div>

</body>
</html>