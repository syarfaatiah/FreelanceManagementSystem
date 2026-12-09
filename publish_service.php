<?php
require_once 'includes/config.php';
requireFreelancer();
$db    = getDB();
$fl_id = $_SESSION['freelancer_id'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = sanitize($_POST['service_title']       ?? '');
    $category    = sanitize($_POST['service_category']    ?? '');
    $description = sanitize($_POST['service_description'] ?? '');
    $price       = (float)($_POST['service_price']        ?? 0);

    if (empty($title) || empty($category) || empty($description) || $price <= 0) {
        $error = 'Please fill in all required fields.';
    } elseif (mb_strlen(html_entity_decode($title, ENT_QUOTES, 'UTF-8')) > 50) {
        $error = 'Service title must be 50 characters or fewer.';
    } else {
        $image_url     = '';
        $portfolio_url = '';

        // Validate & upload service image
        if (!empty($_FILES['service_image']['name'])) {
            $ext     = strtolower(pathinfo($_FILES['service_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image type. Allowed: JPG, JPEG, PNG, WEBP.';
            } else {
                $filename = 'img_' . uniqid() . '.' . $ext;
                $dest     = __DIR__ . '/uploads/services/' . $filename;
                if (move_uploaded_file($_FILES['service_image']['tmp_name'], $dest)) {
                    $image_url = $filename;
                }
            }
        }

        // Validate & upload portfolio file
        if (empty($error) && !empty($_FILES['portfolio_file']['name'])) {
            $ext2     = strtolower(pathinfo($_FILES['portfolio_file']['name'], PATHINFO_EXTENSION));
            $allowed2 = ['pdf', 'doc', 'docx', 'zip', 'png', 'jpg', 'jpeg'];
            if (!in_array($ext2, $allowed2)) {
                $error = 'Invalid portfolio file type. Allowed: PDF, DOC, DOCX, ZIP, Images.';
            } else {
                $fname2 = 'port_' . uniqid() . '.' . $ext2;
                $dest2  = __DIR__ . '/uploads/portfolios/' . $fname2;
                if (move_uploaded_file($_FILES['portfolio_file']['tmp_name'], $dest2)) {
                    $portfolio_url = $fname2;
                }
            }
        }

        if (empty($error)) {
            $service_id = generateId('S', 'service', 'service_id');

            // Fix: price is float → use 'd' not 's'; correct param order
            $ins = $db->prepare(
                "INSERT INTO service
                    (service_id, freelancer_id, service_title, service_category, service_description,
                     service_price, image_url, portfolio_url, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            
            $ins->bind_param('sssssdss', $service_id, $fl_id, $title, $category, $description, $price, $image_url, $portfolio_url);
            $ins->execute();

            header('Location: ' . BASE_URL . '/freelancer_dashboard.php?published=1');
            exit();
        }
    }
}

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

$page_title = 'Publish a Service';
include 'includes/header.php';
?>

<div class="container" style="padding-top:40px; padding-bottom:60px;">
    <div style="max-width:700px; margin:0 auto;">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-plus-circle" style="color:var(--purple);"></i> Publish New Service
            </div>
            <div class="card-body">

                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label class="form-label">Service Title</label>
                        <input type="text" name="service_title" class="form-control" required maxlength="50"
                               placeholder="e.g. Professional Website Development"
                               value="<?= sanitize($_POST['service_title'] ?? '') ?>">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="service_category" class="form-control" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= sanitize($cat) ?>"
                                        <?= (sanitize($_POST['service_category'] ?? '') === sanitize($cat)) ? 'selected' : '' ?>>
                                        <?= sanitize($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Price (RM)</label>
                            <input type="number" name="service_price" class="form-control" required
                                   min="1" step="0.01" placeholder="50"
                                   value="<?= htmlspecialchars($_POST['service_price'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Service Description</label>
                        <textarea name="service_description" class="form-control" required
                                  style="height:120px;" placeholder="Describe what you offer in detail…"><?= sanitize($_POST['service_description'] ?? '') ?></textarea>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label class="form-label">Showcase Image <span style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <div class="upload-box" style="cursor:default;">
                                <i class="fas fa-image"></i>
                                <p>JPG, PNG or WEBP</p>
                            </div>
                            <input type="file" name="service_image" accept=".jpg,.jpeg,.png,.webp"
                                   class="form-control" style="margin-top:8px; padding:8px;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Portfolio File <span style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <div class="upload-box" style="cursor:default;">
                                <i class="fas fa-file-upload"></i>
                                <p>PDF, DOCX, ZIP or Images</p>
                            </div>
                            <input type="file" name="portfolio_file" accept=".pdf,.doc,.docx,.zip,.png,.jpg,.jpeg"
                                   class="form-control" style="margin-top:8px; padding:8px;">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px;">
                        <i class="fas fa-rocket"></i> Publish Service
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>