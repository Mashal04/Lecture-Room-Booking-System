<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']];
        header('Location: index.php');
        exit;
    }
    flash('danger', 'Wrong email or password.');
}

$page_title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-split">
    <section class="auth-hero">
        <div class="hero-brand">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 10h18M10 10v10"/></svg>
            </span>
            <span><?= e(APP_DEPT) ?></span>
        </div>

        <div>
            <h1>Book a lecture room in three steps.</h1>
            <p class="hero-sub">The CR sends a request, the professor confirms it, and the coordination office approves it.</p>
        </div>

        <div class="mini-grid" aria-hidden="true">
            <div class="mini-row"><i class="c" style="left:0;width:22%"></i><i class="c" style="left:33%;width:22%"></i><i class="b" style="left:66%;width:15%"></i></div>
            <div class="mini-row"><i class="c" style="left:11%;width:33%"></i><i class="b" style="left:55%;width:22%"></i></div>
            <div class="mini-row"><i class="b" style="left:0;width:15%"></i><i class="c" style="left:22%;width:22%"></i><i class="c" style="left:66%;width:33%"></i></div>
            <div class="mini-row"><i class="c" style="left:33%;width:33%"></i><i class="c" style="left:77%;width:22%"></i></div>
        </div>
    </section>

    <section class="auth-form">
        <div class="auth-card">
            <h2>Log in</h2>
            <p class="muted">Use the account provided by the coordination office.</p>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" required autofocus autocomplete="username">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary w-100">Log in</button>
            </form>

            
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>