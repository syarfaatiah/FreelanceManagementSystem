<?php
require_once 'includes/config.php';
$db = getDB();

$service_id = sanitize($_GET['id'] ?? '');
if (!$service_id) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

$stmt = $db->prepare(
    "SELECT s.*, f.freelancer_fullName, f.professional_title, f.freelancer_bio,
            f.freelancer_id, f.profile_views,
            u.user_email,
            COALESCE(AVG(r.review_rating), 0) AS avg_rating,
            COUNT(r.review_id)                AS review_count,
            (SELECT COUNT(*) FROM `order` o
             WHERE o.freelancer_id = f.freelancer_id
               AND o.order_status = 'Completed')          AS completed_order,
            (SELECT COUNT(*) FROM `order` o
             WHERE o.freelancer_id = f.freelancer_id)     AS total_orders
     FROM service s
     JOIN freelancer f ON f.freelancer_id = s.freelancer_id
     JOIN user u ON u.user_id = f.user_id
     LEFT JOIN review r ON r.freelancer_id = f.freelancer_id
     WHERE s.service_id = ? AND s.is_active = 1
     GROUP BY s.service_id"
);
$stmt->bind_param('s', $service_id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();

if (!$service) { header('Location: ' . BASE_URL . '/homepage.php'); exit(); }

// Calculate success_rate live (same logic as freelancer_dashboard.php)
$service['success_rate'] = $service['total_orders'] > 0
    ? round(($service['completed_order'] / $service['total_orders']) * 100)
    : 0;

$upd = $db->prepare("UPDATE freelancer SET profile_views = profile_views + 1 WHERE freelancer_id = ?");
$upd->bind_param('s', $service['freelancer_id']);
$upd->execute();

$is_saved = false;
if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'Client') {
    $client_id = $_SESSION['client_id'];
    if (isset($_POST['toggle_save'])) {
        $selC = $db->prepare("SELECT saved_freelancer FROM client WHERE client_id = ?");
        $selC->bind_param('s', $client_id);
        $selC->execute();
        $saved = $selC->get_result()->fetch_assoc()['saved_freelancer'] ?? '';
        $ids   = array_filter(explode(',', $saved));
        $fl_id = $service['freelancer_id'];
        if (in_array($fl_id, $ids)) { $ids = array_diff($ids, [$fl_id]); } else { $ids[] = $fl_id; }
        $new = implode(',', array_filter($ids));
        $updC = $db->prepare("UPDATE client SET saved_freelancer = ? WHERE client_id = ?");
        $updC->bind_param('ss', $new, $client_id);
        $updC->execute();
        header('Location: ' . BASE_URL . '/service_details.php?id=' . urlencode($service_id));
        exit();
    }
    $selC2 = $db->prepare("SELECT saved_freelancer FROM client WHERE client_id = ?");
    $selC2->bind_param('s', $client_id);
    $selC2->execute();
    $saved_raw = $selC2->get_result()->fetch_assoc()['saved_freelancer'] ?? '';
    $is_saved  = in_array($service['freelancer_id'], array_filter(explode(',', $saved_raw)));
}

$revStmt = $db->prepare(
    "SELECT r.*, o.client_id,
            CONCAT(u.user_firstName, ' ', u.user_lastName) AS reviewer_name
     FROM review r
     JOIN `order` o ON o.order_id = r.order_id
     JOIN client c ON c.client_id = o.client_id
     JOIN user u ON u.user_id = c.user_id
     WHERE r.freelancer_id = ?
     ORDER BY r.review_created DESC
     LIMIT 10"
);
$revStmt->bind_param('s', $service['freelancer_id']);
$revStmt->execute();
$reviews = $revStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Avatar helpers
$fl_name    = $service['freelancer_fullName'];
$fl_initial = strtoupper(substr($fl_name, 0, 1));
$fl_initials = strtoupper(substr($fl_name, 0, 2));

$page_title = $service['service_title'];
include 'includes/header.php';
?>

