<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

// Handle admin marking an order payout as Completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid'])) {
    $oid = $_POST['order_id'] ?? '';
    $st = $db->prepare("UPDATE `order` SET order_status = 'Completed' WHERE order_id = ?");
    $st->bind_param('s', $oid);
    $st->execute();
    header('Location: transactions.php?paid=1');
    exit();
}

// Fetch all orders with freelancer and service info (ORDER table is the source of truth for payments)
$result = $db->query(
    "SELECT o.order_id, o.order_subtotal, o.service_fee, o.total_amount, o.order_price,
            o.order_status, o.payment_method, o.bank_name, o.created_at,
            s.service_title,
            f.freelancer_fullName, f.freelancer_bankName, f.acc_number
     FROM `order` o
     LEFT JOIN service s    ON s.service_id    = o.service_id
     LEFT JOIN freelancer f ON f.freelancer_id = o.freelancer_id
     ORDER BY o.created_at DESC"
);

// ── Admin fee earnings stats ────────────────────────────────────────────────
// Only count fees from completed orders as "earned"
$totalFeeRow = $db->query(
    "SELECT IFNULL(SUM(service_fee),0) AS total_fee, COUNT(*) AS total_count
     FROM `order` WHERE order_status = 'Completed'"
)->fetch_assoc();
$totalFee = (float)$totalFeeRow['total_fee'];

// Fee earnings grouped by month (last 12 months)
$feeByMonthRes = $db->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS period, SUM(service_fee) AS fee
     FROM `order`
     WHERE order_status = 'Completed'
     GROUP BY period
     ORDER BY period ASC"
);
$feeByMonth = [];
while ($r = $feeByMonthRes->fetch_assoc()) {
    $feeByMonth[] = ['label' => $r['period'], 'fee' => (float)$r['fee']];
}

// Fee earnings grouped by year
$feeByYearRes = $db->query(
    "SELECT YEAR(created_at) AS period, SUM(service_fee) AS fee
     FROM `order`
     WHERE order_status = 'Completed'
     GROUP BY period
     ORDER BY period ASC"
);
$feeByYear = [];
while ($r = $feeByYearRes->fetch_assoc()) {
    $feeByYear[] = ['label' => (string)$r['period'], 'fee' => (float)$r['fee']];
}

