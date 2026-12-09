<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$error = '';
$firstName = '';
$lastName = '';
$email = '';
$role = 'Client';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['firstName'] ?? '');
    $lastName = sanitize($_POST['lastName'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Client';

    if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($role)) {
        $error = 'Please fill in all fields and select a role.';
    } elseif (!in_array($role, ['Client', 'Freelancer'])) {
        $error = 'Invalid role selected.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT user_id FROM user WHERE user_email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email already registered. Please log in.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            $db->begin_transaction();
            try {
                // FIX 1: Generate a unique User ID programmatically
                $userId = generateId('U', 'user', 'user_id');

                // Insert USER 
                $stmt = $db->prepare(
                    "INSERT INTO user (user_id, user_firstName, user_lastName, user_email, user_password, registration_type)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('ssssss', $userId, $firstName, $lastName, $email, $hashed, $role);
                $stmt->execute();

                if ($role === 'Client') {
                    // FIX 2: Generate a unique Client ID programmatically
                    $clientId = generateId('C', 'client', 'client_id');
                    
                    $stmtSub = $db->prepare(
                        "INSERT INTO client (client_id, user_id, total_spent, order_count) VALUES (?, ?, 0, 0)"
                    );
                    $stmtSub->bind_param('ss', $clientId, $userId);
                } else {
                    // FIX 3: Generate a unique Freelancer ID programmatically
                    $freelancerId = generateId('F', 'freelancer', 'freelancer_id');
                    $fullName = $firstName . ' ' . $lastName;
                    
                    $stmtSub = $db->prepare(
                        "INSERT INTO freelancer
                            (freelancer_id, freelancer_fullName, user_id, success_rate, completed_order, total_earning, profile_views)
                         VALUES (?, ?, ?, 1.00, 0, 0, 0)"
                    );
                    $stmtSub->bind_param('sss', $freelancerId, $fullName, $userId);
                }
                $stmtSub->execute();

                $db->commit();
                header('Location: ' . BASE_URL . '/login.php?registered=1');
                exit();
            } catch (Exception $e) {
                $db->rollback();
                $error = 'An error occurred during sign up. Please try again. (' . $e->getMessage() . ')';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Do4Me</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">Do4Me.</div>
            <div class="auth-subtitle">Join as a client or a freelancer.</div>
        </div>
        <div class="auth-body">

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="signupForm">
                <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role) ?>">

                <div class="role-selector" style="margin-bottom:24px;">
                    <div class="role-card <?= $role === 'Client'     ? 'selected' : '' ?>" onclick="setRole('Client', this)">
                        <i class="fas fa-briefcase"></i>
                        <div class="role-name">I'm a Client</div>
                        <div class="role-desc">Hire talented freelancers</div>
                    </div>
                    <div class="role-card <?= $role === 'Freelancer' ? 'selected' : '' ?>" onclick="setRole('Freelancer', this)">
                        <i class="fas fa-laptop-code"></i>
                        <div class="role-name">I'm a Freelancer</div>
                        <div class="role-desc">Offer your skills & services</div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" name="firstName" class="form-control" required value="<?= htmlspecialchars($firstName) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="lastName" class="form-control" required value="<?= htmlspecialchars($lastName) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($email) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Min 6 characters">
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Create Account</button>
            </form>

            <div class="auth-footer" style="margin-top:20px;">
                Already have an account? <a href="<?= BASE_URL ?>/login.php">Log In</a>
            </div>
        </div>
    </div>
</div>

<script>
function setRole(role, el) {
    document.getElementById('roleInput').value = role;
    document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
}
</script>
</body>
</html>