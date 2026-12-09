<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
session_start();

// ── Database Configuration ───────────────────────────────────────────────────
require_once __DIR__ . '/db_credentials.php';
define('BASE_URL', '');

function getDB(): mysqli {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die('Database connection failed: ' . $db->connect_error);
        }
        $db->set_charset('utf8mb4');
    }
    return $db;
}

// ── Security helpers ──────────────────────────────────────────────────────────
// Escapes text for HTML output. It first decodes any entities that are already
// there, so calling it on text that was escaped before it was saved does not
// turn "&" into "&amp;amp;" (that was why bios and categories showed "&amp;").
function sanitize(?string $value): string {
    $value = trim((string)$value);
    for ($i = 0; $i < 5; $i++) {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $value) break;
        $value = $decoded;
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ── ID generator (Fixed with Backticks for Reserved Words) ───────────────────
function generateId(string $prefix, string $table, string $column): string {
    $db = getDB();
    
    // Fixed: Wrapped $table in backticks so reserved names like `order` don't break
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING($column, 2) AS UNSIGNED)), 0) AS max_num FROM `$table`";
    
    $res = $db->query($sql);
    $row = $res ? $res->fetch_assoc() : ['max_num' => 0];
    $num = (int)$row['max_num'] + 1;
    return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
}

// ── Auth helpers ──────────────────────────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'Admin';
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/login_admin.php');
        exit();
    }
}

function requireClient(): void {
    if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'Client') {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
}

function requireFreelancer(): void {
    if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'Freelancer') {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
}