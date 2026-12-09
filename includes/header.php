<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? sanitize($page_title) . ' | Do4Me' : 'Do4Me' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body>

<nav class="navbar" id="navbar">
    <div class="nav-container">
        <a href="<?= BASE_URL ?>/homepage.php" class="nav-logo">
            <span class="logo-text">Do4Me.</span>
        </a>

        <div class="nav-search">
            <form method="GET" action="<?= BASE_URL ?>/homepage.php" class="search-box">
                <input type="text" name="q" placeholder="Search services…">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <div class="nav-links" id="navLinks">
            <a href="<?= BASE_URL ?>/homepage.php" class="nav-link">
                <i class="fas fa-home"></i> Home
            </a>

            <?php if (isLoggedIn()): ?>
                <?php if (($_SESSION['role'] ?? '') === 'Freelancer'): ?>
                    <a href="<?= BASE_URL ?>/publish_service.php" class="nav-link">
                        <i class="fas fa-plus-circle"></i> List Service
                    </a>
                    <a href="<?= BASE_URL ?>/freelancer_dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/client_dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/conversation.php" class="nav-link">
                    <i class="fas fa-comments"></i> Messages
                </a>

                <div class="nav-user-menu">
                    <button class="nav-user-btn" id="userMenuBtn" type="button">
                        <div class="user-avatar-sm">
                            <?= strtoupper(substr($_SESSION['first_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <span style="font-size:14px; font-weight:600; color:var(--text-dark);">
                            <?= sanitize($_SESSION['first_name'] ?? '') ?>
                        </span>
                        <i class="fas fa-chevron-down" style="font-size:10px; color:var(--text-light);"></i>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <div class="user-avatar-md">
                                <?= strtoupper(substr($_SESSION['first_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div>
                                <div class="dropdown-name">
                                    <?= sanitize(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')) ?>
                                </div>
                                <div class="dropdown-role"><?= sanitize($_SESSION['role'] ?? '') ?></div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <?php if (($_SESSION['role'] ?? '') === 'Freelancer'): ?>
                            <a href="<?= BASE_URL ?>/freelancer_dashboard.php" class="dropdown-item">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a href="<?= BASE_URL ?>/publish_service.php" class="dropdown-item">
                                <i class="fas fa-plus"></i> Publish Service
                            </a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/client_dashboard.php" class="dropdown-item">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/conversation.php" class="dropdown-item">
                            <i class="fas fa-comments"></i> Messages
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt"></i> Log Out
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/login_admin.php" class="nav-link" style="font-size:13px; color:var(--text-light);">
                    <i class="fas fa-user-shield"></i> Admin
                </a>
                <a href="<?= BASE_URL ?>/login.php" class="btn-nav-outline">Log In</a>
                <a href="<?= BASE_URL ?>/signup.php" class="btn-nav-primary">Sign Up</a>
            <?php endif; ?>
        </div>

        <button class="nav-toggle" id="navToggle" type="button">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="<?= BASE_URL ?>/homepage.php"><i class="fas fa-home"></i> Home</a>
        <?php if (isLoggedIn()): ?>
            <?php if (($_SESSION['role'] ?? '') === 'Freelancer'): ?>
                <a href="<?= BASE_URL ?>/freelancer_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="<?= BASE_URL ?>/publish_service.php"><i class="fas fa-plus-circle"></i> Publish Service</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/client_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/conversation.php"><i class="fas fa-comments"></i> Messages</a>
            <a href="<?= BASE_URL ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/admin/login_admin.php"><i class="fas fa-user-shield"></i> Admin</a>
            <a href="<?= BASE_URL ?>/login.php">Log In</a>
            <a href="<?= BASE_URL ?>/signup.php">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>