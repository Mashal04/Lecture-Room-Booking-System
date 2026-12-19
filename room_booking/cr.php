<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(['cr']);
$pdo  = db();

$rooms = $pdo->query('SELECT id, name, capacity FROM rooms ORDER BY name')->fetchAll();
$profs = $pdo->query("SELECT id, name FROM users WHERE role = 'professor' ORDER BY name")->fetchAll();

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$st = $pdo->prepare(
    'SELECT b.*, r.name AS room, p.name AS professor
       FROM bookings b
       JOIN rooms r ON r.id = b.room_id
       JOIN users p ON p.id = b.professor_id
      WHERE b.cr_id = ?
      ORDER BY b.booking_date DESC, b.start_time DESC'
);
$st->execute([$user['id']]);
$bookings = $st->fetchAll();

$page_title = 'CR dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">New room request</div>
            <div class="card-body">
                <form method="post" action="actions.php" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label class="form-label" for="room_id">Room</label>
                        <select class="form-select" id="room_id" name="room_id" required>
                            <option value="">Choose a room...</option>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?= $r['id'] ?>" <?= ($old['room_id'] ?? '') == $r['id'] ? 'selected' : '' ?>>
                                    <?= e($r['name']) ?> (<?= (int)$r['capacity'] ?> seats)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="professor_id">Professor to confirm</label>
                        <select class="form-select" id="professor_id" name="professor_id" required>
                            <option value="">Choose a professor...</option>
                            <?php foreach ($profs as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($old['professor_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="course">Course</label>
                        <input class="form-control" id="course" name="course" maxlength="100" required
                               value="<?= e($old['course'] ?? '') ?>" placeholder="e.g. CPE301 Web Technologies">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="booking_date">Date</label>
                        <input class="form-control" type="date" id="booking_date" name="booking_date" required
                               min="<?= date('Y-m-d') ?>" value="<?= e($old['booking_date'] ?? '') ?>">
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label class="form-label" for="start_time">From</label>
                            <input class="form-control" type="time" id="start_time" name="start_time" required
                                   value="<?= e($old['start_time'] ?? '') ?>">
                        </div>
                        <div class="col">
                            <label class="form-label" for="end_time">To</label>
                            <input class="form-control" type="time" id="end_time" name="end_time" required
                                   value="<?= e($old['end_time'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="purpose">Purpose <span class="text-muted">(optional)</span></label>
                        <textarea class="form-control" id="purpose" name="purpose" rows="2"><?= e($old['purpose'] ?? '') ?></textarea>
                    </div>

                    <button class="btn btn-primary w-100">Send request</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">My requests</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Time</th><th>Room</th><th>Course</th><th>Professor</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$bookings): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No requests yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?= e($b['booking_date']) ?></td>
                            <td><?= e(fmt_time($b['start_time'])) ?>&ndash;<?= e(fmt_time($b['end_time'])) ?></td>
                            <td><?= e($b['room']) ?></td>
                            <td><?= e($b['course']) ?></td>
                            <td><?= e($b['professor']) ?></td>
                            <td>
                                <?= status_badge($b['status']) ?>
                                <?php foreach (['professor_note' => 'Professor', 'office_note' => 'Office'] as $f => $who): ?>
                                    <?php if (!empty($b[$f])): ?>
                                        <div class="small text-muted mt-1"><?= $who ?>: <?= e($b[$f]) ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-end">
                                <?php if (in_array($b['status'], ['pending_professor', 'pending_office'], true)): ?>
                                    <form method="post" action="actions.php" data-confirm="Cancel this request?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <button class="btn btn-sm btn-outline-secondary">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
