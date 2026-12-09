<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

if (isset($_GET['delete_user_id'])) {
    $uid = sanitize($_GET['delete_user_id']);

    // Resolve client_id and freelancer_id for this user
    $client_id = null;
    $q = "SELECT client_id FROM client WHERE user_id=?";
    if ($s = $db->prepare($q)) {
        $s->bind_param('s', $uid); $s->execute();
        $r = $s->get_result(); if ($r && $row = $r->fetch_assoc()) $client_id = $row['client_id'];
        $s->close();
    }

    $freelancer_id = null;
    $q = "SELECT freelancer_id FROM freelancer WHERE user_id=?";
    if ($s = $db->prepare($q)) {
        $s->bind_param('s', $uid); $s->execute();
        $r = $s->get_result(); if ($r && $row = $r->fetch_assoc()) $freelancer_id = $row['freelancer_id'];
        $s->close();
    }

    // 1. Delete payments linked to this client's orders
    if ($client_id) {
        $q = "DELETE FROM payment WHERE client_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $client_id); $s->execute(); $s->close(); }
        
        // Delete orders for this client
        $q = "DELETE FROM `order` WHERE client_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $client_id); $s->execute(); $s->close(); }
        
        // Delete reports filed by this client
        $q = "DELETE FROM report WHERE client_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $client_id); $s->execute(); $s->close(); }
        
        // Delete messages sent/received by this client
        $q = "DELETE FROM message WHERE client_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $client_id); $s->execute(); $s->close(); }
        
        // Delete the client record
        $q = "DELETE FROM client WHERE client_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $client_id); $s->execute(); $s->close(); }
    }

    // 2. If user is a freelancer, clean up their data
    if ($freelancer_id) {
        // Delete payments linked to this freelancer's services/orders
        $q = "DELETE FROM payment WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete reviews for this freelancer
        $q = "DELETE FROM review WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete orders involving this freelancer
        $q = "DELETE FROM `order` WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete reports against this freelancer
        $q = "DELETE FROM report WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete messages for this freelancer
        $q = "DELETE FROM message WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete this freelancer's services
        $q = "DELETE FROM service WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
        
        // Delete the freelancer record
        $q = "DELETE FROM freelancer WHERE freelancer_id=?";
        if ($s = $db->prepare($q)) { $s->bind_param('s', $freelancer_id); $s->execute(); $s->close(); }
    }

    // 3. Finally delete the user
    $q = "DELETE FROM user WHERE user_id=?";
    if ($s = $db->prepare($q)) { $s->bind_param('s', $uid); $s->execute(); $s->close(); }

    header('Location: users.php?msg=deleted'); exit();
}

// Search
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$like   = '%' . $db->real_escape_string($search) . '%';

$result = null;
if ($search !== '') {
    $q = "SELECT user_id,user_firstName,user_lastName,user_email,registration_type FROM user
          WHERE user_firstName LIKE '$like' OR user_lastName LIKE '$like' OR user_email LIKE '$like' OR registration_type LIKE '$like'
          ORDER BY user_id DESC";
    $result = $db->query($q);
} else {
    $q = "SELECT user_id,user_firstName,user_lastName,user_email,registration_type FROM user ORDER BY user_id DESC";
    $result = $db->query($q);
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Manage Users | Do4Me Admin</title>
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
.section{background:white;padding:28px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.04);border:1px solid #ede8f0;}
table{width:100%;border-collapse:collapse;}
th,td{padding:13px 15px;text-align:left;border-bottom:1px solid #f5f5f5;font-size:14px;}
th{background:#faf8fc;color:#757575;font-size:11px;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #eae6f0;}
.role-badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.role-client{background:#e3f2fd;color:#1565c0;}
.role-freelancer{background:#f3e5f5;color:#6a1b9a;}
.role-admin{background:#fff8e1;color:#e65100;}
.btn-del{color:#d32f2f;background:#ffebee;border:none;padding:6px 14px;border-radius:6px;text-decoration:none;font-weight:600;font-size:13px;}
.btn-del:hover{background:#d32f2f;color:white;}
.alert-success{background:#e8f5e9;color:#2e7d32;padding:14px 18px;border-radius:8px;margin-bottom:20px;border-left:4px solid #2e7d32;font-size:14px;}
.empty-state{text-align:center;color:#bdbdbd;padding:40px;font-size:14px;}
.search-bar{display:flex;gap:10px;margin-bottom:20px;}
.search-bar input{flex:1;padding:10px 16px;border:1px solid #ddd;border-radius:8px;font-size:14px;font-family:inherit;outline:none;transition:border .2s;}
.search-bar input:focus{border-color:#6b21a8;}
.search-bar button{background:#3d103f;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;}
.search-bar button:hover{background:#511c53;}
.search-bar a{padding:10px 16px;border-radius:8px;border:1px solid #ddd;color:#666;text-decoration:none;font-size:14px;display:flex;align-items:center;}
.search-bar a:hover{background:#f0f0f0;}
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
    <a href="<?= BASE_URL ?>/admin/users.php" class="active"><i class="fas fa-users"></i> Manage Users</a>
    <a href="<?= BASE_URL ?>/admin/gigs.php"><i class="fas fa-briefcase"></i> Manage Gigs</a>
    <a href="<?= BASE_URL ?>/admin/transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a>
    <a href="<?= BASE_URL ?>/admin/reports.php"><i class="fas fa-flag"></i> Reports &amp; Disputes</a>
    <a href="<?= BASE_URL ?>/logout.php?admin=1" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<div class="main">
    <div class="top-bar">
        <h1><i class="fas fa-users" style="color:#3d103f;margin-right:10px;"></i>Manage Users</h1>
        <span style="font-size:13px;color:#9e9e9e;">View and remove registered accounts</span>
    </div>
    <?php if (isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> User removed.</div>
    <?php endif; ?>

    <form method="GET" class="search-bar">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name, email, or role…">
        <button type="submit"><i class="fas fa-search"></i> Search</button>
        <?php if ($search): ?><a href="users.php"><i class="fas fa-times"></i>&nbsp;Clear</a><?php endif; ?>
    </form>
    <?php if ($search && $result): ?>
    <div class="result-info">Showing results for <mark><?= htmlspecialchars($search) ?></mark> — <?= $result->num_rows ?> found</div>
    <?php endif; ?>
    <div class="section">
    <table>
        <thead><tr><th>User ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()):
            $role = $row['registration_type'];
            $cls  = strtolower($role) === 'client' ? 'role-client' : (strtolower($role) === 'admin' ? 'role-admin' : 'role-freelancer');
        ?>
        <tr>
            <td><code style="font-size:12px;"><?= htmlspecialchars($row['user_id']) ?></code></td>
            <td><?= htmlspecialchars($row['user_firstName'].' '.$row['user_lastName']) ?></td>
            <td><?= htmlspecialchars($row['user_email']) ?></td>
            <td><span class="role-badge <?= $cls ?>"><?= htmlspecialchars($role) ?></span></td>
            <td>
                <?php if (strtolower($role) !== 'admin'): ?>
                    <a href="users.php?delete_user_id=<?= urlencode($row['user_id']) ?>"
                       class="btn-del" onclick="return confirm('Remove this user?');">Remove</a>
                <?php else: ?>
                    <span style="color:#bdbdbd;font-size:13px;">Protected</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="5" class="empty-state">No users found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
</body></html>