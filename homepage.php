<?php
require_once 'includes/config.php';
$page_title = 'Find the best freelance services in Malaysia';
$db         = getDB();

//Inputs and Sanitization
$search   = sanitize($_GET['q']   ?? '');
$category = sanitize($_GET['cat'] ?? '');

//Build Dynamic SQL Filters
$where  = 'WHERE s.is_active = 1';
$params = [];
$types  = '';

//Searches across service titles, descriptions, and categories
if ($search) {
    $like    = "%$search%";
    $where  .= ' AND (s.service_title LIKE ? OR s.service_description LIKE ? OR s.service_category LIKE ?)';
    $params  = array_merge($params, [$like, $like, $like]);
    $types  .= 'sss';
}
//If category filter clicked, append exact match criteria
if ($category) {
    $where  .= ' AND s.service_category = ?';
    $params[] = $category;
    $types   .= 's';
}

//JOIN maps service records to specific owner profiles
//LEFT JOIN pulls system reviews to run real-time metrics
//AVG() and COUNT() track specific service ratings, not global user score

$sql = "SELECT s.*, f.freelancer_fullName, f.freelancer_id, f.success_rate,
            COALESCE(AVG(r.review_rating), 0) AS avg_rating,
            COUNT(r.review_id)                AS review_count
        FROM service s
        JOIN freelancer f ON f.freelancer_id = s.freelancer_id
        LEFT JOIN review r ON r.freelancer_id = f.freelancer_id
        $where
        GROUP BY s.service_id
        ORDER BY avg_rating DESC";

//Prepared statements block SQL Injection vulnerabilities
//Keeps user input strings isolated from executable script structure

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = [
    'Technology & Coding',
    'Graphics Design',
    'Content Creation',
    'Digital Marketing',
    'Video & Animation',
    'Writing & Translation',
    'Music & Audio',
    'Business & Finance',
    'Data & Analytics',
    'Photography',
    'Education & Tutoring',
    'Legal & Consulting',
    'Admin & Virtual Assistant',
    'Engineering & Architecture',
    'Lifestyle & Personal',
];

include 'includes/header.php';
?>

<!-- Hero -->
<div class="hero">
    <div class="hero-content">
        <h1>Find <em>expert</em> local talent, instantly.</h1>
        <form method="GET" class="hero-search" style="margin-top:24px;">
            <input type="text" name="q" value="<?= $search ?>"
                   placeholder="What assistance do you need today?">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
</div>

<div class="container page-content">

    <!-- Category chips -->
    <div class="categories-row">
        <a href="<?= BASE_URL ?>/homepage.php"
           class="cat-chip <?= !$category ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= BASE_URL ?>/homepage.php?cat=<?= urlencode($cat) ?>"
               class="cat-chip <?= $category === sanitize($cat) ? 'active' : '' ?>">
                <?= sanitize($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;">
        <h3 style="font-family:'Sora',sans-serif; font-size:18px;">
            <?= $search ? 'Results for "' . sanitize($search) . '"' : 'Available Listings' ?>
        </h3>
        <span style="font-size:13px; color:var(--text-light);"><?= count($services) ?> service<?= count($services) !== 1 ? 's' : '' ?></span>
    </div>

    <!-- Services grid -->
    <?php if (empty($services)): ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No services found</h3>
            <p>Try a different search term or browse all categories.</p>
        </div>
    <?php else: ?>
        <div class="services-grid">
            <?php foreach ($services as $s): ?>
                <a href="<?= BASE_URL ?>/service_details.php?id=<?= urlencode($s['service_id']) ?>"
                   class="service-card" style="text-decoration:none; color:inherit; display:block;">
                    <div class="service-card-img">
                        <?php if (!empty($s['image_url'])): ?>
                            <img src="<?= BASE_URL ?>/uploads/services/<?= sanitize($s['image_url']) ?>"
                                 alt="<?= sanitize($s['service_title']) ?>">
                        <?php else: ?>
                            <i class="fas fa-layer-group"></i>
                        <?php endif; ?>
                    </div>
                    <div class="service-card-body">
                        <div class="service-card-freelancer">
                            <div class="freelancer-avatar-xs">
                                <?= strtoupper(substr($s['freelancer_fullName'], 0, 2)) ?>
                            </div>
                            <span><?= sanitize($s['freelancer_fullName']) ?></span>
                        </div>
                        <div class="service-card-title"><?= sanitize($s['service_title']) ?></div>
                        <div class="service-card-rating">
                            <span class="stars">★</span>
                            <span class="rating-score"><?= number_format($s['avg_rating'], 1) ?></span>
                            <span>(<?= (int)$s['review_count'] ?>)</span>
                        </div>
                        <div class="service-card-price">
                            <span class="price-label">Starting at</span>
                            <span class="price-value">RM<?= number_format($s['service_price'], 0) ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

