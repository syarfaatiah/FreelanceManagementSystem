<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$db = getDB();
$action = $_POST['action'] ?? '';

// ── Helpers ───────────────────────────────────────────────────────────────────
function isFilePath(string $content): bool {
    return str_starts_with($content, 'FILE:');
}
function getFileMeta(string $content): array {
    $data = substr($content, 5);
    [$path, $orig] = array_pad(explode('|', $data, 2), 2, basename($data));
    return ['path' => $path, 'orig' => $orig];
}
function isImage(string $name): bool {
    return (bool)preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $name);
}
function enrichMsg(array $msg): array {
    $msg['time'] = date('H:i', strtotime($msg['time']));
    if (isFilePath($msg['message_content'])) {
        $fm = getFileMeta($msg['message_content']);
        $msg['is_file']   = true;
        $msg['file_path'] = $fm['path'];
        $msg['file_orig'] = $fm['orig'];
        $msg['is_image']  = isImage($fm['orig']);
    } else {
        $msg['is_file'] = false;
        // Text is stored HTML-escaped; send plain text so the browser's own
        // escaping doesn't show "&#039;" instead of an apostrophe.
        $msg['message_content'] = html_entity_decode($msg['message_content'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return $msg;
}
function validateSender(string $role, string $client_id, string $freelancer_id): bool {
    if ($role === 'Client')     return ($_SESSION['client_id']     ?? '') === $client_id;
    if ($role === 'Freelancer') return ($_SESSION['freelancer_id'] ?? '') === $freelancer_id;
    return false;
}

// The sender is always the logged-in user's own role, never a value from the form
$my_sender_type = strtolower($_SESSION['role'] ?? '');

// ── SEND TEXT ─────────────────────────────────────────────────────────────────
if ($action === 'send') {
    $client_id     = $_POST['client_id']     ?? '';
    $freelancer_id = $_POST['freelancer_id'] ?? '';
    $sender_type   = $my_sender_type;
    $content       = trim($_POST['message']  ?? '');

    if (!$client_id || !$freelancer_id || !$sender_type || $content === '') {
        echo json_encode(['success' => false, 'error' => 'Missing fields']);
        exit();
    }
    if (!validateSender($_SESSION['role'], $client_id, $freelancer_id)) {
        echo json_encode(['success' => false, 'error' => 'Forbidden']); exit();
    }

    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    
    // Programmatic ID Generation (Replaces database triggers)
    $msg_id = generateId('M', 'message', 'message_id');

    $stmt = $db->prepare("INSERT INTO message (message_id, message_content, message_isRead, client_id, freelancer_id, sender_type) VALUES (?, ?, 0, ?, ?, ?)");
    $stmt->bind_param('sssss', $msg_id, $content, $client_id, $freelancer_id, $sender_type);
    $stmt->execute();

    $sel = $db->prepare("SELECT * FROM message WHERE client_id=? AND freelancer_id=? AND sender_type=? ORDER BY time DESC, message_id DESC LIMIT 1");
    $sel->bind_param('sss', $client_id, $freelancer_id, $sender_type);
    $sel->execute();
    $msg = enrichMsg($sel->get_result()->fetch_assoc());

    echo json_encode(['success' => true, 'message' => $msg]);
    exit();
}

// ── SEND FILE / IMAGE ─────────────────────────────────────────────────────────
if ($action === 'send_file') {
    $client_id     = $_POST['client_id']     ?? '';
    $freelancer_id = $_POST['freelancer_id'] ?? '';
    $sender_type   = $my_sender_type;

    if (!$client_id || !$freelancer_id || !$sender_type) {
        echo json_encode(['success' => false, 'error' => 'Missing fields']); exit();
    }
    if (!validateSender($_SESSION['role'], $client_id, $freelancer_id)) {
        echo json_encode(['success' => false, 'error' => 'Forbidden']); exit();
    }

    // Check file uploaded
    if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
        $textMsg = trim($_POST['message'] ?? '');
        if ($textMsg !== '') {
            $content = htmlspecialchars($textMsg, ENT_QUOTES, 'UTF-8');
            
            // Programmatic ID Generation for text fallback
            $msg_id_fallback = generateId('M', 'message', 'message_id');

            $stmt = $db->prepare("INSERT INTO message (message_id, message_content, message_isRead, client_id, freelancer_id, sender_type) VALUES (?, ?, 0, ?, ?, ?)");
            $stmt->bind_param('sssss', $msg_id_fallback, $content, $client_id, $freelancer_id, $sender_type);
            $stmt->execute();

            $sel = $db->prepare("SELECT * FROM message WHERE client_id=? AND freelancer_id=? AND sender_type=? ORDER BY time DESC, message_id DESC LIMIT 1");
            $sel->bind_param('sss', $client_id, $freelancer_id, $sender_type);
            $sel->execute();
            $msg = enrichMsg($sel->get_result()->fetch_assoc());
            echo json_encode(['success' => true, 'message' => $msg]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No file received']);
        }
        exit();
    }

    $file     = $_FILES['attachment'];
    $origName = basename($file['name']);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    // Allowed types
    $allowed = ['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','ppt','pptx','txt','zip','rar'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'error' => 'File type not allowed']); exit();
    }
    // Max 10 MB
    if ($file['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'File too large (max 10 MB)']); exit();
    }

    // Saved to uploads/conversation/ to escape InfinityFree signature blocks
    $uploadDir = __DIR__ . '/uploads/conversation/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $safeName = uniqid('conv_', true) . '.' . $ext;
    $destPath = $uploadDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'error' => 'Upload failed']); exit();
    }

    $relPath = 'uploads/conversation/' . $safeName;
    $content = 'FILE:' . $relPath . '|' . $origName;

    // Programmatic ID Generation for file data row
    $msg_id_file = generateId('M', 'message', 'message_id');

    $stmt = $db->prepare("INSERT INTO message (message_id, message_content, message_isRead, client_id, freelancer_id, sender_type) VALUES (?, ?, 0, ?, ?, ?)");
    $stmt->bind_param('sssss', $msg_id_file, $content, $client_id, $freelancer_id, $sender_type);
    $stmt->execute();

    $sent_ids = [$msg_id_file];

    // Also send text caption if provided
    $caption = trim($_POST['message'] ?? '');
    if ($caption !== '') {
        $cap = htmlspecialchars($caption, ENT_QUOTES, 'UTF-8');
        $msg_id_caption = generateId('M', 'message', 'message_id');

        $stmt2 = $db->prepare("INSERT INTO message (message_id, message_content, message_isRead, client_id, freelancer_id, sender_type) VALUES (?, ?, 0, ?, ?, ?)");
        $stmt2->bind_param('sssss', $msg_id_caption, $cap, $client_id, $freelancer_id, $sender_type);
        $stmt2->execute();
        $sent_ids[] = $msg_id_caption;
    }

    // Return every message just sent (file + caption) so both show immediately
    $sent = [];
    $sel = $db->prepare("SELECT * FROM message WHERE message_id = ?");
    foreach ($sent_ids as $mid) {
        $sel->bind_param('s', $mid);
        $sel->execute();
        if ($row = $sel->get_result()->fetch_assoc()) $sent[] = enrichMsg($row);
    }

    echo json_encode(['success' => true, 'message' => end($sent), 'messages' => $sent]);
    exit();
}

