<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(['office']);
$pdo  = db();

$base = 'SELECT b.*, r.name AS room, c.name AS cr_name, p.name AS professor,
                EXISTS (SELECT 1 FROM bookings x
                         WHERE x.room_id = b.room_id AND x.booking_date = b.booking_date
                           AND x.status = \'approved\' AND x.id <> b.id
                           AND x.start_time < b.end_time AND x.end_time > b.start_time) AS clash,
                EXISTS (SELECT 1 FROM timetable t JOIN rooms rr ON rr.name = t.room_name
                         WHERE rr.id = b.room_id AND t.weekday = EXTRACT(ISODOW FROM b.booking_date)
                           AND t.start_time < b.end_time AND t.end_time > b.start_time) AS class_clash
           FROM bookings b
           JOIN rooms r ON r.id = b.room_id
           JOIN users c ON c.id = b.cr_id
           JOIN users p ON p.id = b.professor_id';

$pending = $pdo->query($base . " WHERE b.status = 'pending_office' ORDER BY b.booking_date, b.start_time")->fetchAll();
$history = $pdo->query($base . " WHERE b.status IN ('approved','denied') ORDER BY b.updated_at DESC LIMIT 30")->fetchAll();

$page_title = 'Office dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h4 mb-3">Confirmed by professors, waiting for your decision</h1>

<?php if (!$pending): ?>
    <div class="alert alert-secondary">No requests waiting.</div>
<?php endif; ?>

<div class="row g-3 mb-5">
<?php foreach ($pending as $b): ?>
    <div class="col-md-6">
        <?php $blocked = $b['clash'] || $b['class_clash']; ?>
        <div class="card shadow-sm h-100 <?= $blocked ? 'border-danger' : '' ?>">
            <div class="card-body">
                <h2 class="h6 mb-1"><?= e($b['course']) ?></h2>
                <p class="mb-1">
                    <strong><?= e($b['room']) ?></strong> &middot; <?= e($b['booking_date']) ?>,
                    <?= e(fmt_time($b['start_time'])) ?>&ndash;<?= e(fmt_time($b['end_time'])) ?>
                </p>
                <p class="small text-muted mb-1">CR: <?= e($b['cr_name']) ?> &middot; Professor: <?= e($b['professor']) ?></p>
                <?php if ($b['professor_note']): ?>
                    <p class="small mb-1">Professor note: <?= e($b['professor_note']) ?></p>
                <?php endif; ?>
                <?php if ($b['purpose']): ?>
                    <p class="small mb-2"><?= nl2br(e($b['purpose'])) ?></p>
                <?php endif; ?>
                <?php if ($b['clash']): ?>
                    <div class="alert alert-danger py-1 small">This slot now overlaps an approved booking. It can only be denied.</div>
                <?php endif; ?>
                <?php if ($b['class_clash']): ?>
                    <div class="alert alert-danger py-1 small">This slot overlaps a regular class in the timetable. It can only be denied.</div>
                <?php endif; ?>
                <form method="post" action="actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <input class="form-control form-control-sm mb-2" name="note" placeholder="Note (optional)">
                    <button name="action" value="office_approve" class="btn btn-success btn-sm" <?= $blocked ? 'disabled' : '' ?>>Approve</button>
                    <button name="action" value="office_deny" class="btn btn-outline-danger btn-sm">Deny</button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<h2 class="h5 mb-3">Recent decisions</h2>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Time</th><th>Room</th><th>Course</th><th>CR</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$history): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No decisions yet.</td></tr>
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