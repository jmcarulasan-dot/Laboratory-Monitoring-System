<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

// Stats
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$active_sessions = $pdo->query("SELECT COUNT(*) FROM sessions WHERE status = 'active'")->fetchColumn();
$total_pcs = $pdo->query("SELECT COUNT(*) FROM pc_units")->fetchColumn();
$pcs_in_use = $pdo->query("SELECT COUNT(*) FROM pc_units WHERE status = 'in_use'")->fetchColumn();
$today_attendance = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = CURDATE()")->fetchColumn();

// Recent sessions
$recent = $pdo->query("
    SELECT s.*, u.full_name, u.student_no, p.pc_number
    FROM sessions s
    JOIN users u ON s.user_id = u.id
    JOIN pc_units p ON s.pc_id = p.id
    ORDER BY s.time_in DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard | LabSystem</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background: #0F136E;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
        }
        .sidebar-logo {
            padding: 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-logo h2 { color: #FD070C; font-size: 15px; font-weight: 800; letter-spacing: 1px; }
        .sidebar-logo p { color: rgba(255,255,255,0.65); font-size: 11px; margin-top: 3px; }

        .sidebar-menu { padding: 16px 0; flex: 1; }
        .menu-label {
            color: rgba(255,255,255,0.4);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 10px 18px 6px;
            text-transform: uppercase;
        }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 18px;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .menu-item:hover, .menu-item.active {
            background: rgba(255,255,255,0.08);
            color: #fff;
            border-left-color: #FD070C;
        }
        .menu-item span { font-size: 16px; }

        .sidebar-footer {
            padding: 16px 18px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            font-size: 13px;
        }
        .sidebar-footer a:hover { color: #FD070C; }

        /* Main Content */
        .main { margin-left: 240px; flex: 1; display: flex; flex-direction: column; }

        .topbar {
            background: #fff;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .topbar h1 { font-size: 18px; color: #0F136E; font-weight: 700; }
        .topbar-user { font-size: 13px; color: #555; }
        .topbar-user strong { color: #0F136E; }

        .content { padding: 28px; }

        /* Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            border-left: 4px solid #0F136E;
        }
        .stat-card.red { border-left-color: #FD070C; }
        .stat-card.green { border-left-color: #27ae60; }
        .stat-card.orange { border-left-color: #e67e22; }
        .stat-card h3 { font-size: 28px; font-weight: 800; color: #0F136E; }
        .stat-card.red h3 { color: #FD070C; }
        .stat-card.green h3 { color: #27ae60; }
        .stat-card.orange h3 { color: #e67e22; }
        .stat-card p { font-size: 12px; color: #888; margin-top: 4px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Table */
        .section-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            overflow: hidden;
        }
        .section-header {
            padding: 16px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .section-header h2 { font-size: 15px; color: #0F136E; font-weight: 700; }
        .section-header a {
            font-size: 12px;
            color: #FD070C;
            text-decoration: none;
            font-weight: 600;
        }

        table { width: 100%; border-collapse: collapse; }
        th {
            background: #0F136E;
            color: #fff;
            padding: 10px 16px;
            font-size: 12px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td { padding: 11px 16px; font-size: 13px; color: #444; border-bottom: 1px solid #f0f0f0; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f9; }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-active { background: #e5f9e5; color: #27ae60; }
        .badge-done { background: #f0f0f0; color: #888; }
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
        <a href="dashboard.php" class="menu-item active"><span>🏠</span> Dashboard</a>
        <a href="current_session.php" class="menu-item"><span>🖥️</span> Current Session</a>
        <a href="attendance.php" class="menu-item"><span>📋</span> Attendance</a>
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
        <h1>Dashboard</h1>
        <div class="topbar-user">Logged in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></div>
    </div>

    <div class="content">
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?= $total_pcs ?></h3>
                <p>Total PC Units</p>
            </div>
            <div class="stat-card red">
                <h3><?= $pcs_in_use ?></h3>
                <p>PCs In Use</p>
            </div>
            <div class="stat-card green">
                <h3><?= $active_sessions ?></h3>
                <p>Active Sessions</p>
            </div>
            <div class="stat-card orange">
                <h3><?= $total_students ?></h3>
                <p>Registered Students</p>
            </div>
            <div class="stat-card">
                <h3><?= $today_attendance ?></h3>
                <p>Present Today</p>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <h2>Recent Sessions</h2>
                <a href="history.php">View All →</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Student No.</th>
                        <th>PC</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent)): ?>
                        <tr><td colspan="6" style="text-align:center; color:#aaa; padding:30px;">No sessions yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['student_no'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['pc_number']) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($row['time_in'])) ?></td>
                            <td><?= $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '—' ?></td>
                            <td>
                                <span class="badge <?= $row['status'] === 'active' ? 'badge-active' : 'badge-done' ?>">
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
