<?php
require_once '../includes/config.php';
requireAdmin(); // must be logged in with role = 'Admin'

$db = getDB();

// Handle service deletion
if (isset($_GET['delete_service_id'])) {
    $del_id = sanitize($_GET['delete_service_id']);

    // 1. Delete reviews for orders linked to this service
    foreach (["DELETE FROM review WHERE order_id IN (SELECT order_id FROM `order` WHERE service_id=?)",
              "DELETE FROM review WHERE order_id IN (SELECT order_id FROM `order` WHERE service_id=?)"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param("s", $del_id); $s->execute(); $s->close(); break; }
    }
    // 2. Delete payments referencing this service
    foreach (["DELETE FROM payment WHERE service_id=?", "DELETE FROM payment WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param("s", $del_id); $s->execute(); $s->close(); break; }
    }
    // 3. Delete orders referencing this service
    foreach (["DELETE FROM `order` WHERE service_id=?", "DELETE FROM `order` WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param("s", $del_id); $s->execute(); $s->close(); break; }
    }
    // 4. Delete reports referencing this service
    foreach (["DELETE FROM report WHERE service_id=?", "DELETE FROM report WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param("s", $del_id); $s->execute(); $s->close(); break; }
    }
    // 5. Now safe to delete the service itself
    foreach (["DELETE FROM service WHERE service_id=?", "DELETE FROM service WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param("s", $del_id); $s->execute(); $s->close(); break; }
    }

    header("Location: admin_dashboard.php?msg=deleted");
    exit();
}

// Stats
$freelancer_count = 0;
foreach (["SELECT COUNT(*) as total FROM freelancer", "SELECT COUNT(*) as total FROM freelancer"] as $q) {
    if ($res = $db->query($q)) { $freelancer_count = $res->fetch_assoc()['total']; break; }
}
$service_count = 0;
foreach (["SELECT COUNT(*) as total FROM service", "SELECT COUNT(*) as total FROM service"] as $q) {
    if ($res = $db->query($q)) { $service_count = $res->fetch_assoc()['total']; break; }
}
$report_count = 0;
foreach (["SELECT COUNT(*) as total FROM report WHERE report_status='Pending'",
          "SELECT COUNT(*) as total FROM report WHERE report_status='Pending'"] as $q) {
    if ($res = $db->query($q)) { $report_count = $res->fetch_assoc()['total']; break; }
}
$user_count = 0;
foreach (["SELECT COUNT(*) as total FROM user", "SELECT COUNT(*) as total FROM user"] as $q) {
    if ($res = $db->query($q)) { $user_count = $res->fetch_assoc()['total']; break; }
}

// Recent listings
$listings_result = null;
foreach ([
    "SELECT s.service_id, s.service_title, s.service_category, s.service_price, f.freelancer_fullName
     FROM service s INNER JOIN freelancer f ON s.freelancer_id = f.freelancer_id
     ORDER BY s.service_id DESC LIMIT 5",
    "SELECT s.service_id, s.service_title, s.service_category, s.service_price, f.freelancer_fullName
     FROM service s INNER JOIN freelancer f ON s.freelancer_id = f.freelancer_id
     ORDER BY s.service_id DESC LIMIT 5"
] as $q) {
    if ($r = $db->query($q)) { $listings_result = $r; break; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Do4Me Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; display: flex; background: #f5f6fa; color: #333; }

        /* ── Sidebar ── */
        .sidebar {
            width: 240px; background: #3d103f; color: white;
            min-height: 100vh; padding: 28px 16px;
            display: flex; flex-direction: column; flex-shrink: 0;
            position: sticky; top: 0; height: 100vh; overflow-y: auto;
        }
        .sidebar-brand { font-size: 24px; font-weight: 700; color: white; margin-bottom: 2px; }
        .sidebar-sub   { font-size: 11px; color: #c8a8ca; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 30px; }
        .nav-label     { font-size: 10px; color: #9e7da0; text-transform: uppercase; letter-spacing: 1px; padding: 0 12px; margin: 18px 0 6px; }
        .sidebar a {
            display: flex; align-items: center; gap: 10px;
            color: #d1c4e9; padding: 10px 12px;
            text-decoration: none; font-weight: 500; font-size: 14px;
            border-radius: 8px; margin-bottom: 2px; transition: background 0.15s;
        }
        .sidebar a i { width: 18px; text-align: center; font-size: 14px; }
        .sidebar a:hover, .sidebar a.active { background: #511c53; color: white; }
        .sidebar a.active { font-weight: 600; }
        .sidebar .logout { margin-top: auto; color: #ef9a9a !important; }
        .sidebar .logout:hover { background: #5c1a1a !important; }

        /* ── Main ── */
        .main { flex: 1; padding: 36px 40px; min-width: 0; }
        .top-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 32px; padding-bottom: 20px; border-bottom: 1px solid #e8e8e8;
        }
        .top-bar h1 { margin: 0; font-size: 26px; color: #3d103f; font-weight: 700; }
        .admin-info { font-size: 13px; text-align: right; color: #757575; }
        .admin-info strong { display: block; color: #3d103f; font-size: 15px; margin-top: 2px; }

        /* ── Stat cards ── */
        .metrics-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 18px; margin-bottom: 36px; }
        .metric-card {
            background: white; padding: 22px 20px; border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #ede8f0;
            text-align: center; text-decoration: none; display: block;
            transition: box-shadow 0.2s, transform 0.15s;
        }
        .metric-card:hover { box-shadow: 0 6px 20px rgba(61,16,63,0.12); transform: translateY(-2px); }
        .metric-card .icon { font-size: 22px; margin-bottom: 10px; }
        .metric-card h3 { margin: 0; font-size: 10px; color: #9e9e9e; text-transform: uppercase; letter-spacing: 0.8px; }
        .metric-card .val { margin: 10px 0 0; font-size: 30px; font-weight: 700; color: #3d103f; }

        /* ── Table section ── */
        .section {
            background: white; padding: 28px; border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #ede8f0;
        }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .section-header h2 { margin: 0; font-size: 18px; color: #3d103f; font-weight: 700; }
        .view-all { font-size: 13px; color: #3d103f; text-decoration: none; font-weight: 600; }
        .view-all:hover { text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid #f5f5f5; font-size: 14px; }
        th { background: #faf8fc; color: #757575; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #eae6f0; }
        .badge-active { background: #e8f5e9; color: #2e7d32; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .btn-remove {
            color: #d32f2f; background: #ffebee; border: none;
            padding: 6px 14px; border-radius: 6px; text-decoration: none;
            font-weight: 600; font-size: 13px; cursor: pointer;
        }
        .btn-remove:hover { background: #d32f2f; color: white; }
        .alert-success {
            background: #e8f5e9; color: #2e7d32; padding: 14px 18px;
            border-radius: 8px; margin-bottom: 24px; border-left: 4px solid #2e7d32;
            font-size: 14px;
        }
        .empty-state { text-align: center; color: #bdbdbd; padding: 40px 20px; font-size: 14px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">Do4Me.</div>
    <div class="sidebar-sub">Admin Panel</div>

    <div class="nav-label">Main</div>
    <a href="<?= BASE_URL ?>/admin/admin_dashboard.php" class="active">
        <i class="fas fa-th-large"></i> Dashboard
    </a>

    <div class="nav-label">Management</div>
    <a href="<?= BASE_URL ?>/admin/users.php">
        <i class="fas fa-users"></i> Manage Users
    </a>
    <a href="<?= BASE_URL ?>/admin/gigs.php">
        <i class="fas fa-briefcase"></i> Manage Gigs
    </a>
    <a href="<?= BASE_URL ?>/admin/transactions.php">
        <i class="fas fa-exchange-alt"></i> Transactions
    </a>
    <a href="<?= BASE_URL ?>/admin/reports.php">
        <i class="fas fa-flag"></i> Reports &amp; Disputes
    </a>

    <a href="<?= BASE_URL ?>/logout.php?admin=1" class="logout">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</div>

<div class="main">
    <div class="top-bar">
        <h1>System Overview</h1>
        <div class="admin-info">
            LOGGED IN AS
            <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></strong>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> Service listing removed successfully.</div>
    <?php endif; ?>

    <div class="metrics-grid">
        <a href="<?= BASE_URL ?>/admin/users.php" class="metric-card">
            <div class="icon">👥</div>
            <h3>Total Users</h3>
            <div class="val"><?= number_format($user_count) ?></div>
        </a>
        <a href="<?= BASE_URL ?>/admin/users.php" class="metric-card">
            <div class="icon">🧑‍💻</div>
            <h3>Freelancers</h3>
            <div class="val"><?= number_format($freelancer_count) ?></div>
        </a>
        <a href="<?= BASE_URL ?>/admin/gigs.php" class="metric-card">
            <div class="icon">📋</div>
            <h3>Active Gigs</h3>
            <div class="val"><?= number_format($service_count) ?></div>
        </a>
        <a href="<?= BASE_URL ?>/admin/reports.php" class="metric-card">
            <div class="icon">🚩</div>
            <h3>Pending Reports</h3>
            <div class="val"><?= number_format($report_count) ?></div>
        </a>
    </div>

    <div class="section">
        <div class="section-header">
            <h2>Recent Service Listings</h2>
            <a href="<?= BASE_URL ?>/admin/gigs.php" class="view-all">View all &rarr;</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Service Title</th>
                    <th>Freelancer</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($listings_result && $listings_result->num_rows > 0): ?>
                <?php while ($row = $listings_result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($row['service_title']) ?></strong><br>
                        <span style="color:#9e9e9e;font-size:12px;">RM <?= number_format($row['service_price'], 2) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['freelancer_fullName']) ?></td>
                    <td><?= htmlspecialchars($row['service_category']) ?></td>
                    <td><span class="badge-active">Active</span></td>
                    <td>
                        <a href="admin_dashboard.php?delete_service_id=<?= $row['service_id'] ?>"
                           class="btn-remove"
                           onclick="return confirm('Remove this listing permanently?');">Remove</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="empty-state">No service listings found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>