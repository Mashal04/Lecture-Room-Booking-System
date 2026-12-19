<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(['professor']);
$pdo  = db();

$sql = 'SELECT b.*, r.name AS room, c.name AS cr_name
          FROM bookings b
          JOIN rooms r ON r.id = b.room_id
          JOIN users c ON c.id = b.cr_id
         WHERE b.professor_id = ? AND %s
         ORDER BY b.booking_date, b.start_time';

$st = $pdo->prepare(sprintf($sql, "b.status = 'pending_professor'"));
$st->execute([$user['id']]);
$pending = $st->fetchAll();

$st = $pdo->prepare(sprintf($sql, "b.status <> 'pending_professor'") );
$st->execute([$user['id']]);
$history = array_reverse($st->fetchAll());

$page_title = 'Professor dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h4 mb-3">Requests waiting for your confirmation</h1>

<?php if (!$pending): ?>
    <div class="alert alert-secondary">Nothing waiting. 🎉</div>
<?php endif; ?>

<div class="row g-3 mb-5">
<?php foreach ($pending as $b): ?>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 mb-1"><?= e($b['course']) ?></h2>
                <p class="mb-1">
                    <strong><?= e($b['room']) ?></strong> &middot; <?= e($b['booking_date']) ?>,
                    <?= e(fmt_time($b['start_time'])) ?>&ndash;<?= e(fmt_time($b['end_time'])) ?>
                </p>
                <p class="small text-muted mb-2">Requested by <?= e($b['cr_name']) ?></p>
                <?php if ($b['purpose']): ?>
                    <p class="small mb-3"><?= nl2br(e($b['purpose'])) ?></p>
                <?php endif; ?>
                <form method="post" action="actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <input class="form-control form-control-sm mb-2" name="note" placeholder="Note (optional)">
                    <button name="action" value="prof_confirm" class="btn btn-success btn-sm">Confirm</button>
                    <button name="action" value="prof_reject" class="btn btn-outline-danger btn-sm">Reject</button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<h2 class="h5 mb-3">History</h2>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Time</th><th>Room</th><th>Course</th><th>CR</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$history): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No history yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($history as $b): ?>
                <tr>
                    <td><?= e($b['booking_date']) ?></td>
                    <td><?= e(fmt_time($b['start_time'])) ?>&ndash;<?= e(fmt_time($b['end_time'])) ?></td>
                    <td><?= e($b['room']) ?></td>
                    <td><?= e($b['course']) ?></td>
                    <td><?= e($b['cr_name']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
