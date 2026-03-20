<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /LabSystem/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$msg_type = '';

// Fetch current student data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update Nickname
    if (isset($_POST['update_profile'])) {
        $nickname = trim($_POST['nickname']);
        $pdo->prepare("UPDATE users SET nickname = ? WHERE id = ?")->execute([$nickname, $user_id]);
        $_SESSION['nickname'] = $nickname;
        $message = "✅ Nickname updated successfully!";
        $msg_type = 'success';
    }

    // Update Password
    if (isset($_POST['update_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (!password_verify($current, $student['password'])) {
            $message = "❌ Current password is incorrect.";
            $msg_type = 'error';
        } elseif ($new !== $confirm) {
            $message = "❌ New passwords do not match.";
            $msg_type = 'error';
        } elseif (strlen($new) < 6) {
            $message = "❌ Password must be at least 6 characters.";
            $msg_type = 'error';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
            $message = "✅ Password changed successfully!";
            $msg_type = 'success';
        }
    }

    // Update Profile Picture
    if (isset($_POST['update_pic']) && isset($_FILES['profile_pic'])) {
        $file = $_FILES['profile_pic'];
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($file['type'], $allowed)) {
            $message = "❌ Only JPG, PNG, GIF, or WEBP images are allowed.";
            $msg_type = 'error';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $message = "❌ Image must be less than 2MB.";
            $msg_type = 'error';
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'student_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Delete old profile pic if exists
                if ($student['profile_pic'] && file_exists('../uploads/' . $student['profile_pic'])) {
                    unlink('../uploads/' . $student['profile_pic']);
                }
                $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?")->execute([$filename, $user_id]);
                $message = "✅ Profile picture updated!";
                $msg_type = 'success';
            } else {
                $message = "❌ Failed to upload image. Make sure the uploads folder exists.";
                $msg_type = 'error';
            }
        }
    }

    // Re-fetch updated data
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
}

