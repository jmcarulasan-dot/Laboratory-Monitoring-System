<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$selected_date = $_GET['date'] ?? date('Y-m-d');

$attendance = $pdo->prepare("
    SELECT a.*, u.full_name, u.student_no, u.course, u.section
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    WHERE a.date = ?
    ORDER BY u.full_name ASC
");
$attendance->execute([$selected_date]);
$records = $attendance->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance | LabSystem</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; display: flex; min-height: 100vh; }
        .sidebar { width: 240px; background: #0F136E; min-height: 100vh; display: flex; flex-direction: column; position: fixed; top: 0; left: 0; }
        .sidebar-logo { padding: 20px 18px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logo h2 { color: #FD070C; font-size: 15px; font-weight: 800; }
        .sidebar-logo p { color: rgba(255,255,255,0.65); font-size: 11px; margin-top: 3px; }
        .sidebar-menu { padding: 16px 0; flex: 1; }
        .menu-label { color: rgba(255,255,255,0.4); font-size: 10px; font-weight: 700; letter-spacing: 1.5px; padding: 10px 18px 6px; text-transform: uppercase; }
        .menu-item { display: flex; align-items: center; gap: 10px; padding: 11px 18px; color: rgba(255,255,255,0.75); text-decoration: none; font-size: 14px; transition: all 0.2s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.08); color: #fff; border-left-color: #FD070C; }
        .sidebar-footer { padding: 16px 18px; border-top: 1px solid rgba(255,255,255,0.1); }
        .sidebar-footer a { display: flex; align-items: center; gap: 8px; color: rgba(255,255,255,0.65); text-decoration: none; font-size: 13px; }
        .sidebar-footer a:hover { color: #FD070C; }

        .main { margin-left: 240px; flex: 1; }
        .topbar { background: #fff; padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .topbar h1 { font-size: 18px; color: #0F136E; font-weight: 700; }
        .topbar-user { font-size: 13px; color: #555; }
        .topbar-user strong { color: #0F136E; }

        .content { padding: 28px; }

        .filter-bar {
            background: #fff;
            padding: 16px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .filter-bar label { font-size: 13px; font-weight: 600; color: #333; }
        .filter-bar input[type="date"] {
            padding: 8px 12px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }
        .filter-bar input:focus { border-color: #0F136E; }
        .btn-filter {
            padding: 8px 18px;
            background: #0F136E;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-filter:hover { background: #0a0f55; }

        .section-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); overflow: hidden; }
        .section-header { padding: 16px 20px; border-bottom: 1px solid #eee; display: flex; align-items: center; justify-content: space-between; }
        .section-header h2 { font-size: 15px; color: #0F136E; font-weight: 700; }
        .section-header span { font-size: 12px; color: #888; }

        table { width: 100%; border-collapse: collapse; }
        th { background: #0F136E; color: #fff; padding: 10px 16px; font-size: 12px; text-align: left; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 11px 16px; font-size: 13px; color: #444; border-bottom: 1px solid #f0f0f0; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f9; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-present { background: #e5f9e5; color: #27ae60; }
        .badge-absent { background: #ffe5e5; color: #FD070C; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo">
        <h2>ACLC MANDAUE</h2>
        <p>Lab Monitoring System</p>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-label">Main</div>
        <a href="dashboard.php" class="menu-item"><span>🏠</span> Dashboard</a>
        <a href="current_session.php" class="menu-item"><span>🖥️</span> Current Session</a>
        <a href="attendance.php" class="menu-item active"><span>📋</span> Attendance</a>
        <a href="history.php" class="menu-item"><span>📊</span> Usage History</a>
        <div class="menu-label">Manage</div>
        <a href="manage_students.php" class="menu-item"><span>👥</span> Students</a>
    </nav>
    <div class="sidebar-footer">
        <a href="/LabSystem/logout.php">🚪 Logout</a>
    </div>
</div>

<div class="main">
    <div class="topbar">
        <h1>Attendance</h1>
        <div class="topbar-user">Logged in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></div>
    </div>

    <div class="content">
        <form method="GET" class="filter-bar">
            <label>Select Date:</label>
            <input type="date" name="date" value="<?= htmlspecialchars($selected_date) ?>">
            <button type="submit" class="btn-filter">View</button>
        </form>

        <div class="section-card">
            <div class="section-header">
                <h2>Attendance — <?= date('F d, Y', strtotime($selected_date)) ?></h2>
                <span><?= count($records) ?> record(s)</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Student No.</th>
                        <th>Course</th>
                        <th>Section</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="6" style="text-align:center; color:#aaa; padding:30px;">No attendance records for this date.</td></tr>
                    <?php else: ?>
                        <?php foreach ($records as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['student_no'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['course'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['section'] ?? '—') ?></td>
                            <td>
                                <span class="badge badge-<?= $row['status'] ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
