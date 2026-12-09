<?php
session_start();
$wasAdmin = isset($_GET['admin']) || isset($_SESSION['admin_id']);
$_SESSION = [];
session_destroy();
header('Location: ' . ($wasAdmin ? 'admin/login_admin.php' : 'login.php'));
exit();
