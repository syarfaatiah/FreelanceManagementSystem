<?php

require_once '../includes/config.php';



// If already logged in as admin, go to dashboard

if (isAdmin()) {

    header('Location: ' . BASE_URL . '/admin/admin_dashboard.php');

    exit();

}



// If logged in as regular user, clear their session

if (isLoggedIn()) {

    session_destroy();

    session_start();

}



$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = sanitize($_POST['email']    ?? '');

    $password = $_POST['password'] ?? '';



    if (empty($email) || empty($password)) {

        $error = 'Please fill in all fields.';

    } else {

        $db   = getDB();

        $stmt = $db->prepare(

            "SELECT * FROM admin WHERE admin_email = ?"

        );

        $stmt->bind_param('s', $email);

        $stmt->execute();

        $admin = $stmt->get_result()->fetch_assoc();

        $stmt->close();



        if ($admin) {

            // Support both plain-text (legacy) and hashed passwords

            $passwordMatch = ($password === $admin['admin_password'])

                          || password_verify($password, $admin['admin_password']);



            if ($passwordMatch) {

                $_SESSION['admin_id']   = $admin['admin_id'];

                $_SESSION['admin_name'] = $admin['admin_name'];

                $_SESSION['admin_role'] = $admin['admin_role'];

                $_SESSION['role']       = 'Admin';

                header('Location: ' . BASE_URL . '/admin/admin_dashboard.php');

                exit();

            }

        }

        $error = 'Invalid admin credentials.';

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Do4Me</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">

    <style>

        .admin-login-badge {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            background: #3d103f;

            color: #e8d5ea;

            font-size: 11px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 1.5px;

            padding: 5px 14px;

            border-radius: 20px;

            margin-bottom: 16px;

        }

        .admin-login-badge i { font-size: 10px; }

        .back-link {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            font-size: 13px;

            color: #9e9e9e;

            text-decoration: none;

            margin-top: 16px;

        }

        .back-link:hover { color: #3d103f; }

        .auth-footer { margin-top: 10px; }

    </style>

</head>

<body>

<div class="auth-page">

    <div class="auth-card">

        <div class="auth-header">

            <div class="auth-logo">Do4Me.</div>

            <div style="margin-top:8px;">

                <span class="admin-login-badge"><i class="fas fa-shield-alt"></i> Admin Access</span>

            </div>

            <div class="auth-subtitle">Restricted area. Authorised personnel only.</div>

        </div>

        <div class="auth-body">



            <?php if ($error): ?>

                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>

            <?php endif; ?>



            <form method="POST">

                <div class="form-group">

                    <label class="form-label">Admin Email</label>

                    <input type="email" name="email" class="form-control" required

                           value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">

                </div>

                <div class="form-group">

                    <label class="form-label">Password</label>

                    <input type="password" name="password" class="form-control" required>

                </div>



                <button type="submit" class="btn btn-primary btn-block" style="margin-top:12px;">

                    <i class="fas fa-sign-in-alt"></i> Sign In to Admin Panel

                </button>

            </form>



            <div class="auth-footer" style="text-align:center;">

                <a href="<?= BASE_URL ?>/login.php" class="back-link">

                    <i class="fas fa-arrow-left"></i> Back to main login

                </a>

            </div>



        </div>

    </div>

</div>

</body>

</html>