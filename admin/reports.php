<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

// Resolve a report
if (isset($_GET['resolve_id'])) {
    $rid  = sanitize($_GET['resolve_id']);
    $stmt = $db->prepare("UPDATE report SET report_status='Resolved' WHERE report_id=?");
    if ($stmt) { $stmt->bind_param('s', $rid); $stmt->execute(); $stmt->close(); }
    header('Location: reports.php?msg=resolved');
    exit();
}

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch all reports with related info including submitter name
$sql = "SELECT r.report_id, r.report_reason, r.report_status, r.date_report, r.evidence_url,
            COALESCE(CONCAT(u_c.user_firstName,' ',u_c.user_lastName), 'N/A') AS client_name,
            COALESCE(f.freelancer_fullName, 'N/A') AS freelancer_name,
            COALESCE(s.service_title, 'N/A') AS service_title
     FROM report r
     LEFT JOIN client  c  ON c.client_id     = r.client_id
     LEFT JOIN user    u_c ON u_c.user_id    = c.user_id
     LEFT JOIN freelancer f ON f.freelancer_id = r.freelancer_id
     LEFT JOIN service s   ON s.service_id    = r.service_id";

if ($search !== '') {
    $sql .= " WHERE r.report_id LIKE ?
              OR r.report_reason LIKE ?
              OR r.report_status LIKE ?
              OR CONCAT(u_c.user_firstName,' ',u_c.user_lastName) LIKE ?
              OR f.freelancer_fullName LIKE ?
              OR s.service_title LIKE ?";
}

$sql .= " ORDER BY r.date_report DESC";

if ($search !== '') {
    $stmt = $db->prepare($sql);
    $like = '%' . $search . '%';
    $stmt->bind_param('ssssss', $like, $like, $like, $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $db->query($sql);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports &amp; Disputes | Do4Me Admin</title>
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
.section{background:white;padding:28px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.04);border:1px solid #ede8f0;overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th,td{padding:13px 15px;text-align:left;border-bottom:1px solid #f5f5f5;font-size:14px;}
th{background:#faf8fc;color:#757575;font-size:11px;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #eae6f0;}
.badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.badge.pending{background:#fff8e1;color:#f57f17;}
.badge.resolved{background:#e8f5e9;color:#2e7d32;}
.btn-resolve{background:#3d103f;color:white;border:none;padding:6px 14px;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;}
.btn-resolve:hover{background:#511c53;}
.alert-success{background:#e8f5e9;color:#2e7d32;padding:14px 18px;border-radius:8px;margin-bottom:20px;border-left:4px solid #2e7d32;font-size:14px;}
.empty-state{text-align:center;color:#bdbdbd;padding:40px;font-size:14px;}
.evidence-link{color:#6b21a8;font-size:12px;text-decoration:none;}
.evidence-link:hover{text-decoration:underline;}
.search-bar{display:flex;gap:10px;margin-bottom:20px;}
.search-bar input{flex:1;padding:10px 14px;border:1px solid #ede8f0;border-radius:8px;font-size:14px;font-family:inherit;}
.search-bar input:focus{outline:none;border-color:#3d103f;}
.btn-search{background:#3d103f;color:white;border:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;}
.btn-search:hover{background:#511c53;}
.btn-clear{background:#f5f6fa;color:#757575;border:1px solid #ede8f0;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;}
.btn-clear:hover{background:#ede8f0;}
</style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">Do4Me.</div>
    <div class="sidebar-sub">Admin Panel</div>
    <div class="nav-label">Main</div>
    <a href="<?= BASE_URL ?>/admin/admin_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
    <div class="nav-label">Management</div>
    <a href="<?= BASE_URL ?>/admin/users.php"><i class="fas fa-users"></i> Manage Users</a>
    <a href="<?= BASE_URL ?>/admin/gigs.php"><i class="fas fa-briefcase"></i> Manage Gigs</a>
    <a href="<?= BASE_URL ?>/admin/transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a>
    <a href="<?= BASE_URL ?>/admin/reports.php" class="active"><i class="fas fa-flag"></i> Reports &amp; Disputes</a>
    <a href="<?= BASE_URL ?>/logout.php?admin=1" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<div class="main">
    <div class="top-bar">
        <h1><i class="fas fa-flag" style="color:#3d103f;margin-right:10px;"></i>Reports &amp; Disputes</h1>
        <span style="font-size:13px;color:#9e9e9e;">Review and resolve client complaints</span>
    </div>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'resolved'): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> Report marked as resolved.</div>
    <?php endif; ?>

    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search by report ID, reason, client, freelancer, service, status..."
               value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
        <?php if ($search !== ''): ?>
            <a href="reports.php" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div class="section">
    <table>
        <thead>
            <tr>
                <th>Report ID</th>
                <th>Reported By</th>
                <th>Issue</th>
                <th>Service</th>
                <th>Freelancer</th>
                <th>Evidence</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><code style="font-size:12px;"><?= htmlspecialchars($row['report_id']) ?></code></td>
            <td style="font-size:13px;"><?= htmlspecialchars($row['client_name']) ?></td>
            <td style="max-width:200px;font-size:13px;"><?= htmlspecialchars($row['report_reason']) ?></td>
            <td><?= htmlspecialchars($row['service_title']) ?></td>
            <td><?= htmlspecialchars($row['freelancer_name']) ?></td>
            <td>
                <?php if (!empty($row['evidence_url'])): ?>
                    <a href="<?= BASE_URL . '/' . htmlspecialchars($row['evidence_url']) ?>" target="_blank" class="evidence-link">
                        <i class="fas fa-image"></i> View
                    </a>
                <?php else: ?>
                    <span style="color:#bdbdbd;font-size:12px;">None</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['date_report']) ?></td>
            <td><span class="badge <?= strtolower($row['report_status']) ?>"><?= htmlspecialchars($row['report_status']) ?></span></td>
            <td>
                <?php if ($row['report_status'] === 'Pending'): ?>
                    <a href="reports.php?resolve_id=<?= urlencode($row['report_id']) ?>" class="btn-resolve"
                       onclick="return confirm('Mark as resolved?');">Resolve</a>
                <?php else: ?>
                    <span style="color:#bdbdbd;font-size:13px;">Done</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="9" class="empty-state"><i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:10px;"></i><?= $search !== '' ? 'No reports found matching "' . htmlspecialchars($search) . '".' : 'No reports found.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>