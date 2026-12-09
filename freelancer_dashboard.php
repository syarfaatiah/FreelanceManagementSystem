<?php
require_once 'includes/config.php';
requireFreelancer();
$db    = getDB();
$fl_id = $_SESSION['freelancer_id'];

// ── Order actions (handled before any page output) ──────────────────────────
// Each status change only applies to this freelancer's own order and only from
// the expected current status, so a forged order_id cannot touch other orders.
function flUpdateStatus(mysqli $db, string $orderId, string $flId, string $from, string $to): void {
    $stmt = $db->prepare(
        "UPDATE `order` SET order_status = ?
         WHERE order_id = ? AND freelancer_id = ? AND order_status = ?"
    );
    $stmt->bind_param('ssss', $to, $orderId, $flId, $from);
    $stmt->execute();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = trim($_POST['order_id']);

    if (isset($_POST['start_order'])) {
        flUpdateStatus($db, $order_id, $fl_id, 'Pending', 'In Progress');
    } elseif (isset($_POST['deliver_order'])) {
        flUpdateStatus($db, $order_id, $fl_id, 'In Progress', 'Delivered');
    } elseif (isset($_POST['approve_cancel'])) {
        flUpdateStatus($db, $order_id, $fl_id, 'Cancel Requested', 'Cancelled');
    } elseif (isset($_POST['reject_cancel'])) {
        flUpdateStatus($db, $order_id, $fl_id, 'Cancel Requested', 'In Progress');
    } elseif (isset($_POST['complete_order'])) {
        // Table name must be lowercase `order`: on Linux hosting (InfinityFree)
        // MySQL table names are case-sensitive and `ORDER` does not exist.
        $ord = $db->prepare(
            "SELECT client_id, freelancer_id, service_id, order_subtotal
             FROM `order`
             WHERE order_id = ? AND freelancer_id = ? AND order_status = 'Delivered'"
        );
        $ord->bind_param('ss', $order_id, $fl_id);
        $ord->execute();
        $ord_row = $ord->get_result()->fetch_assoc();

        if ($ord_row) {
            $db->begin_transaction();
            try {
                flUpdateStatus($db, $order_id, $fl_id, 'Delivered', 'Completed');

                $check = $db->prepare("SELECT payment_id FROM payment WHERE order_id = ?");
                $check->bind_param('s', $order_id);
                $check->execute();

                if ($check->get_result()->num_rows == 0) {
                    $payment_id     = generateId('P', 'payment', 'payment_id');
                    $payout_amount  = (float)$ord_row['order_subtotal'];
                    $payment_date   = date('Y-m-d H:i:s');
                    $payment_status = 'Pending';

                    $ins = $db->prepare(
                        "INSERT INTO payment
                            (payment_id, order_id, client_id, freelancer_id, service_id,
                             payment_amount, payment_status, payment_date)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $ins->bind_param('sssssdss', $payment_id, $order_id, $ord_row['client_id'],
                        $ord_row['freelancer_id'], $ord_row['service_id'],
                        $payout_amount, $payment_status, $payment_date);
                    $ins->execute();
                }
                $db->commit();
            } catch (Exception $e) {
                $db->rollback();
                header('Location: freelancer_dashboard.php?error=complete');
                exit();
            }
        }
    }

    header('Location: freelancer_dashboard.php');
    exit();
}

// Update profile information
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_profile'])) {
    $title = sanitize($_POST['professional_title'] ?? '');
    $bio   = sanitize($_POST['freelancer_bio'] ?? '');
    $bank  = sanitize($_POST['freelancer_bankName'] ?? '');
    $acc   = sanitize($_POST['acc_number'] ?? '');

    $upd = $db->prepare(
        "UPDATE freelancer
         SET professional_title=?, freelancer_bio=?, freelancer_bankName=?, acc_number=?
         WHERE freelancer_id=?"
    );
    $upd->bind_param('sssss', $title, $bio, $bank, $acc, $fl_id);
    if ($upd->execute()) {
        header('Location: freelancer_dashboard.php?updated=1');
        exit();
    }
}


