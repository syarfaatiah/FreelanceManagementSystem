<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = getDB();
        
        $stmt = $db->prepare(
            "SELECT u.*, c.client_id, f.freelancer_id
             FROM user u
             LEFT JOIN client     c ON c.user_id = u.user_id
             LEFT JOIN freelancer f ON f.user_id = u.user_id
             WHERE u.user_email = ?"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['user_password'])) {
            // All spaces normalized to native standard spacing elements
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['user_firstName'];
            $_SESSION['last_name'] = $user['user_lastName'];
            $_SESSION['email'] = $user['user_email'];
            $_SESSION['role'] = $user['registration_type'];

            if ($user['registration_type'] === 'Client') {
                $_SESSION['client_id'] = $user['client_id'];
            } else {
                $_SESSION['freelancer_id'] = $user['freelancer_id'];
            }
            
            header('Location: ' . BASE_URL . '/homepage.php');
            exit();
        } else {
            $error = 'Invalid email address or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Do4Me</title>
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
            <div class="auth-subtitle">Welcome back! Please enter your details.</div>
        </div>
        <div class="auth-body">

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> Account created successfully! Please log in.</div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display:flex;justify-content:space-between;align-items:center;">
                        Password
                        <a href="<?= BASE_URL ?>/forgot_password.php" style="font-size:13px;font-weight:500;">Forgot password?</a>
                    </label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Log In</button>
            </form>

            <div class="auth-footer" style="margin-top:20px;">
                Don't have an account? <a href="<?= BASE_URL ?>/signup.php">Sign Up Now</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>