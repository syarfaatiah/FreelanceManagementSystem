<?php
require_once 'includes/config.php';
requireClient();
$db = getDB();
$client_id = $_SESSION['client_id'];

// --- 1. PROSES ASYNC AJAX CANCEL ORDER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_order') {
    header('Content-Type: application/json');
    $cancel_id = isset($_POST['cancel_order_id']) ? trim($_POST['cancel_order_id']) : '';
    
    if ($cancel_id === '') {
        echo json_encode(['success' => false, 'message' => 'Invalid Order ID format.']);
        exit;
    }

    // Pending orders are cancelled straight away. Once the freelancer has started
    // (In Progress) the client can only ask, and the freelancer approves or rejects
    // it from their dashboard. Delivered/Completed orders cannot be cancelled.
    $st = $db->prepare("SELECT order_status FROM `order` WHERE order_id = ? AND client_id = ?");
    $st->bind_param('ss', $cancel_id, $client_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
    } elseif ($row['order_status'] === 'Pending') {
        $u = $db->prepare("UPDATE `order` SET order_status = 'Cancelled' WHERE order_id = ? AND client_id = ? AND order_status = 'Pending'");
        $u->bind_param('ss', $cancel_id, $client_id);
        $u->execute();
        echo json_encode(['success' => true, 'status' => 'Cancelled']);
    } elseif ($row['order_status'] === 'In Progress') {
        $u = $db->prepare("UPDATE `order` SET order_status = 'Cancel Requested' WHERE order_id = ? AND client_id = ? AND order_status = 'In Progress'");
        $u->bind_param('ss', $cancel_id, $client_id);
        $u->execute();
        echo json_encode(['success' => true, 'status' => 'Cancel Requested']);
    } else {
        echo json_encode(['success' => false, 'message' => 'This order can no longer be cancelled.']);
    }
    exit;
}