// Get freelancer information
$stmt = $db->prepare(
    "SELECT f.*, u.user_firstName, u.user_lastName, u.user_email
     FROM freelancer f
     JOIN user u ON u.user_id = f.user_id
     WHERE f.freelancer_id = ?"
);
$stmt->bind_param('s', $fl_id);
$stmt->execute();
$fl = $stmt->get_result()->fetch_assoc();

$stmtRate = $db->prepare(
    "SELECT
        ROUND(AVG(review_rating),1) AS avg_rating,
        COUNT(*) AS total_reviews
     FROM review
     WHERE freelancer_id = ?"
);

$stmtRate->bind_param('s', $fl_id);
$stmtRate->execute();

$ratingData =
    $stmtRate->get_result()->fetch_assoc();

// Count completed orders

$stmt3 = $db->prepare(
    "SELECT COUNT(*) AS total_completed
     FROM `order`
     WHERE freelancer_id = ?
     AND order_status = 'Completed'"
);

$stmt3->bind_param('s', $fl_id);
$stmt3->execute();

$completed = $stmt3->get_result()->fetch_assoc();

// Calculate total earnings

$stmt4 = $db->prepare(
    "SELECT IFNULL(SUM(order_subtotal),0) AS total_earnings
     FROM `order`
     WHERE freelancer_id = ?
     AND order_status = 'Completed'"
);

$stmt4->bind_param('s', $fl_id);
$stmt4->execute();

$earnings = $stmt4->get_result()->fetch_assoc();

// Calculate success rate

$stmt5 = $db->prepare(
    "SELECT COUNT(*) AS total_orders
     FROM `order`
     WHERE freelancer_id = ?"
);

$stmt5->bind_param('s', $fl_id);
$stmt5->execute();

$total = $stmt5->get_result()->fetch_assoc();

if ($total['total_orders'] > 0) {

    $success_rate =
        ($completed['total_completed'] /
        $total['total_orders']) * 100;

} else {

    $success_rate = 0;
}

// Get latest 5 orders
$stmt2 = $db->prepare(
    "SELECT o.*
     FROM `order` o
     WHERE o.freelancer_id = ?
     ORDER BY o.created_at DESC
     LIMIT 5"
);
$stmt2->bind_param('s', $fl_id);
$stmt2->execute();
$orders = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Get latest profile views
$stmtView = $db->prepare(
    "SELECT profile_views
     FROM freelancer
     WHERE freelancer_id = ?"
);

$stmtView->bind_param('s', $fl_id);
$stmtView->execute();

$profileView = $stmtView->get_result()->fetch_assoc();

// Function to display badge color
function orderStatusClass($status) 
{
    if ($status == 'Pending') { 
        return 'badge-yellow'; 
    } else if ($status == 'In Progress') { 
        return 'badge-orange'; 
    } else if ($status == 'Delivered') { 
        return 'badge-purple'; 
    } else if ($status == 'Completed') { 
        return 'badge-green';
    } else if ($status == 'Cancel Requested') {
        return 'badge-orange';
    } else { 
        return 'badge-red'; 
    }
}

$page_title = 'Freelancer Dashboard';
include 'includes/header.php';
?>

