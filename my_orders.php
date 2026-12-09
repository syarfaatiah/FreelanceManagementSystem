<?php
require_once 'includes/config.php';
requireClient();
// Orders have been moved to client_dashboard.php
header('Location: client_dashboard.php');
exit;