<div class="sd-page">
    <div class="sd-container">

        <!-- ── LEFT COLUMN ── -->
        <div class="sd-left">

            <!-- Breadcrumb -->
            <div class="sd-breadcrumb">
                <a href="<?= BASE_URL ?>/homepage.php"><i class="fas fa-home"></i> Home</a>
                <span>/</span>
                <span><?= sanitize($service['service_category']) ?></span>
                <span>/</span>
                <span class="sd-bc-current"><?= sanitize($service['service_title']) ?></span>
            </div>

            <!-- Hero card -->
            <div class="sd-hero-card">
                <span class="sd-category-tag"><?= sanitize($service['service_category']) ?></span>
                <h1 class="sd-title"><?= sanitize($service['service_title']) ?></h1>

                <!-- Author row -->
                <div class="sd-author-row">
                    <div class="sd-author-avatar"><?= $fl_initial ?></div>
                    <div class="sd-author-info">
                        <span class="sd-author-by">By</span>
                        <strong class="sd-author-name"><?= sanitize($fl_name) ?></strong>
                        <?php if (!empty($service['professional_title'])): ?>
                            <span class="sd-author-role"><?= sanitize($service['professional_title']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="sd-rating-pill">
                        <i class="fas fa-star"></i>
                        <span><?= number_format($service['avg_rating'], 1) ?></span>
                        <span class="sd-rating-count">(<?= (int)$service['review_count'] ?>)</span>
                    </div>
                </div>

                <!-- Service image -->
                <?php if (!empty($service['image_url'])): ?>
                    <div class="sd-service-img">
                        <img src="<?= BASE_URL ?>/uploads/services/<?= sanitize($service['image_url']) ?>"
                             alt="<?= sanitize($service['service_title']) ?>">
                    </div>
                <?php else: ?>
                    <div class="sd-service-img sd-img-placeholder">
                        <i class="fas fa-image"></i>
                    </div>
                <?php endif; ?>

                <!-- Description -->
                <div class="sd-section-label"><i class="fas fa-align-left"></i> Service Description</div>
                <p class="sd-description"><?= nl2br(sanitize($service['service_description'])) ?></p>

                <?php if (!empty($service['portfolio_url'])): ?>
                    <a href="<?= BASE_URL ?>/uploads/portfolios/<?= sanitize($service['portfolio_url']) ?>" target="_blank" class="btn btn-outline btn-block">
                        <i class="fas fa-file"></i> View Portfolio
                    </a>
                <?php endif; ?>
            </div>

            <!-- ── Freelancer card ── -->
            <div class="sd-freelancer-card">
                <div class="sd-fl-header">
                    <div class="sd-fl-avatar-wrap">
                        <div class="sd-fl-avatar"><?= $fl_initial ?></div>
                        <div class="sd-fl-badge"><i class="fas fa-check"></i></div>
                    </div>
                    <div class="sd-fl-meta">
                        <h3 class="sd-fl-name"><?= sanitize($fl_name) ?></h3>
                        <span class="sd-fl-title"><?= sanitize($service['professional_title'] ?? 'Freelancer') ?></span>
                    </div>
                    <?php if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'Client'): ?>
                        <a href="<?= BASE_URL ?>/conversation.php?with=<?= urlencode($service['freelancer_id']) ?>"
                           class="sd-msg-btn">
                            <i class="fas fa-paper-plane"></i> Message
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($service['freelancer_bio'])): ?>
                    <p class="sd-fl-bio"><?= sanitize(html_entity_decode($service['freelancer_bio'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php endif; ?>

                <div class="sd-stats-row">
                    <div class="sd-stat">
                        <span class="sd-stat-num"><?= (int)$service['completed_order'] ?></span>
                        <span class="sd-stat-lbl"><i class="fas fa-check-circle"></i> Completed</span>
                    </div>
                    <div class="sd-stat-divider"></div>
                    <div class="sd-stat">
                        <span class="sd-stat-num"><?= (int)$service['success_rate'] ?>%</span>
                        <span class="sd-stat-lbl"><i class="fas fa-trophy"></i> Success Rate</span>
                    </div>
                    <div class="sd-stat-divider"></div>
                    <div class="sd-stat">
                        <span class="sd-stat-num"><?= (int)$service['profile_views'] ?></span>
                        <span class="sd-stat-lbl"><i class="fas fa-eye"></i> Profile Views</span>
                    </div>
                </div>
            </div>

            <!-- ── Reviews ── -->
            <?php if (!empty($reviews)): ?>
            <div class="sd-reviews-card">
                <div class="sd-section-label" style="margin-bottom:20px;">
                    <i class="fas fa-star"></i> Client Reviews
                    <span class="sd-review-summary">
                        <?= number_format($service['avg_rating'], 1) ?> · <?= (int)$service['review_count'] ?> reviews
                    </span>
                </div>
                <?php foreach ($reviews as $rev):
                    $initR = strtoupper(substr($rev['reviewer_name'], 0, 1));
                    $stars = (int)$rev['review_rating'];
                ?>
                    <div class="sd-review-item">
                        <div class="sd-review-top">
                            <div class="sd-reviewer-avatar"><?= $initR ?></div>
                            <div class="sd-reviewer-meta">
                                <strong><?= sanitize($rev['reviewer_name']) ?></strong>
                                <span class="sd-review-date"><?php $ts = strtotime($rev['review_created'] ?? ''); echo ($ts && $ts > 86400) ? date('d M Y', $ts) : 'Recently'; ?></span>
                            </div>
                            <div class="sd-review-stars">
                                <?php for ($i=1; $i<=5; $i++): ?>
                                    <i class="fas fa-star"
                                       style="color:<?= $i <= $stars ? 'var(--yellow)' : 'var(--border)' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php if (!empty($rev['review_comment'])): ?>
                            <p class="sd-review-comment"><?= sanitize($rev['review_comment']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── RIGHT COLUMN: Order box ── -->
        <div class="sd-right">
            <div class="sd-order-box">

                <!-- Mini freelancer profile -->
                <div class="sd-ob-profile">
                    <div class="sd-ob-avatar"><?= $fl_initial ?></div>
                    <div class="sd-ob-profile-info">
                        <span class="sd-ob-name"><?= sanitize($fl_name) ?></span>
                        <span class="sd-ob-role"><?= sanitize($service['professional_title'] ?? 'Freelancer') ?></span>
                    </div>
                </div>

                <div class="sd-ob-divider"></div>

                <div class="sd-ob-price-row">
                    <span class="sd-ob-price-label">Starting price</span>
                    <span class="sd-ob-price">RM<?= number_format($service['service_price'], 0) ?></span>
                </div>

                <div class="sd-ob-actions">
                    <?php if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'Client'): ?>
                        <a href="<?= BASE_URL ?>/payment.php?service=<?= urlencode($service_id) ?>"
                           class="sd-btn-book">
                            <i class="fas fa-bolt"></i> Book Now
                        </a>
                        <a href="<?= BASE_URL ?>/conversation.php?with=<?= urlencode($service['freelancer_id']) ?>"
                           class="sd-btn-chat">
                            <i class="fas fa-comments"></i> Chat with Seller
                        </a>
                        <form method="POST">
                            <button type="submit" name="toggle_save" class="sd-btn-save <?= $is_saved ? 'saved' : '' ?>">
                                <i class="fas fa-<?= $is_saved ? 'heart' : 'heart' ?>"
                                   style="color:<?= $is_saved ? '#ef4444' : 'inherit' ?>;"></i>
                                <?= $is_saved ? 'Saved' : 'Save Freelancer' ?>
                            </button>
                        </form>
                    <?php elseif (isLoggedIn() && ($_SESSION['role'] ?? '') === 'Freelancer'): ?>
                        <div class="sd-ob-notice">
                            <i class="fas fa-info-circle"></i> Switch to a client account to book services.
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/login.php" class="sd-btn-book">
                            <i class="fas fa-sign-in-alt"></i> Log In to Book
                        </a>
                    <?php endif; ?>
                </div>

                <div class="sd-ob-trust">
                    <div class="sd-trust-item"><i class="fas fa-shield-alt"></i> Secure payment</div>
                    <div class="sd-trust-item"><i class="fas fa-undo"></i> Revision included</div>
                    <div class="sd-trust-item"><i class="fas fa-headset"></i> 24/7 support</div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>