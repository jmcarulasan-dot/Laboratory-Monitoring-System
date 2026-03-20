<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$search = $_GET['search'] ?? '';
$date = $_GET['date'] ?? '';

$query = "
    SELECT s.*, u.full_name, u.student_no, u.section, p.pc_number
    FROM sessions s
    JOIN users u ON s.user_id = u.id
    JOIN pc_units p ON s.pc_id = p.id
    WHERE 1=1
";
$params = [];

if ($search) {
    $query .= " AND (u.full_name LIKE ? OR u.student_no LIKE ? OR p.pc_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($date) {
    $query .= " AND DATE(s.time_in) = ?";
    $params[] = $date;
}

$query .= " ORDER BY s.time_in DESC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Usage History | LabSystem</title>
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
        .filter-bar { background: #fff; padding: 16px 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); margin-bottom: 20px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .filter-bar label { font-size: 13px; font-weight: 600; color: #333; }
        .filter-bar input { padding: 8px 12px; border: 1.5px solid #ddd; border-radius: 7px; font-size: 14px; outline: none; }
        .filter-bar input:focus { border-color: #0F136E; }
        .btn-filter { padding: 8px 18px; background: #0F136E; color: #fff; border: none; border-radius: 7px; font-size: 13px; font-weight: 600; cursor: pointer; }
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
        .badge-active { background: #e5f9e5; color: #27ae60; }
        .badge-done { background: #f0f0f0; color: #888; }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-logo"><h2>ACLC MANDAUE</h2><p>Lab Monitoring System</p></div>
    <nav class="sidebar-menu">
        <div class="menu-label">Main</div>
        <a href="dashboard.php" class="menu-item"><span>🏠</span> Dashboard</a>
        <a href="current_session.php" class="menu-item"><span>🖥️</span> Current Session</a>
        <a href="attendance.php" class="menu-item"><span>📋</span> Attendance</a>
        <a href="history.php" class="menu-item active"><span>📊</span> Usage History</a>
        <div class="menu-label">Manage</div>
        <a href="manage_students.php" class="menu-item"><span>👥</span> Students</a>
    </nav>
    <div class="sidebar-footer"><a href="/LabSystem/logout.php">🚪 Logout</a></div>
</div>
<div class="main">
    <div class="topbar">
        <h1>Usage History</h1>
        <div class="topbar-user">Logged in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></div>
    </div>
    <div class="content">
        <form method="GET" class="filter-bar">
            <label>Search:</label>
            <input type="text" name="search" placeholder="Name, Student No., PC..." value="<?= htmlspecialchars($search) ?>">
            <label>Date:</label>
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
            <button type="submit" class="btn-filter">Filter</button>
            <a href="history.php" style="font-size:13px; color:#FD070C; text-decoration:none;">Clear</a>
        </form>
        <div class="section-card">
            <div class="section-header">
                <h2>All Sessions</h2>
                <span><?= count($logs) ?> record(s)</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Student No.</th>
                        <th>Section</th>
                        <th>PC</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="9" style="text-align:center; color:#aaa; padding:30px;">No records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $i => $row): ?>
                        <?php
                            $duration = '—';
                            if ($row['time_out']) {
                                $diff = strtotime($row['time_out']) - strtotime($row['time_in']);
                                $hrs = floor($diff / 3600);
                                $mins = floor(($diff % 3600) / 60);
                                $duration = ($hrs > 0 ? "{$hrs}h " : '') . "{$mins}m";
                            }
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['student_no'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['section'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['pc_number']) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($row['time_in'])) ?></td>
                            <td><?= $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '—' ?></td>
                            <td><?= $duration ?></td>
                            <td><span class="badge <?= $row['status'] === 'active' ? 'badge-active' : 'badge-done' ?>"><?= ucfirst($row['status']) ?></span></td>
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
