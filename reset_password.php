<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$token = preg_replace('/[^a-f0-9]/', '', $_GET['token'] ?? '');
$error   = '';
$success = false;
$valid   = false;
$userId  = null;

// ── Validate token ────────────────────────────────────────────────────────────
if ($token) {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT pr.user_id, pr.expires_at
         FROM password_resets pr
         WHERE pr.token = ?
           AND pr.expires_at > NOW()"
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $valid  = true;
        $userId = $row['user_id'];
    }
}

// ── Handle new password submission ───────────────────────────────────────────
if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword     = $_POST['password']         ?? '';
    $confirmPassword = $_POST['password_confirm'] ?? '';

    if (empty($newPassword)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password in USER table
        $upd = $db->prepare("UPDATE user SET user_password = ? WHERE user_id = ?");
        $upd->bind_param('ss', $hashed, $userId);
        $upd->execute();

        // Delete the used token so it cannot be reused
        $del = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
        $del->bind_param('s', $userId);
        $del->execute();

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Do4Me</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
    <style>
        .password-toggle { position: relative; }
        .password-toggle .toggle-eye {
            position: absolute; right: 12px; top: 50%;
            transform: translateY(-50%);
            cursor: pointer; color: #888;
        }
    </style>
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">Do4Me.</div>
            <div class="auth-subtitle">Create a new password for your account.</div>
        </div>
        <div class="auth-body">

            <?php if (!$token || !$valid): ?>
                <!-- Invalid / expired token -->
                <div class="alert alert-error">
                    <i class="fas fa-times-circle"></i>
                    This password reset link is invalid or has expired.
                </div>
                <div class="auth-footer" style="margin-top:20px;">
                    <a href="<?= BASE_URL ?>/forgot_password.php">Request a new reset link</a>
                </div>

            <?php elseif ($success): ?>
                <!-- Success -->
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    Your password has been updated successfully!
                </div>
                <div style="margin-top:20px;">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary btn-block" style="color:#ffffff !important; text-decoration:none; display:block; text-align:center;">Go to Log In</a>
                </div>

            <?php else: ?>
                <!-- Reset form -->
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <form method="POST" id="resetForm">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <div class="password-toggle">
                            <input type="password" name="password" id="password" class="form-control"
                                   required placeholder="Min 6 characters" minlength="6">
                            <i class="fas fa-eye toggle-eye" onclick="toggleVis('password', this)"></i>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:12px;">
                        <label class="form-label">Confirm New Password</label>
                        <div class="password-toggle">
                            <input type="password" name="password_confirm" id="password_confirm"
                                   class="form-control" required placeholder="Repeat your new password">
                            <i class="fas fa-eye toggle-eye" onclick="toggleVis('password_confirm', this)"></i>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">
                        <i class="fas fa-lock"></i> Update Password
                    </button>
                </form>

                <div class="auth-footer" style="margin-top:20px;">
                    <a href="<?= BASE_URL ?>/login.php">Back to Log In</a>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function toggleVis(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>