$display_name = $student['nickname'] ?: $student['full_name'];
$profile_pic_url = $student['profile_pic'] ? '/LabSystem/uploads/' . $student['profile_pic'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | LabSystem</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; min-height: 100vh; display: flex; flex-direction: column; }

        .header { background: #0F136E; padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.3); }
        .header-left h1 { color: #FD070C; font-size: 16px; font-weight: 800; }
        .header-left p { color: rgba(255,255,255,0.7); font-size: 11px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .header-right span { color: rgba(255,255,255,0.8); font-size: 13px; }
        .header-right strong { color: #fff; }
        .btn-nav { padding: 7px 16px; background: rgba(255,255,255,0.1); color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-nav:hover { background: rgba(255,255,255,0.2); }
        .btn-logout { padding: 7px 16px; background: #FD070C; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-logout:hover { background: #c0000a; }

        .content { flex: 1; padding: 28px; max-width: 800px; margin: 0 auto; width: 100%; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #e5f9e5; color: #27ae60; border-left: 4px solid #27ae60; }
        .alert-error { background: #ffe5e5; color: #c0392b; border-left: 4px solid #FD070C; }

        /* Profile Header Card */
        .profile-header {
            background: #0F136E;
            border-radius: 12px;
            padding: 28px;
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 24px;
        }
        .avatar-wrap { position: relative; }
        .avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #FD070C;
        }
        .avatar-initial {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #FD070C;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            font-weight: 800;
            color: #fff;
            border: 3px solid rgba(255,255,255,0.3);
            flex-shrink: 0;
        }
        .profile-info h2 { color: #fff; font-size: 22px; font-weight: 700; }
        .profile-info .nickname { color: rgba(255,255,255,0.6); font-size: 14px; margin-top: 3px; }
        .profile-info .meta { color: rgba(255,255,255,0.5); font-size: 12px; margin-top: 6px; }

        /* Cards */
        .card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); overflow: hidden; margin-bottom: 20px; }
        .card-header { padding: 14px 20px; border-bottom: 1px solid #eee; background: #fafafa; }
        .card-header h3 { font-size: 15px; color: #0F136E; font-weight: 700; }
        .card-body { padding: 20px; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #333; margin-bottom: 6px; }
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s;
        }
        .form-group input:focus { border-color: #0F136E; }
        .form-group small { color: #aaa; font-size: 12px; margin-top: 4px; display: block; }

        /* Profile pic upload */
        .pic-upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: border 0.2s;
            margin-bottom: 14px;
        }
        .pic-upload-area:hover { border-color: #0F136E; }
        .pic-upload-area input[type="file"] { display: none; }
        .pic-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #0F136E;
            margin-bottom: 10px;
        }
        .pic-upload-area p { font-size: 13px; color: #888; }
        .pic-upload-area span { font-size: 12px; color: #aaa; }

        .btn-save {
            padding: 10px 24px;
            background: #0F136E;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-save:hover { background: #0a0f55; }
        .btn-save-red {
            padding: 10px 24px;
            background: #FD070C;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-save-red:hover { background: #c0000a; }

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
        <span>Welcome, <strong><?= htmlspecialchars($display_name) ?></strong></span>
        <a href="/LabSystem/student/dashboard.php" class="btn-nav">← Dashboard</a>
        <a href="/LabSystem/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="content">
    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Profile Header -->
    <div class="profile-header">
        <?php if ($profile_pic_url): ?>
            <img src="<?= $profile_pic_url ?>" class="avatar" alt="Profile">
        <?php else: ?>
            <div class="avatar-initial"><?= strtoupper(substr($student['full_name'], 0, 1)) ?></div>
        <?php endif; ?>
        <div class="profile-info">
            <h2><?= htmlspecialchars($student['full_name']) ?></h2>
            <?php if ($student['nickname']): ?>
                <div class="nickname">Nickname: "<?= htmlspecialchars($student['nickname']) ?>"</div>
            <?php endif; ?>
            <div class="meta">
                <?= htmlspecialchars($student['student_no'] ?? 'No Student No.') ?> &nbsp;|&nbsp;
                <?= htmlspecialchars($student['course'] ?? '') ?> <?= htmlspecialchars($student['year_level'] ?? '') ?> &nbsp;|&nbsp;
                <?= htmlspecialchars($student['email']) ?>
            </div>
        </div>
    </div>

    <!-- Update Nickname -->
    <div class="card">
        <div class="card-header"><h3>✏️ Update Nickname</h3></div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label>Nickname / Display Name</label>
                    <input type="text" name="nickname" placeholder="Enter your nickname" value="<?= htmlspecialchars($student['nickname'] ?? '') ?>">
                    <small>This will be shown as your display name in the system.</small>
                </div>
                <button type="submit" name="update_profile" class="btn-save">Save Nickname</button>
            </form>
        </div>
    </div>

    <!-- Update Profile Picture -->
    <div class="card">
        <div class="card-header"><h3>🖼️ Update Profile Picture</h3></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="pic-upload-area" onclick="document.getElementById('pic_input').click()">
                    <?php if ($profile_pic_url): ?>
                        <img src="<?= $profile_pic_url ?>?<?= time() ?>" class="pic-preview" id="preview_img" alt="Preview">
                    <?php else: ?>
                        <img id="preview_img" class="pic-preview" src="https://ui-avatars.com/api/?name=<?= urlencode($student['full_name']) ?>&background=0F136E&color=fff&size=100" alt="Preview">
                    <?php endif; ?>
                    <p>Click to choose a photo</p>
                    <span>JPG, PNG, GIF, WEBP — max 2MB</span>
                    <input type="file" name="profile_pic" id="pic_input" accept="image/*" onchange="previewImage(this)">
                </div>
                <button type="submit" name="update_pic" class="btn-save">Upload Picture</button>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="card">
        <div class="card-header"><h3>🔒 Change Password</h3></div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" placeholder="Enter current password" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Enter new password" required>
                    <small>Minimum 6 characters.</small>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                </div>
                <button type="submit" name="update_password" class="btn-save-red">Change Password</button>
            </form>
        </div>
    </div>
</div>

<div class="footer">&copy; <?= date('Y') ?> ACLC College of Mandaue. All rights reserved.</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview_img').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>