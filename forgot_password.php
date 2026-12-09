<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT user_id FROM user WHERE user_email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            // Generate a secure token
            $token = bin2hex(random_bytes(32));

            // Delete any existing token for this user
            $del = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $del->bind_param('s', $user['user_id']);
            $del->execute();

            // Insert new token — use DATE_ADD(NOW(), INTERVAL 1 HOUR) so expiry is
            // always set by MySQL's own clock (avoids PHP/MySQL timezone mismatch).
            $ins = $db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
            $ins->bind_param('ss', $user['user_id'], $token);
            $ins->execute();

            // Build reset link
            $resetLink = BASE_URL . '/reset_password.php?token=' . $token;

            /*
             * ── EMAIL SENDING ────────────────────────────────────────────────
             * In a real deployment replace this block with your mailer (PHPMailer,
             * SendGrid, etc.).  For local/XAMPP testing the link is shown on screen.
             *
             * Example with PHPMailer:
             *   $mail = new PHPMailer\PHPMailer\PHPMailer();
             *   $mail->isSMTP();
             *   $mail->Host = 'smtp.gmail.com';
             *   $mail->SMTPAuth = true;
             *   $mail->Username = 'your@gmail.com';
             *   $mail->Password = 'app_password';
             *   $mail->SMTPSecure = 'tls';
             *   $mail->Port = 587;
             *   $mail->setFrom('no-reply@do4me.com', 'Do4Me');
             *   $mail->addAddress($email);
             *   $mail->Subject = 'Password Reset – Do4Me';
             *   $mail->Body = "Click the link below to reset your password (valid 1 hour):\n\n$resetLink";
             *   $mail->send();
             * ────────────────────────────────────────────────────────────────
             */

            // For development: show link directly (remove in production)
            $message = 'A password reset link has been generated. '
                     . '<br><small style="word-break:break-all;"><strong>Dev link:</strong> '
                     . '<a href="' . $resetLink . '">' . $resetLink . '</a></small>';
        } else {
            // Don't reveal whether the email exists
            $message = 'If that email is registered, a reset link has been sent.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Do4Me</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">Do4Me.</div>
            <div class="auth-subtitle">Enter your email to reset your password.</div>
        </div>
        <div class="auth-body">

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $message ?></div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required
                               placeholder="Enter your registered email"
                               value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">
                        <i class="fas fa-paper-plane"></i> Send Reset Link
                    </button>
                </form>
            <?php endif; ?>

            <div class="auth-footer" style="margin-top:20px;">
                Remembered your password? <a href="<?= BASE_URL ?>/login.php">Log In</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>