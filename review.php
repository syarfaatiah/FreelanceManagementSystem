<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
requireClient(); // Pastikan hanya client yang login boleh masuk
$db = getDB();

// 1. Ambil data dari URL GET
$order_id      = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$freelancer_id = isset($_GET['freelancer_id']) ? trim($_GET['freelancer_id']) : '';
$client_id     = $_SESSION['client_id'];

// Ambil maklumat order & freelancer untuk paparan profil ringkas
$order_valid = false;
$service_title = "Service Request";
$freelancer_name = "Freelancer";

if (!empty($order_id)) {
    $stmt = $db->prepare("
        SELECT o.*, f.freelancer_fullName, s.service_title 
        FROM `order` o
        JOIN freelancer f ON f.freelancer_id = o.freelancer_id
        LEFT JOIN service s ON s.service_id = o.service_id
        WHERE o.order_id = ? AND o.client_id = ?
    ");
    $stmt->bind_param('ss', $order_id, $client_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    // Only delivered or completed orders can be reviewed
    if ($res && in_array($res['order_status'], ['Delivered', 'Completed'], true)) {
        $order_valid = true;
        $service_title = $res['service_title'] ?? 'Custom Request';
        $freelancer_name = $res['freelancer_fullName'];
        $freelancer_id = $res['freelancer_id']; // backup jika tak ada di URL
    }
}

// Jika order tidak sah atau bukan milik client ini, sekat akses
if (!$order_valid) {
    die("<div style='padding:50px; text-align:center; font-family:sans-serif;'><h3>Error: Invalid or unauthorized order session.</h3><a href='client_dashboard.php'>Back to Dashboard</a></div>");
}

// 2. Proses bila client hantar form (POST)
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating_val = isset($_POST['rating_value']) ? (int)$_POST['rating_value'] : 0;
    $feedback   = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';
    
    // Validasi input
    if ($rating_val < 1 || $rating_val > 5) {
        $error_msg = "Please select a rating star between 1 and 5.";
    } else {
        // Periksa sama ada order ini dah pernah di-review sebelum ini
        $chk = $db->prepare("SELECT order_id FROM review WHERE order_id = ?");
        $chk->bind_param('s', $order_id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error_msg = "You have already submitted a review for this order.";
        } else {
            // review_id is generated here instead of relying on a database trigger
            $review_id = generateId('R', 'review', 'review_id');
            $feedback  = sanitize($feedback);

            $db->begin_transaction();
            try {
                $ins = $db->prepare("INSERT INTO `review` (review_id, review_rating, review_comment, order_id, freelancer_id, review_created) VALUES (?, ?, ?, ?, ?, CURDATE())");
                $ins->bind_param('sisss', $review_id, $rating_val, $feedback, $order_id, $freelancer_id);
                $ins->execute();

                $mark = $db->prepare("UPDATE `order` SET review_submitted = 1 WHERE order_id = ?");
                $mark->bind_param('s', $order_id);
                $mark->execute();

                $db->commit();
                header('Location: client_dashboard.php?reviewed=1');
                exit();
            } catch (Exception $e) {
                $db->rollback();
                $error_msg = "Failed to submit review. Please try again.";
            }
        }
    }
}

$page_title = 'Submit Review';
include 'includes/header.php';
?>

<style>
    body { background-color: #fdfaf2; font-family: 'Poppins', 'Inter', sans-serif; }
    .review-container { max-width: 600px; margin: 60px auto; background: #f1effa; border-radius: 30px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
    .back-link { display: inline-flex; align-items: center; gap: 6px; color: #7a7886; font-size: 13px; text-decoration: none; font-weight: 600; margin-bottom: 25px; transition: color 0.2s; }
    .back-link:hover { color: #5c2d91; }
    .page-main-title { font-size: 24px; font-weight: 800; color: #5c2d91; margin-bottom: 5px; }
    .order-info-box { background: #fff; padding: 15px 20px; border-radius: 16px; margin-bottom: 30px; border: 1px solid #e2e0eb; }
    
    /* Rekabentuk Bintang Interaktif */
    .star-rating-area { display: flex; flex-direction: row-reverse; justify-content: center; gap: 12px; margin: 20px 0 30px 0; }
    .star-rating-area input { display: none; }
    .star-rating-area label { font-size: 36px; color: #cbd5e1; cursor: pointer; transition: color 0.2s, transform 0.1s; }
    .star-rating-area label:hover,
    .star-rating-area label:hover ~ label,
    .star-rating-area input:checked ~ label { color: #f59e0b; transform: scale(1.1); }
    
    .feedback-textarea { width: 100%; min-height: 120px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 16px; padding: 15px; font-family: inherit; font-size: 14px; color: #000; resize: vertical; box-sizing: border-box; outline: none; transition: border-color 0.2s; }
    .feedback-textarea:focus { border-color: #5c2d91; box-shadow: 0 0 0 3px rgba(92, 45, 145, 0.1); }
    .btn-submit-review { background: #5c2d91; color: #fff; border: none; width: 100%; padding: 14px 0; border-radius: 16px; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 20px; transition: background 0.2s; }
    .btn-submit-review:hover { background: #4a2275; }
    
    .alert-box { padding: 12px 20px; border-radius: 12px; font-size: 13px; font-weight: 600; margin-bottom: 20px; text-align: center; }
    .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
</style>

<div class="container">
    <div class="review-container">
        <a href="client_dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Buyer Hub
        </a>

        <h2 class="page-main-title">Share Your Experience</h2>
        <p style="color: #7a7886; font-size: 14px; margin-bottom: 25px; margin-top: 0;">Your feedback helps freelancer improve and helps other buyers make better choices.</p>

        <?php if (!empty($success_msg)): ?>
            <div class="alert-box alert-success"><i class="fas fa-check-circle"></i> <?= $success_msg ?></div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert-box alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error_msg ?></div>
        <?php endif; ?>

        <div class="order-info-box">
            <div style="font-size: 11px; font-weight: 700; color: #a3aed0; text-transform: uppercase; letter-spacing: 0.5px;">Service Ordered</div>
            <div style="font-size: 15px; font-weight: 700; color: #000; margin-top: 2px;"><?= sanitize($service_title) ?></div>
            <div style="font-size: 12px; color: #7a7886; margin-top: 4px;"><i class="fas fa-user-tie" style="color:#632b9b; margin-right:4px;"></i> Seller: <strong><?= sanitize($freelancer_name) ?></strong></div>
            <div style="font-size: 11px; color: #cbd5e1; margin-top: 6px;">Order ID: <?= sanitize($order_id) ?></div>
        </div>

        <form method="POST" action="">
            <div style="text-align: center;">
                <label style="font-weight: 700; font-size: 15px; color: #000;">How would you rate this service?</label>
                
                <div class="star-rating-area">
                    <input type="radio" id="star5" name="rating_select" value="5" onclick="setRatingValue(5)">
                    <label for="star5" title="5 Stars"><i class="fas fa-star"></i></label>
                    
                    <input type="radio" id="star4" name="rating_select" value="4" onclick="setRatingValue(4)">
                    <label for="star4" title="4 Stars"><i class="fas fa-star"></i></label>
                    
                    <input type="radio" id="star3" name="rating_select" value="3" onclick="setRatingValue(3)">
                    <label for="star3" title="3 Stars"><i class="fas fa-star"></i></label>
                    
                    <input type="radio" id="star2" name="rating_select" value="2" onclick="setRatingValue(2)">
                    <label for="star2" title="2 Stars"><i class="fas fa-star"></i></label>
                    
                    <input type="radio" id="star1" name="rating_select" value="1" onclick="setRatingValue(1)">
                    <label for="star1" title="1 Star"><i class="fas fa-star"></i></label>
                </div>
            </div>

            <input type="hidden" id="rating_value" name="rating_value" value="0">

            <div style="margin-top: 20px;">
                <label style="font-weight: 700; font-size: 14px; color: #000; display: block; margin-bottom: 8px;">Write Your Review</label>
                <textarea class="feedback-textarea" name="feedback" placeholder="Describe your experience with the seller, work quality, and delivery speed..." required></textarea>
            </div>

            <button type="submit" class="btn-submit-review">
                <i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Submit Review
            </button>
        </form>
    </div>
</div>

<script>
function setRatingValue(val) {
    document.getElementById('rating_value').value = val;
}
</script>

<?php include 'includes/footer.php'; ?>