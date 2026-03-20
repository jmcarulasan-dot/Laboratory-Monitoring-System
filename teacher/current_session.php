<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

// Get all PCs with their current active session user (if any)
$pcs = $pdo->query("
    SELECT p.*, 
           u.full_name, u.student_no, u.section, u.course,
           s.id AS session_id, s.time_in
    FROM pc_units p
    LEFT JOIN sessions s ON p.id = s.pc_id AND s.status = 'active'
    LEFT JOIN users u ON s.user_id = u.id
    ORDER BY p.pc_number ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Session | LabSystem</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; display: flex; min-height: 100vh; }

        .sidebar { width: 240px; background: #0F136E; min-height: 100vh; display: flex; flex-direction: column; position: fixed; top: 0; left: 0; }
        .sidebar-logo { padding: 20px 18px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logo h2 { color: #FD070C; font-size: 15px; font-weight: 800; letter-spacing: 1px; }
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

        .legend {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #555; }
        .legend-dot { width: 14px; height: 14px; border-radius: 50%; }
        .dot-available { background: #27ae60; }
        .dot-inuse { background: #FD070C; }

        .pc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 16px;
        }

        .pc-card {
            background: #fff;
            border-radius: 10px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            border-top: 4px solid #27ae60;
            transition: transform 0.15s;
        }
        .pc-card:hover { transform: translateY(-2px); }
        .pc-card.in-use { border-top-color: #FD070C; }

        .pc-number {
            font-size: 16px;
            font-weight: 800;
            color: #0F136E;
            margin-bottom: 10px;
        }

        .pc-status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .status-available { background: #e5f9e5; color: #27ae60; }
        .status-inuse { background: #ffe5e5; color: #FD070C; }

        .pc-student { font-size: 13px; color: #333; font-weight: 600; }
        .pc-meta { font-size: 11px; color: #888; margin-top: 3px; }
        .pc-time { font-size: 11px; color: #0F136E; margin-top: 6px; font-weight: 600; }

        .auto-refresh { font-size: 12px; color: #aaa; margin-bottom: 16px; }
    </style>
    <script>
        // Auto refresh every 30 seconds
        setTimeout(() => location.reload(), 30000);
        let count = 30;
        setInterval(() => {
            count--;
            const el = document.getElementById('countdown');
            if (el) el.textContent = count;
            if (count <= 0) count = 30;
        }, 1000);
    </script>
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
        <a href="current_session.php" class="menu-item active"><span>🖥️</span> Current Session</a>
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
        <h1>Current Session</h1>
        <div class="topbar-user">Logged in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></div>
    </div>

    <div class="content">
        <div class="auto-refresh">🔄 Auto-refreshes in <span id="countdown">30</span> seconds</div>

        <div class="legend">
            <div class="legend-item"><div class="legend-dot dot-available"></div> Available</div>
            <div class="legend-item"><div class="legend-dot dot-inuse"></div> In Use</div>
        </div>

        <div class="pc-grid">
            <?php foreach ($pcs as $pc): ?>
            <div class="pc-card <?= $pc['status'] === 'in_use' ? 'in-use' : '' ?>">
                <div class="pc-number">🖥️ <?= htmlspecialchars($pc['pc_number']) ?></div>
                <div class="pc-status <?= $pc['status'] === 'in_use' ? 'status-inuse' : 'status-available' ?>">
                    <?= $pc['status'] === 'in_use' ? 'In Use' : 'Available' ?>
                </div>
                <?php if ($pc['status'] === 'in_use'): ?>
                    <div class="pc-student"><?= htmlspecialchars($pc['full_name']) ?></div>
                    <div class="pc-meta"><?= htmlspecialchars($pc['student_no'] ?? '—') ?> | <?= htmlspecialchars($pc['section'] ?? '—') ?></div>
                    <div class="pc-time">⏱ Since: <?= date('h:i A', strtotime($pc['time_in'])) ?></div>
                <?php else: ?>
                    <div class="pc-meta" style="color:#bbb;">No user logged in</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</body>
</html>
