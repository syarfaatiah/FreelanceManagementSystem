<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

if (isset($_GET['delete_service_id'])) {
    $sid = sanitize($_GET['delete_service_id']);
    foreach (["DELETE FROM review WHERE order_id IN (SELECT order_id FROM `order` WHERE service_id=?)",
              "DELETE FROM review WHERE order_id IN (SELECT order_id FROM `order` WHERE service_id=?)"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param('s', $sid); $s->execute(); $s->close(); break; }
    }
    foreach (["DELETE FROM payment WHERE service_id=?", "DELETE FROM payment WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param('s', $sid); $s->execute(); $s->close(); break; }
    }
    foreach (["DELETE FROM `order` WHERE service_id=?", "DELETE FROM `order` WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param('s', $sid); $s->execute(); $s->close(); break; }
    }
    foreach (["DELETE FROM report WHERE service_id=?", "DELETE FROM report WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param('s', $sid); $s->execute(); $s->close(); break; }
    }
    foreach (["DELETE FROM service WHERE service_id=?", "DELETE FROM service WHERE service_id=?"] as $q) {
        if ($s = $db->prepare($q)) { $s->bind_param('s', $sid); $s->execute(); $s->close(); break; }
    }
    header('Location: gigs.php?msg=deleted'); exit();
}

// Search
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$like   = '%' . $db->real_escape_string($search) . '%';

$result = null;
if ($search !== '') {
    $q = "SELECT s.service_id,s.service_title,s.service_category,s.service_price,f.freelancer_fullName
          FROM service s INNER JOIN freelancer f ON f.freelancer_id=s.freelancer_id
          WHERE s.service_title LIKE '$like' OR s.service_category LIKE '$like' OR f.freelancer_fullName LIKE '$like'
          ORDER BY s.service_id DESC";
    if (!($result = $db->query($q))) {
        $q = "SELECT s.service_id,s.service_title,s.service_category,s.service_price,f.freelancer_fullName
              FROM service s INNER JOIN freelancer f ON f.freelancer_id=s.freelancer_id
              WHERE s.service_title LIKE '$like' OR s.service_category LIKE '$like' OR f.freelancer_fullName LIKE '$like'
              ORDER BY s.service_id DESC";
        $result = $db->query($q);
    }
} else {
    foreach ([
        "SELECT s.service_id,s.service_title,s.service_category,s.service_price,f.freelancer_fullName FROM service s INNER JOIN freelancer f ON f.freelancer_id=s.freelancer_id ORDER BY s.service_id DESC",
        "SELECT s.service_id,s.service_title,s.service_category,s.service_price,f.freelancer_fullName FROM service s INNER JOIN freelancer f ON f.freelancer_id=s.freelancer_id ORDER BY s.service_id DESC"
    ] as $q) { if ($r = $db->query($q)) { $result = $r; break; } }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Manage Gigs | Do4Me Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{box-sizing:border-box;}
body{font-family:'Plus Jakarta Sans',sans-serif;margin:0;display:flex;background:#f5f6fa;}
.sidebar{width:240px;background:#3d103f;color:white;min-height:100vh;padding:28px 16px;display:flex;flex-direction:column;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;}
.sidebar-brand{font-size:24px;font-weight:700;color:white;margin-bottom:2px;}
.sidebar-sub{font-size:11px;color:#c8a8ca;text-transform:uppercase;letter-spacing:1px;margin-bottom:30px;}
.nav-label{font-size:10px;color:#9e7da0;text-transform:uppercase;letter-spacing:1px;padding:0 12px;margin:18px 0 6px;}
.sidebar a{display:flex;align-items:center;gap:10px;color:#d1c4e9;padding:10px 12px;text-decoration:none;font-weight:500;font-size:14px;border-radius:8px;margin-bottom:2px;transition:background .15s;}
.sidebar a i{width:18px;text-align:center;font-size:14px;}
.sidebar a:hover,.sidebar a.active{background:#511c53;color:white;}
.sidebar a.active{font-weight:600;}
.sidebar .logout{margin-top:auto;color:#ef9a9a!important;}
.sidebar .logout:hover{background:#5c1a1a!important;}
.main{flex:1;padding:36px 40px;min-width:0;}
.top-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;padding-bottom:20px;border-bottom:1px solid #e8e8e8;}
.top-bar h1{margin:0;font-size:24px;color:#3d103f;font-weight:700;}
.search-bar{display:flex;gap:10px;margin-bottom:20px;}
.search-bar input{flex:1;padding:10px 16px;border:1px solid #ddd;border-radius:8px;font-size:14px;font-family:inherit;outline:none;transition:border .2s;}
.search-bar input:focus{border-color:#6b21a8;}
.search-bar button{background:#3d103f;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;}
.search-bar button:hover{background:#511c53;}
.search-bar a{padding:10px 16px;border-radius:8px;border:1px solid #ddd;color:#666;text-decoration:none;font-size:14px;display:flex;align-items:center;}
.search-bar a:hover{background:#f0f0f0;}
.section{background:white;padding:28px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.04);border:1px solid #ede8f0;}
table{width:100%;border-collapse:collapse;}
th,td{padding:13px 15px;text-align:left;border-bottom:1px solid #f5f5f5;font-size:14px;}
th{background:#faf8fc;color:#757575;font-size:11px;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #eae6f0;}
.btn-del{color:#d32f2f;background:#ffebee;border:none;padding:6px 14px;border-radius:6px;text-decoration:none;font-weight:600;font-size:13px;}
.btn-del:hover{background:#d32f2f;color:white;}
.alert-success{background:#e8f5e9;color:#2e7d32;padding:14px 18px;border-radius:8px;margin-bottom:20px;border-left:4px solid #2e7d32;font-size:14px;}
.badge-active{background:#e8f5e9;color:#2e7d32;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.empty-state{text-align:center;color:#bdbdbd;padding:40px;font-size:14px;}
.result-info{font-size:13px;color:#757575;margin-bottom:14px;}
mark{background:#ede0ff;color:#3d103f;padding:1px 3px;border-radius:3px;}
</style>
</head><body>
<div class="sidebar">
    <div class="sidebar-brand">Do4Me.</div>
    <div class="sidebar-sub">Admin Panel</div>
    <div class="nav-label">Main</div>
    <a href="<?= BASE_URL ?>/admin/admin_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
    <div class="nav-label">Management</div>
    <a href="<?= BASE_URL ?>/admin/users.php"><i class="fas fa-users"></i> Manage Users</a>
    <a href="<?= BASE_URL ?>/admin/gigs.php" class="active"><i class="fas fa-briefcase"></i> Manage Gigs</a>
    <a href="<?= BASE_URL ?>/admin/transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a>
    <a href="<?= BASE_URL ?>/admin/reports.php"><i class="fas fa-flag"></i> Reports &amp; Disputes</a>
    <a href="<?= BASE_URL ?>/logout.php?admin=1" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<div class="main">
    <div class="top-bar">
        <h1><i class="fas fa-briefcase" style="color:#3d103f;margin-right:10px;"></i>Manage Gigs</h1>
        <span style="font-size:13px;color:#9e9e9e;">View and remove service listings</span>
    </div>
    <?php if (isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> Gig removed successfully.</div>
    <?php endif; ?>

    <!-- Search Bar -->
    <form method="GET" class="search-bar">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by title, category, or freelancer name…">
        <button type="submit"><i class="fas fa-search"></i> Search</button>
        <?php if ($search): ?><a href="gigs.php"><i class="fas fa-times"></i>&nbsp;Clear</a><?php endif; ?>
    </form>

    <?php if ($search && $result): ?>
    <div class="result-info">Showing results for <mark><?= htmlspecialchars($search) ?></mark> — <?= $result->num_rows ?> found</div>
    <?php endif; ?>

    <div class="section">
    <table>
        <thead><tr><th>ID</th><th>Title</th><th>Freelancer</th><th>Category</th><th>Price</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><code style="font-size:12px;"><?= htmlspecialchars($row['service_id']) ?></code></td>
            <td><strong><?= htmlspecialchars($row['service_title']) ?></strong></td>
            <td><?= htmlspecialchars($row['freelancer_fullName']) ?></td>
            <td><?= htmlspecialchars($row['service_category']) ?></td>
            <td>RM <?= number_format($row['service_price'],2) ?></td>
            <td><span class="badge-active">Active</span></td>
            <td>
                <a href="gigs.php?delete_service_id=<?= urlencode($row['service_id']) ?><?= $search ? '&q='.urlencode($search) : '' ?>"
                   class="btn-del" onclick="return confirm('Remove this gig permanently?');">Remove</a>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="7" class="empty-state"><i class="fas fa-search" style="font-size:24px;display:block;margin-bottom:8px;"></i><?= $search ? 'No gigs found matching "'.htmlspecialchars($search).'".' : 'No gigs found.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
</body></html>