<div class="container" style="padding-top:40px; padding-bottom:60px;">

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> 
            Profile updated successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            Could not complete the order. Please try again.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['published'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> 
            Service published successfully.
        </div>
    <?php endif; ?>

    <div style="margin-bottom:28px;">
        <h1 style="font-family:'Sora',sans-serif; font-size:26px; color:var(--text-dark);">
            Freelancer Workspace
        </h1>
        <p style="color:var(--text-light); font-size:14px; margin-top:4px;">
            View your orders and update your profile information.
        </p>
    </div>

    <!-- Dashboard Statistics -->
    <div class="stats-grid" style="margin-bottom:36px;">
        <div class="stat-card purple-card">
            <div class="stat-label">Total Earnings</div>
            <div class="stat-value">RM<?= number_format($earnings['total_earnings'], 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Success Rate</div>
            <div class="stat-value"><?= round($success_rate) ?>%</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed Orders</div>
            <div class="stat-value">
                <?= $completed['total_completed'] ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Profile Views</div>
            <div class="stat-value">
                <?= (int)($profileView['profile_views'] ?? 0) ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Rating</div>
            <div class="stat-value">
                <?= $ratingData['avg_rating'] ?? 0 ?>
            </div>

            <small>
                <?= $ratingData['total_reviews'] ?>
                reviews
            </small>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:28px; align-items:start;">   
    
        <!-- Recent Orders -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-inbox" style="color:var(--purple);"></i> Recent Orders
            </div>
            <div class="card-body" style="padding:0;">
                <?php if (empty($orders)): ?>
                    <div class="empty-state" style="padding:40px;">
                        <i class="fas fa-tasks"></i>
                        <h3>No Orders Yet</h3>
                        <p>Publish a service to  receive orders.</p>
                        <a href="<?= BASE_URL ?>/publish_service.php" class="btn btn-primary btn-sm" style="margin-top:16px;">Publish Service</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 24px; border-bottom:1px solid var(--border);">
                            <div>
                                <div style="font-weight:600; font-size:14px; color:var(--text-dark);">
                                    Order #<?= sanitize($o['order_id']) ?>
                                </div>
                                <div style="font-size:12px; color:var(--text-light); margin-top:2px;">
                                    <?= date('d M Y', strtotime($o['created_at'])) ?>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-weight:700; color:var(--purple); font-size:14px;">
                                    RM<?= number_format($o['order_price'], 2) ?>
                                </div>
                                <span class="badge <?= orderStatusClass($o['order_status']) ?>" style="margin-top:4px;">
                                    <?= sanitize($o['order_status']) ?>
                                </span>

                                <div style="margin-top:8px;">

                                    <?php if ($o['order_status'] == 'Pending'): ?>

                                        <form method="POST">
                                            <input type="hidden"
                                                name="order_id"
                                                value="<?= sanitize($o['order_id']) ?>">

                                            <button type="submit"
                                                name="start_order"
                                                class="btn btn-primary btn-sm">
                                            Accept Order
                                            </button>
                                        </form>

                                    <?php elseif ($o['order_status'] == 'In Progress'): ?>

                                        <form method="POST">
                                            <input type="hidden"
                                                name="order_id"
                                                value="<?= sanitize($o['order_id']) ?>">

                                            <button type="submit"
                                                name="deliver_order"
                                                class="btn btn-primary btn-sm">
                                            Deliver Work
                                            </button>
                                        </form>

                                    <?php elseif ($o['order_status'] == 'Cancel Requested'): ?>

                                        <form method="POST">

                                            <input type="hidden"
                                                    name="order_id"
                                                    value="<?= sanitize($o['order_id']) ?>">

                                            <div style="display:flex; gap:6px;">

                                                <button type="submit"
                                                        name="approve_cancel"
                                                        class="btn btn-danger btn-sm">
                                                    Approve
                                                </button>

                                                <button type="submit"
                                                        name="reject_cancel"
                                                        class="btn btn-success btn-sm">
                                                    Reject
                                                </button>

                                        </div>

                                        </form>

                                    <?php elseif ($o['order_status'] == 'Delivered'): ?>

                                        <form method="POST">
                                            <input type="hidden"
                                                name="order_id"
                                                value="<?= sanitize($o['order_id']) ?>">

                                            <button type="submit"
                                                name="complete_order"
                                                class="btn btn-success btn-sm"
                                                onclick="return confirm('Mark this order as completed?');">
                                            Mark Completed
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile / Payout Settings -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-user-cog" style="color:var(--purple);"></i> Profile Information
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Professional Title</label>
                        <input type="text" name="professional_title" class="form-control"
                               value="<?= sanitize($fl['professional_title'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Bio</label>
                        <textarea name="freelancer_bio" class="form-control"
                                  style="height:80px;"><?= sanitize($fl['freelancer_bio'] ?? '') ?></textarea>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="form-group">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="freelancer_bankName" class="form-control"
                                   value="<?= sanitize($fl['freelancer_bankName'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="acc_number" class="form-control"
                                   value="<?= sanitize($fl['acc_number'] ?? '') ?>">
                        </div>
                    </div>
                    <button type="submit" name="save_profile" class="btn btn-primary btn-block">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>