?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Transactions | Do4Me Admin</title>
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
.badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.badge.completed{background:#e8f5e9;color:#2e7d32;}
.badge.pending{background:#fff8e1;color:#f57f17;}
.badge.inprogress{background:#ffedd5;color:#c2410c;}
.badge.cancelled{background:#ffebee;color:#c62828;}
.empty-state{text-align:center;color:#bdbdbd;padding:40px;font-size:14px;}
.btn-pay{background:#3d103f;color:#fff;border:none;padding:6px 14px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;}
.btn-pay:hover{background:#511c53;}
.alert-success-bar{background:#e8f5e9;color:#2e7d32;padding:12px 20px;border-radius:8px;margin-bottom:20px;font-size:14px;}
.stats-row{display:flex;gap:20px;margin-bottom:24px;flex-wrap:wrap;}
.stat-card{background:white;border:1px solid #ede8f0;border-radius:12px;padding:20px 24px;flex:1;min-width:200px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.stat-card .label{font-size:12px;color:#9e9e9e;text-transform:uppercase;letter-spacing:.5px;font-weight:600;}
.stat-card .value{font-size:26px;font-weight:700;color:#3d103f;margin-top:6px;}
.chart-section{background:white;padding:24px 28px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.04);border:1px solid #ede8f0;margin-bottom:24px;}
.chart-section .chart-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;}
.chart-section h2{margin:0;font-size:16px;color:#3d103f;}
.toggle-group{display:flex;border:1px solid #ede8f0;border-radius:8px;overflow:hidden;}
.toggle-group button{border:none;background:white;padding:6px 16px;font-size:12px;font-weight:600;color:#757575;cursor:pointer;}
.toggle-group button.active{background:#3d103f;color:white;}
.chart-wrap{position:relative;height:320px;}
</style>
</head><body>
<div class="sidebar">
    <div class="sidebar-brand">Do4Me.</div>
    <div class="sidebar-sub">Admin Panel</div>
    <div class="nav-label">Main</div>
    <a href="<?= BASE_URL ?>/admin/admin_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
    <div class="nav-label">Management</div>
    <a href="<?= BASE_URL ?>/admin/users.php"><i class="fas fa-users"></i> Manage Users</a>
    <a href="<?= BASE_URL ?>/admin/gigs.php"><i class="fas fa-briefcase"></i> Manage Gigs</a>
    <a href="<?= BASE_URL ?>/admin/transactions.php" class="active"><i class="fas fa-exchange-alt"></i> Transactions</a>
    <a href="<?= BASE_URL ?>/admin/reports.php"><i class="fas fa-flag"></i> Reports &amp; Disputes</a>
    <a href="<?= BASE_URL ?>/logout.php?admin=1" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<div class="main">
    <div class="top-bar">
        <h1><i class="fas fa-exchange-alt" style="color:#3d103f;margin-right:10px;"></i>Transactions</h1>
        <span style="font-size:13px;color:#9e9e9e;">All orders &amp; payouts — mark completed when payment is transferred</span>
    </div>

    <?php if (isset($_GET['paid'])): ?>
    <div class="alert-success-bar"><i class="fas fa-check-circle"></i> Order marked as completed.</div>
    <?php endif; ?>

    <div class="stats-row">
        <div class="stat-card">
            <div class="label">Total Admin Fee Earned</div>
            <div class="value">RM <?= number_format($totalFee, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Completed Orders</div>
            <div class="value"><?= (int)$totalFeeRow['total_count'] ?></div>
        </div>
    </div>

    <div class="chart-section">
        <div class="chart-head">
            <h2><i class="fas fa-chart-column" style="color:#3d103f;margin-right:8px;"></i>Admin Fee Earnings</h2>
            <div class="toggle-group">
                <button type="button" id="btn-monthly" class="active" onclick="showFeeView('monthly')">Monthly</button>
                <button type="button" id="btn-yearly" onclick="showFeeView('yearly')">Yearly</button>
            </div>
        </div>
        <div class="chart-wrap">
            <canvas id="feeChart"></canvas>
        </div>
    </div>

    <div class="section">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Service</th>
                <th>Freelancer</th>
                <th>Bank</th>
                <th>Account No.</th>
                <th>Subtotal</th>
                <th>Fee (5%)</th>
                <th>Total</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()):
            $status_cls = strtolower(str_replace(' ', '', $row['order_status'] ?? 'pending'));
        ?>
        <tr>
            <td><code style="font-size:12px;"><?= htmlspecialchars($row['order_id']) ?></code></td>
            <td><?= htmlspecialchars($row['service_title'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['freelancer_fullName'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['freelancer_bankName'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['acc_number'] ?? '—') ?></td>
            <td>RM <?= number_format($row['order_subtotal'] ?? $row['order_price'], 2) ?></td>
            <td>RM <?= number_format($row['service_fee'] ?? 0, 2) ?></td>
            <td><strong>RM <?= number_format($row['total_amount'] ?? $row['order_price'], 2) ?></strong></td>
            <td><?= htmlspecialchars($row['created_at'] ?? '—') ?></td>
            <td><span class="badge <?= $status_cls ?>"><?= htmlspecialchars($row['order_status'] ?? 'Pending') ?></span></td>
            <td>
                <?php if (strtolower($row['order_status']) !== 'completed'): ?>
                <form method="POST" onsubmit="return confirm('Confirm that you have transferred the payout to the freelancer for this order?')">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($row['order_id']) ?>">
                    <button type="submit" name="mark_paid" class="btn-pay" title="Mark this when the payout has been transferred to the freelancer">
                        <i class="fas fa-check"></i> Mark Paid Out
                    </button>
                </form>
                <?php else: ?>
                <span style="color:#9e9e9e;font-size:12px;" title="Payout already transferred to freelancer">Paid Out</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="11" class="empty-state"><i class="fas fa-inbox" style="font-size:24px;display:block;margin-bottom:8px;"></i>No transactions yet. They appear here when orders are placed.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const feeData = {
    monthly: {
        labels: <?= json_encode(array_map(fn($r) => $r['label'], $feeByMonth)) ?>,
        values: <?= json_encode(array_map(fn($r) => $r['fee'], $feeByMonth)) ?>
    },
    yearly: {
        labels: <?= json_encode(array_map(fn($r) => $r['label'], $feeByYear)) ?>,
        values: <?= json_encode(array_map(fn($r) => $r['fee'], $feeByYear)) ?>
    }
};

let feeChart;
function renderFeeChart(view) {
    const data = feeData[view];
    if (feeChart) feeChart.destroy();
    feeChart = new Chart(document.getElementById('feeChart'), {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Admin Fee (RM)',
                data: data.values,
                backgroundColor: '#3d103f',
                borderRadius: 6,
                maxBarThickness: 50
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'RM ' + ctx.parsed.y.toFixed(2)
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (v) => 'RM ' + v }
                }
            }
        }
    });
}

function showFeeView(view) {
    document.getElementById('btn-monthly').classList.toggle('active', view === 'monthly');
    document.getElementById('btn-yearly').classList.toggle('active', view === 'yearly');
    renderFeeChart(view);
}

renderFeeChart('monthly');
</script>
</body></html>