// ── POLL ──────────────────────────────────────────────────────────────────────
if ($action === 'poll') {
    $client_id     = $_POST['client_id']     ?? '';
    $freelancer_id = $_POST['freelancer_id'] ?? '';
    $last_id       = $_POST['last_id']       ?? '';

    if (!$client_id || !$freelancer_id) {
        echo json_encode(['messages' => []]); exit();
    }
    if (!validateSender($_SESSION['role'] ?? '', $client_id, $freelancer_id)) {
        echo json_encode(['messages' => [], 'error' => 'Forbidden']); exit();
    }

    $ts_stmt = $db->prepare("SELECT time FROM message WHERE message_id = ?");
    $ts_stmt->bind_param('s', $last_id);
    $ts_stmt->execute();
    $ts_row    = $ts_stmt->get_result()->fetch_assoc();
    $last_time = $ts_row ? $ts_row['time'] : '1970-01-01 00:00:00';

    $stmt = $db->prepare("
        SELECT * FROM message
        WHERE client_id = ? AND freelancer_id = ?
          AND (time > ? OR (time = ? AND message_id > ?))
        ORDER BY time ASC, message_id ASC
    ");
    $stmt->bind_param('sssss', $client_id, $freelancer_id, $last_time, $last_time, $last_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!empty($rows)) {
        $my_sender = strtolower($_SESSION['role']);
        $upd = $db->prepare("UPDATE message SET message_isRead=1 WHERE client_id=? AND freelancer_id=? AND sender_type!=?");
        $upd->bind_param('sss', $client_id, $freelancer_id, $my_sender);
        $upd->execute();
    }

    $rows = array_map('enrichMsg', $rows);
    echo json_encode(['messages' => $rows]);
    exit();
}

echo json_encode(['error' => 'Unknown action']);