// --- 2. FETCH CLIENT PROFILE (DENGAN PENGIRAAN TOTAL SPENT & ORDERS DINAMIK) ---
$stmt = $db->prepare("
    SELECT 
        c.*, 
        u.user_firstName, 
        u.user_lastName, 
        u.user_email,
        (SELECT SUM(o.order_price) FROM `order` o WHERE o.client_id = c.client_id AND o.order_status = 'Completed') AS total_spent,
        (SELECT COUNT(o.order_id) FROM `order` o WHERE o.client_id = c.client_id AND o.order_status = 'Completed') AS order_count
    FROM client c 
    JOIN user u ON u.user_id = c.user_id 
    WHERE c.client_id = ?
");
$stmt->bind_param('s', $client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

// --- 3. FETCH ALL ORDERS ---
$stmt2 = $db->prepare("SELECT o.*, f.freelancer_fullName, s.service_title, s.image_url FROM `order` o JOIN freelancer f ON f.freelancer_id = o.freelancer_id LEFT JOIN service s ON s.service_id = o.service_id WHERE o.client_id = ? ORDER BY o.created_at DESC LIMIT 10");
$stmt2->bind_param('s', $client_id);
$stmt2->execute();
$orders = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// --- 4. FETCH SAVED FREELANCERS ---
$saved_ids = array_filter(explode(',', $client['saved_freelancer'] ?? ''));
$saved_freelancers = [];
if (!empty($saved_ids)) {
    $placeholders = implode(',', array_fill(0, count($saved_ids), '?'));
    $stmt3 = $db->prepare("SELECT f.*, u.user_email FROM freelancer f JOIN user u ON u.user_id = f.user_id WHERE f.freelancer_id IN ($placeholders) LIMIT 2");
    $stmt3->bind_param(str_repeat('s', count($saved_ids)), ...$saved_ids);
    $stmt3->execute();
    $saved_freelancers = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
}

// --- 5. STATUS MAP DEFINITION ---
$statusMap = [
    'pending'          => ['label' => 'PENDING',          'style' => 'background:#fef08a; color:#854d0e;'],
    'in progress'      => ['label' => 'IN PROGRESS',      'style' => 'background:#ffedd5; color:#c2410c;'],
    'delivered'        => ['label' => 'DELIVERED',        'style' => 'background:#dbeafe; color:#1d4ed8;'],
    'completed'        => ['label' => 'COMPLETED',        'style' => 'background:#dcfce7; color:#15803d;'],
    'cancelled'        => ['label' => 'CANCELLED',        'style' => 'background:#fee2e2; color:#b91c1c;'],
    'cancel requested' => ['label' => 'CANCEL REQUESTED', 'style' => 'background:#fde8d8; color:#9a3412;'],
];

$page_title = 'Client Dashboard';
include 'includes/header.php';
?>

<style>
    body { background-color: #fdfaf2; font-family: 'Poppins', 'Inter', sans-serif; }
    .hub-container { max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: 280px 1fr; gap: 40px; }
    .profile-card-left { background: #f1effa; border-radius: 24px; padding: 30px 20px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
    .avatar-circle { width: 90px; height: 90px; background: #632b9b; color: #fff; font-size: 32px; font-weight: bold; display: flex; align-items: center; justify-content: center; border-radius: 24px; margin: 0 auto 15px auto; }
    .stats-row { display: flex; justify-content: space-around; margin-top: 25px; border-top: 1px solid #e2e0eb; padding-top: 15px; }
    .stats-val { font-size:18px; font-weight:800; color:#000; margin-top:4px; }
    .stats-lbl { font-size:11px; font-weight:700; color:#7a7886; text-transform:uppercase; }
    .payment-widget { background: #02093a; border-radius: 24px; padding: 20px; margin-top: 20px; color: #fff; }
    .btn-purple { background:#5c2d91; color:#fff; font-size:11px; font-weight:600; width:100%; border-radius:12px; padding: 8px 0; border:none; cursor:pointer; }
    .section-title { font-size: 16px; font-weight: 700; color: #000; margin-bottom: 15px; }
    .order-row-card { background: #f1effa; border-radius: 30px; padding: 15px 25px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px; }
    .order-img { width: 65px; height: 65px; border-radius: 16px; object-fit: cover; background: #cbd5e1; display:flex; align-items:center; justify-content:center; }
    .status-custom-badge { font-size: 11px; font-weight: 800; padding: 6px 14px; border-radius: 12px; letter-spacing: 0.5px; }
    .freelancer-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .freelancer-card { background: #f1effa; border-radius: 24px; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; }
    .avatar-sm { width: 50px; height: 50px; background: #632b9b; color: #fff; font-size: 18px; font-weight: bold; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
    
    .btn-cancel { background: #fee2e2; color: #b91c1c; font-size: 11px; font-weight: 700; border-radius: 12px; padding: 6px 14px; border: 1px solid #fca5a5; cursor: pointer; transition: background 0.2s; }
    .btn-cancel:hover { background: #fca5a5; }
    
    .btn-rating { background: #fef08a; color: #854d0e; font-size: 11px; font-weight: 700; border-radius: 12px; padding: 6px 14px; border: 1px solid #fde047; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: background 0.2s; }
    .btn-rating:hover { background: #fde047; }

    /* --- CSS UNTUK MODAL --- */
    .modal-bg { 
        display: none; 
        position: fixed; 
        z-index: 9999; 
        left: 0; 
        top: 0; 
        width: 100%; 
        height: 100%; 
        background-color: rgba(0,0,0,0.5); 
        align-items: center; 
        justify-content: center; 
    }
    .modal-box { 
        background: #fff; 
        padding: 30px; 
        border-radius: 24px; 
        width: 100%; 
        max-width: 420px; 
        position: relative; 
        box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
    }
    .form-group { margin-bottom: 16px; text-align: left; }
    .form-row { display: flex; gap: 15px; margin-bottom: 16px; }
    .form-row .form-group { flex: 1; margin-bottom: 0; }
    .form-lbl-sm { font-size: 12px; font-weight: 600; color: #7a7886; display: block; margin-bottom: 6px; }
    .modal-input { 
        width: 100%; 
        padding: 11px 14px; 
        border: 1px solid #e2e0eb; 
        border-radius: 12px; 
        font-size: 14px; 
        outline: none; 
        box-sizing: border-box;
    }
    .modal-input:focus { border-color: #5c2d91; }
</style>

<div class="container" style="padding: 40px 0 60px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
        <div style="font-size: 22px; font-weight:800; color:#5c2d91;">Do4Me <span style="color:#9e9cb2; font-weight:400; margin-left:5px;">| Buyer Hub</span></div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success" style="margin-bottom:20px;"><i class="fas fa-check-circle"></i> Payment successful! Your order has been placed.</div>
    <?php endif; ?>
    <?php if (isset($_GET['reviewed'])): ?>
        <div class="alert alert-success" style="margin-bottom:20px;"><i class="fas fa-check-circle"></i> Thank you! Your review has been submitted.</div>
    <?php endif; ?>

    <div class="hub-container">
        <div>
            <div class="profile-card-left">
                <div class="avatar-circle"><?= strtoupper(substr($client['user_firstName'] ?? 'U', 0, 1) . substr($client['user_lastName'] ?? '', 0, 1)) ?></div>
                <div style="font-size: 18px; font-weight: 800; color: #000;"><?= sanitize(($client['user_firstName'] ?? '') . ' ' . ($client['user_lastName'] ?? '')) ?></div>
                <div style="font-size: 12px; color: #7a7886; margin-top: 2px;">Client Account</div>
                
                <div class="stats-row">
                    <div>
                        <div class="stats-lbl">Total Spent</div>
                        <div class="stats-val">RM<?= number_format($client['total_spent'] ?? 0, 2) ?></div>
                    </div>
                    <div style="border-left: 1px solid #e2e0eb;"></div>
                    <div>
                        <div class="stats-lbl">Orders</div>
                        <div class="stats-val"><?= (int)($client['order_count'] ?? 0) ?></div>
                    </div>
                </div>
            </div>

            <div class="payment-widget">
                <div style="font-size: 11px; color: #a3aed0; font-weight: 600;">Payment method</div>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 13px; font-weight: 600;"><i class="fas fa-credit-card" style="color:#f59e0b;"></i> Visa Card</div>
                <button onclick="toggleModal(true)" class="btn-purple" style="margin-top:15px;">Add New Method</button>
            </div>
        </div>

        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <div class="section-title" style="margin-bottom:0;">My Orders</div>
            </div>

            <?php if (empty($orders)): ?>
                <div class="order-row-card" style="justify-content:center; padding:30px; color:#7a7886;">No orders found.</div>
            <?php else: ?>
                <?php foreach ($orders as $o):
                    $dbStatusRaw = trim($o['order_status'] ?? 'Pending');
                    $dbStatusLower = strtolower($dbStatusRaw);
                    
                    $currStatus = $statusMap[$dbStatusLower] ?? ['label' => strtoupper($dbStatusRaw), 'style' => 'background:#f3e8ff; color:#6b21a8;'];
                    $order_id   = $o['order_id'] ?? ''; 
                ?>
                    <div class="order-row-card">
                        <div style="display:flex; align-items:center; gap:15px; flex: 1;">
                            <?php if (!empty($o['image_url'])): ?>
                                <img src="uploads/services/<?= sanitize($o['image_url']) ?>" class="order-img" alt="service">
                            <?php else: ?>
                                <div class="order-img"><i class="fas fa-tasks" style="color:#64748b;"></i></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:700; font-size:14px; color:#000;"><?= sanitize($o['service_title'] ?? 'Custom Request') ?></div>
                                <div style="font-size:11px; color:#7a7886; margin-top:2px;">Seller: <?= sanitize($o['freelancer_fullName'] ?? 'Freelancer') ?></div>
                                <div style="font-size:10px; color:#cbd5e1;">ID: <?= sanitize($order_id) ?></div>
                            </div>
                        </div>
                        
                        <div style="display:flex; align-items:center; gap:20px;">
                            <div>
                                <div class="stats-lbl">Status</div>
                                <div id="text-status-<?= sanitize($order_id) ?>" style="font-size:12px; color:#7a7886; font-style:italic; margin-top:1px;">
                                    <?= sanitize($dbStatusRaw) ?>
                                </div>
                            </div>
                            
                            <div>
                                <span id="badge-status-<?= sanitize($order_id) ?>" class="status-custom-badge" style="<?= $currStatus['style'] ?>">
                                    <?= $currStatus['label'] ?>
                                </span>
                            </div>

                            <div id="cancel-container-<?= sanitize($order_id) ?>" style="display: inline-flex; align-items: center;">
                                <?php if (($dbStatusLower === 'completed' || $dbStatusLower === 'delivered') && !empty($o['review_submitted'])): ?>
                                    <span class="btn-rating" style="opacity:.7; cursor:default;"><i class="fas fa-check"></i> RATED</span>
                                <?php elseif ($dbStatusLower === 'completed' || $dbStatusLower === 'delivered'): ?>
                                    <a href="review.php?order_id=<?= urlencode($order_id) ?>&amp;freelancer_id=<?= urlencode($o['freelancer_id'] ?? '') ?>" class="btn-rating">
                                        <i class="fas fa-star"></i> RATING
                                    </a>
                                <?php elseif ($dbStatusLower === 'pending'): ?>
                                    <button onclick="confirmCancel('<?= sanitize($order_id) ?>', false)" class="btn-cancel">
                                        <i class="fas fa-times-circle"></i> CANCEL
                                    </button>
                                <?php elseif ($dbStatusLower === 'in progress'): ?>
                                    <button onclick="confirmCancel('<?= sanitize($order_id) ?>', true)" class="btn-cancel">
                                        <i class="fas fa-times-circle"></i> REQUEST CANCEL
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div>
                                <a href="submit_report.php?freelancer_id=<?= urlencode($o['freelancer_id'] ?? '') ?>&amp;service_id=<?= urlencode($o['service_id'] ?? '') ?>"
                                   style="display:inline-flex;align-items:center;gap:6px;background:#fff0f0;color:#c0392b;border:1.5px solid #fca5a5;padding:6px 14px;border-radius:10px;font-size:11px;font-weight:700;text-decoration:none;transition:background 0.2s;"
                                   onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fff0f0'">
                                    <i class="fas fa-flag"></i> REPORT
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="section-title" style="margin-top:30px; margin-bottom:15px;">Saved Freelancers</div>
            <?php if (empty($saved_freelancers)): ?>
                <div class="freelancer-card" style="justify-content:center; color:#7a7886;">No bookmarked talent yet.</div>
            <?php else: ?>
                <div class="freelancer-grid">
                    <?php foreach ($saved_freelancers as $sf): ?>
                        <div class="freelancer-card">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div class="avatar-sm"><?= strtoupper(substr($sf['freelancer_fullName'] ?? 'F', 0, 2)) ?></div>
                                <div>
                                    <div style="font-weight:700; font-size:14px; color:#000;"><?= sanitize($sf['freelancer_fullName']) ?></div>
                                    <div style="font-size:11px; color:#7a7886; margin-top:1px;"><?= sanitize($sf['professional_title'] ?? 'General Specialist') ?></div>
                                </div>
                            </div>
                            <div><i class="fas fa-heart" style="color: #dc2626; cursor: pointer;"></i></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="paymentModal" class="modal-bg">
    <div class="modal-box">
        <span onclick="toggleModal(false)" style="position:absolute; right:20px; top:15px; font-size:20px; color:#7a7886; cursor:pointer; font-weight:bold;">&times;</span>
        <div style="text-align:center; margin-bottom:20px;">
            <div style="width:50px; height:50px; background:#f1effa; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 10px auto;"><i class="fas fa-credit-card" style="color:#5c2d91; font-size:20px;"></i></div>
            <h3 style="font-size:18px; font-weight:800; color:#000; margin:0;">Add Payment Method</h3>
        </div>
        <form onsubmit="savePaymentCard(event)">
            <div class="form-group">
                <label class="form-lbl-sm">Cardholder Name</label>
                <input type="text" placeholder="e.g. Md Basri" required class="modal-input">
            </div>

            <div class="form-group">
                <label class="form-lbl-sm">Card Number</label>
                <input type="text" pattern="\d{16}" maxlength="16" placeholder="1234 5678 1234 5678" required class="modal-input">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-lbl-sm">Expiry Date</label>
                    <input type="text" placeholder="MM/YY" maxlength="5" pattern="(0[1-9]|1[0-2])\/[0-9]{2}" required class="modal-input">
                </div>
                <div class="form-group">
                    <label class="form-lbl-sm">CVV</label>
                    <input type="password" placeholder="123" maxlength="3" pattern="\d{3}" required class="modal-input">
                </div>
            </div>

            <button type="submit" class="btn-purple" style="padding:12px 0; font-size:13px; margin-top:5px;">Save Card Method</button>
        </form>
    </div>
</div>

<script>
function toggleModal(show) {
    document.getElementById('paymentModal').style.display = show ? 'flex' : 'none';
}
function savePaymentCard(e) {
    e.preventDefault();
    alert('Success! Your new Visa card method has been securely linked.');
    toggleModal(false);
}

function confirmCancel(order_id, isRequest) {
    if (!order_id) {
        alert('Error: Invalid Order ID format.');
        return;
    }
    const question = isRequest
        ? 'The freelancer has already started. Send a cancellation request for order ' + order_id + '?'
        : 'Are you sure you want to cancel order ' + order_id + '?';
    if (!confirm(question)) return;

    const formData = new FormData();
    formData.append('action', 'cancel_order');
    formData.append('cancel_order_id', order_id);

    fetch(window.location.pathname, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert('Error: ' + data.message);
                return;
            }
            const requested = data.status === 'Cancel Requested';
            alert(requested ? 'Cancellation request sent to the freelancer.' : 'Cancellation is successful');

            const textStatus = document.getElementById('text-status-' + order_id);
            if (textStatus) textStatus.innerText = data.status;

            const badgeStatus = document.getElementById('badge-status-' + order_id);
            if (badgeStatus) {
                badgeStatus.innerText = data.status.toUpperCase();
                badgeStatus.style.cssText = requested
                    ? 'background:#fde8d8; color:#9a3412;'
                    : 'background:#fee2e2; color:#b91c1c;';
            }

            const container = document.getElementById('cancel-container-' + order_id);
            if (container) container.innerHTML = '';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Something went wrong. Please check connection.');
        });
}
</script>

<?php include 'includes/footer.php'; ?>