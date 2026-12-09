<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
requireClient();
$db = getDB();

// 1. Secure and sanitize incoming service page parameter request
$service_id = sanitize($_GET['service'] ?? '');
if (!$service_id) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$stmt = $db->prepare(
    "SELECT s.*, f.freelancer_fullName, f.freelancer_id
     FROM service s
     JOIN freelancer f ON f.freelancer_id = s.freelancer_id
     WHERE s.service_id = ? AND s.is_active = 1"
);
$stmt->bind_param('s', $service_id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
if (!$service) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

// ERD calculation: order_subtotal, service_fee (5%), total_amount
$order_subtotal = (float)$service['service_price'];
$service_fee    = round($order_subtotal * 0.05, 2);
$total_amount   = $order_subtotal + $service_fee;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read and map input values securely
    $raw_method = $_POST['payment_method'] ?? 'FPX';
    
    // Explicit map matching the database ENUM schema layout options
    $payment_method = ($raw_method === 'FPX') ? 'Online Banking (FPX)' : 'Credit/Debit Card';
    $bank_name = ($raw_method === 'FPX') ? sanitize($_POST['bank_name'] ?? '') : '';

    if ($raw_method === 'FPX' && empty($bank_name)) {
        $error = 'Please select your bank for FPX transfer.';
    } else {
        // Pull directly from the global session to avoid local variable overwrites
        $session_client_id = $_SESSION['client_id'] ?? '';
        
        if (empty($session_client_id) || $session_client_id === 'XXXXX') {
            $error = 'Invalid client session context. Please use a Buyer account to checkout.';
        } else {
            // Programmatic ID Generation (Fixed 'order' string for lower-case Linux tables)
            $order_id  = generateId('O', 'order', 'order_id');
            $fl_id     = $service['freelancer_id'];
            $today     = date('Y-m-d H:i:s');
            $status    = 'Pending';
            $order_title = ''; // Explicitly provide blank string for NOT NULL table column definition

            $db->begin_transaction();
            try {
                // FIXED: Re-ordered query columns to place 9 strings first, then 4 decimals
                $ins = $db->prepare(
                    "INSERT INTO `order`
                        (order_id, order_title, order_status, payment_method, 
                         bank_name, created_at, client_id, freelancer_id, service_id,
                         order_price, order_subtotal, service_fee, total_amount)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                
                // Exactly 13 parameters parsed securely: 'sssssssssdddd'
                $ins->bind_param(
                    'sssssssssdddd',
                    $order_id, $order_title, $status, $payment_method,
                    $bank_name, $today, $session_client_id, $fl_id, $service_id,
                    $total_amount, $order_subtotal, $service_fee, $total_amount
                );
                $ins->execute();

                $db->commit();
                header('Location: ' . BASE_URL . '/client_dashboard.php?success=1');
                exit();
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Transaction failed. Please try again.';
            }
        }
    }
}

$page_title = 'Checkout';
include 'includes/header.php';
?>

<style>
    .payment-options-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 20px;
    }
    .payment-card {
        border: 1px solid #ccc;
        padding: 15px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        background: #fff;
        transition: border-color 0.2s;
    }
    .payment-card.selected {
        border: 2px solid var(--purple, #632b9b);
    }
    .payment-card input[type="radio"] {
        margin-top: 3px;
        cursor: pointer;
    }
    .card-fields-group {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 10px;
    }
    .form-control-sharp {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ccc;
        outline: none;
        background: #fff;
        font-size: 14px;
        box-sizing: border-box;
    }
    .form-control-sharp:focus {
        border-color: var(--purple, #632b9b);
    }
    .hidden-panel {
        display: none;
    }
</style>

<div class="container" style="padding-top:40px; padding-bottom:60px;">
    <div style="max-width:900px; margin:0 auto; display:grid; grid-template-columns:1.5fr 1fr; gap:28px;">

        <div class="card" style="border-radius:0px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
            <div class="card-header" style="font-weight:bold;">
                <i class="fas fa-lock" style="color:var(--purple, #632b9b);"></i> Secure Payment
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-error" style="border-radius:0px;"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <form method="POST" id="checkoutForm">
                    <input type="hidden" name="payment_method" id="paymentMethodInput" value="FPX">

                    <label class="form-label" style="font-weight:bold; display:block; margin-bottom:10px;">Select Payment Method</label>
                    
                    <div class="payment-options-grid">
                        <div class="payment-card selected" id="cardOptFPX" onclick="switchPaymentMethod('FPX')">
                            <input type="radio" id="radioFPX" name="pay_selector" checked>
                            <div>
                                <div style="font-weight:600; font-size:14px; color:#000;">Online Banking (FPX)</div>
                                <div style="font-size:12px; color:var(--text-light, #666);">Direct bank transfer</div>
                            </div>
                        </div>

                        <div class="payment-card" id="cardOptCard" onclick="switchPaymentMethod('CARD')">
                            <input type="radio" id="radioCard" name="pay_selector">
                            <div>
                                <div style="font-weight:600; font-size:14px; color:#000;">Credit / Debit Card</div>
                                <div style="font-size:12px; color:var(--text-light, #666);">Visa, Mastercard, etc.</div>
                            </div>
                        </div>
                    </div>

                    <div id="panelFPX" class="form-group">
                        <label class="form-label" style="font-weight:bold;">Bank</label>
                        <select name="bank_name" id="bankSelect" class="form-control-sharp" required>
                            <option value="">— Choose your bank —</option>
                            <option value="Maybank2u">Maybank2u / FPX</option>
                            <option value="CIMB Clicks">CIMB Clicks</option>
                            <option value="RHB Now">RHB Bank</option>
                            <option value="Bank Islam">Bank Islam FPX</option>
                            <option value="Bank Rakyat">Bank Rakyat</option>
                            <option value="Public Bank">Public Bank</option>
                            <option value="Hong Leong">Hong Leong Connect</option>
                            <option value="Bank Simpanan Nasional">Bank Simpanan Nasional</option>
                            <option value="Am Bank">Am Bank</option>
                            <option value="Bank Muamalat">Bank Muamalat</option>
                            <option value="Affin Bank">Affin Bank</option>
                            <option value="Agro Bank">Agro Bank</option>
                            <option value="Alliance Bank">Alliance Bank</option>
                            <option value="HSBC Bank">HSBC Bank</option>
                            <option value="United Overseas Bank">United Overseas Bank</option>
                            <option value="Standard Chartered Bank">Standard Chartered Bank</option>
                            <option value="OCBC Bank">OCBC Bank</option>
                            <option value="Kuwait Finance House">Kuwait Finance House</option>
                        </select>
                    </div>

                    <div id="panelCard" class="hidden-panel">
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label class="form-label" style="font-weight:bold;">Card Number</label>
                            <input type="text" id="cardNumber" class="form-control-sharp" placeholder="0000 0000 0000 0000" maxlength="19">
                        </div>
                        <div class="form-group card-fields-group" style="margin-bottom: 20px;">
                            <div>
                                <label class="form-label" style="font-weight:bold;">Expiry Date</label>
                                <input type="text" id="cardExpiry" class="form-control-sharp" placeholder="MM / YY" maxlength="5">
                            </div>
                            <div>
                                <label class="form-label" style="font-weight:bold;">CVV</label>
                                <input type="text" id="cardCVV" class="form-control-sharp" placeholder="123" maxlength="3">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="border-radius:0px; background:var(--purple, #632b9b); font-weight:bold;">
                        <i class="fas fa-lock"></i> Confirm & Pay RM<?= number_format($total_amount, 2) ?>
                    </button>
                </form>
            </div>
        </div>

        <div>
            <div class="order-box" style="border-radius:0px; background:#fff; border:1px solid #ccc; padding:20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                <div style="font-weight:700; font-size:15px; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border, #ccc); color:#000;">
                    Order Summary
                </div>
                <div style="font-weight:600; font-size:14px; color:var(--text-dark, #000); margin-bottom:14px;">
                    <?= sanitize($service['service_title']) ?>
                </div>
                <div style="font-size:12px; color:var(--text-light, #555); margin-bottom:6px;">
                    By: <?= sanitize($service['freelancer_fullName']) ?>
                </div>

                <div style="border-top:1px solid var(--border, #ccc); padding-top:14px; margin-top:14px;">
                    <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:8px; color:var(--text-mid, #444);">
                        <span>Service Price</span>
                        <span style="font-weight:bold;">RM<?= number_format($order_subtotal, 2) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:14px; color:var(--text-mid, #444);">
                        <span>Platform Fee (5%)</span>
                        <span style="font-weight:bold;">RM<?= number_format($service_fee, 2) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:800; padding-top:12px; border-top:2px solid var(--border, #ccc);">
                        <span>Total</span>
                        <span style="color:var(--purple, #632b9b);">RM<?= number_format($total_amount, 2) ?></span>
                    </div>
                </div>

                <p style="font-size:11px; color:var(--text-light, #666); margin-top:16px; text-align:center;">
                    <i class="fas fa-shield-alt" style="color:#16a34a;"></i> Your payment is held securely until the order is completed.
                </p>
            </div>
        </div>

    </div>
</div>

<script>
function switchPaymentMethod(method) {
    document.getElementById('paymentMethodInput').value = method;

    document.getElementById('cardOptFPX').classList.remove('selected');
    document.getElementById('cardOptCard').classList.remove('selected');
    document.getElementById('radioFPX').checked = false;
    document.getElementById('radioCard').checked = false;

    if (method === 'FPX') {
        document.getElementById('cardOptFPX').classList.add('selected');
        document.getElementById('radioFPX').checked = true;
        
        document.getElementById('panelFPX').classList.remove('hidden-panel');
        document.getElementById('panelCard').classList.add('hidden-panel');
        
        document.getElementById('bankSelect').required = true;
        
        document.getElementById('cardNumber').required = false;
        document.getElementById('cardExpiry').required = false;
        document.getElementById('cardCVV').required = false;
    } else if (method === 'CARD') {
        document.getElementById('cardOptCard').classList.add('selected');
        document.getElementById('radioCard').checked = true;
        
        document.getElementById('panelFPX').classList.add('hidden-panel');
        document.getElementById('panelCard').classList.remove('hidden-panel');
        
        document.getElementById('bankSelect').required = false;
        
        document.getElementById('cardNumber').required = true;
        document.getElementById('cardExpiry').required = true;
        document.getElementById('cardCVV').required = true;
    }
}
</script>

<?php include 'includes/footer.php'; ?>