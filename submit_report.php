<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
requireClient();

$page_title = "Submit a Report";
$sys_message = "";
$db = getDB();

$client_id = $_SESSION['client_id'];
$freelancer_id = trim($_GET['freelancer_id'] ?? '');
$service_id = trim($_GET['service_id'] ?? '');

if (empty($freelancer_id) || empty($service_id)) {
    $_SESSION['error_msg'] = "Invalid request. Please access the report form from your orders page.";
    header('Location: ' . BASE_URL . '/client_dashboard.php');
    exit();
}

// The client must have ordered this service from this freelancer
$own = $db->prepare("SELECT 1 FROM `order` WHERE client_id = ? AND freelancer_id = ? AND service_id = ? LIMIT 1");
$own->bind_param('sss', $client_id, $freelancer_id, $service_id);
$own->execute();
if ($own->get_result()->num_rows === 0) {
    header('Location: ' . BASE_URL . '/client_dashboard.php');
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $report_id = generateId('R', 'report', 'report_id');

    $topics = ['Late Delivery', 'Poor Communication', 'Subpar Work', 'Other'];
    $issue_topic = in_array($_POST['issue_topic'] ?? '', $topics, true) ? $_POST['issue_topic'] : 'Other';
    $issue_details = sanitize($_POST['report_reason'] ?? '');
    $full_reason_string = mb_substr("[" . $issue_topic . "] " . $issue_details, 0, 500);

    $report_status = "Pending";
    $date_report = date("Y-m-d");

    $stmt = $db->prepare("INSERT INTO report (report_id, report_reason, report_status, date_report, client_id, freelancer_id, service_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sssssss", $report_id, $full_reason_string, $report_status, $date_report, $client_id, $freelancer_id, $service_id);
        try { $ok = $stmt->execute(); } catch (Exception $e) { $ok = false; }
        if ($ok) {
            $sys_message = "<div class='alert alert-success' style='background:#e8f5e9;color:#2e7d32;padding:14px 18px;border-radius:8px;margin-bottom:20px;font-size:14px;border-left:4px solid #43a047;'>
                <i class='fas fa-check-circle' style='margin-right:8px;'></i>
                Your complaint ticket has been logged. Reference ID: <strong>$report_id</strong>
            </div>";
        } else {
            $sys_message = "<div class='alert alert-danger' style='background:#ffebee;color:#c62828;padding:14px 18px;border-radius:8px;margin-bottom:20px;font-size:14px;border-left:4px solid #e53935;'>
                <i class='fas fa-exclamation-circle' style='margin-right:8px;'></i>
                Failed to submit your report. Please try again.
            </div>";
        }
        $stmt->close();
    }
}
?>
<?php include 'includes/header.php'; ?>

<main style="min-height:80vh; background:var(--bg-light, #f3f4f6); padding: 60px 20px;">
    <div style="max-width:620px; margin:0 auto;">

        <div style="margin-bottom:24px; font-size:13px; color:var(--text-light, #6b7280);">
            <a href="client_dashboard.php" style="color:var(--text-light,#6b7280); text-decoration:none;">
                <i class="fas fa-shopping-bag" style="margin-right:5px;"></i>My Orders
            </a>
            <span style="margin:0 8px;">›</span>
            <span style="color:var(--text-dark,#0d1b2a); font-weight:600;">Submit a Report</span>
        </div>

        <div style="background:#fff; border-radius:16px; box-shadow:0 4px 24px rgba(0,0,0,0.07); overflow:hidden;">

            <div style="background:linear-gradient(135deg,#3d103f,#6b21a8); padding:28px 36px;">
                <div style="display:flex; align-items:center; gap:14px;">
                    <div style="width:46px;height:46px;background:rgba(255,255,255,0.15);border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-flag" style="color:#fff;font-size:20px;"></i>
                    </div>
                    <div>
                        <h1 style="margin:0;color:#fff;font-size:22px;font-weight:700;">Submit a Report</h1>
                        <p style="margin:4px 0 0;color:rgba(255,255,255,0.75);font-size:13px;">Tell us about your issue and we'll look into it</p>
                    </div>
                </div>
            </div>

            <div style="padding:36px;">

                <?php echo $sys_message; ?>

                <form action="submit_report.php?freelancer_id=<?= urlencode($freelancer_id) ?>&amp;service_id=<?= urlencode($service_id) ?>" method="POST">

                    <div style="margin-bottom:22px;">
                        <label for="topic" style="display:block;font-size:12px;font-weight:700;color:#4f46e5;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:8px;">
                            <i class="fas fa-tag" style="margin-right:5px;"></i>Issue Topic
                        </label>
                        <select id="topic" name="issue_topic" style="width:100%;padding:12px 16px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;background:#f9fafb;box-sizing:border-box;font-family:inherit;color:#0d1b2a;appearance:none;background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236b7280' d='M6 8L1 3h10z'/%3E%3C/svg%3E\");background-repeat:no-repeat;background-position:right 14px center;cursor:pointer;">
                            <option value="Late Delivery">Late Delivery</option>
                            <option value="Poor Communication">Poor Communication</option>
                            <option value="Subpar Work">Subpar Work Quality</option>
                            <option value="Other">Other Issues</option>
                        </select>
                    </div>

                    <div style="margin-bottom:28px;">
                        <label for="description" style="display:block;font-size:12px;font-weight:700;color:#4f46e5;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:8px;">
                            <i class="fas fa-align-left" style="margin-right:5px;"></i>Description
                        </label>
                        <textarea id="description" name="report_reason" placeholder="Please describe the issue in detail. Include any relevant dates, communications, or evidence that may help us resolve this." required
                            style="width:100%;padding:14px 16px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;background:#f9fafb;box-sizing:border-box;font-family:inherit;color:#0d1b2a;resize:vertical;min-height:140px;line-height:1.6;"></textarea>
                    </div>

                    <div style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:8px;padding:14px 16px;margin-bottom:28px;display:flex;gap:12px;align-items:flex-start;">
                        <i class="fas fa-info-circle" style="color:#6d28d9;margin-top:2px;flex-shrink:0;"></i>
                        <p style="margin:0;font-size:13px;color:#5b21b6;line-height:1.5;">
                            Our admin team will review your report and respond within <strong>1–3 business days</strong>. Keep a note of your reference ID after submission.
                        </p>
                    </div>

                    <div style="display:flex;align-items:center;gap:16px;">
                        <button type="submit"
                            style="background:#3d103f;color:#fff;border:none;padding:13px 32px;border-radius:8px;font-weight:700;cursor:pointer;font-size:14px;font-family:inherit;letter-spacing:0.3px;transition:background 0.2s;"
                            onmouseover="this.style.background='#290b2b'" onmouseout="this.style.background='#3d103f'">
                            <i class="fas fa-paper-plane" style="margin-right:7px;"></i>Submit Report
                        </button>
                        <a href="client_dashboard.php" style="color:#ef4444;text-decoration:none;font-weight:600;font-size:14px;">
                            <i class="fas fa-times" style="margin-right:5px;"></i>Cancel
                        </a>
                    </div>

                </form>
            </div>
        </div>

    </div>
</main>

<?php include 'includes/footer.php'; ?>