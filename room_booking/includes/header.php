<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$page_title = $page_title ?? APP_NAME;
$here = basename($_SERVER['SCRIPT_NAME']);

if (!function_exists('icon')) {
    function icon(string $name): string
    {
        $paths = [
            'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
            'grid' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/>',
            'out'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        ];
        return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
             . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
    }
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>" rel="stylesheet">
</head>
<?php if (!$user): ?>
<body class="auth-page">
<main class="auth-main">
<?php else: ?>
<body class="app">
<header class="topbar">
    <button class="topbar-btn" type="button" id="menuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
    <span class="topbar-title"><?= e(APP_NAME) ?></span>
</header>
<div class="scrim" id="scrim"></div>

<aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 10h18M10 10v10"/></svg>
        </span>
        <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_DEPT) ?></small></span>
    </a>

    <nav class="side-nav" aria-label="Main">
        <a href="<?= e(home_for($user['role'])) ?>" class="<?= $here === home_for($user['role']) ? 'active' : '' ?>">
            <?= icon('home') ?> Dashboard
        </a>
        <a href="schedule.php" class="<?= $here === 'schedule.php' ? 'active' : '' ?>">
            <?= icon('grid') ?> Room schedule
        </a>
    </nav>

    <div class="side-foot">
        <div class="who">
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(preg_replace('/^(Dr|Mr|Ms)\.\s+/', '', $user['name']), 0, 1))) ?></span>
            <span class="who-text">
                <strong><?= e($user['name']) ?></strong>
                <?php if ($user['name'] !== ROLE_LABELS[$user['role']]): ?>
                    <small><?= e(ROLE_LABELS[$user['role']]) ?></small>
                <?php endif; ?>
            </span>
        </div>
        <a class="logout" href="logout.php"><?= icon('out') ?> Log out</a>
    </div>
</aside>

<main class="content">
<?php endif; ?>
<?php
if (!empty($_SESSION['flash'])) {
    echo '<div class="flash-stack">';
    foreach ($_SESSION['flash'] as [$type, $msg]) {
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
           . e($msg)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    echo '</div>';
    unset($_SESSION['flash']);
}