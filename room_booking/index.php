<?php
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
header('Location: ' . ($u ? home_for($u['role']) : 'login.php'));
exit;
