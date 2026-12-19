<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ROLE_LABELS = [
    'cr'        => 'Class Representative',
    'professor' => 'Professor',
    'office'    => 'Coordination Office',
];

const STATUS_LABELS = [
    'pending_professor'  => ['Awaiting professor', 'warning text-dark'],
    'professor_rejected' => ['Rejected by professor', 'danger'],
    'pending_office'     => ['Awaiting office', 'info text-dark'],
    'approved'           => ['Approved', 'success'],
    'denied'             => ['Denied by office', 'danger'],
    'cancelled'          => ['Cancelled', 'secondary'],
];

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function home_for(string $role): string
{
    return ['cr' => 'cr.php', 'professor' => 'professor.php', 'office' => 'office.php'][$role];
}

function require_login(array $roles = []): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied for your role.');
    }
    return $u;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $ok = isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Invalid form token. Go back and try again.');
    }
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function status_badge(string $status): string
{
    [$label, $cls] = STATUS_LABELS[$status] ?? [$status, 'secondary'];
    return '<span class="badge bg-' . $cls . '">' . e($label) . '</span>';
}

function fmt_time(string $t): string
{
    return substr($t, 0, 5);
}
