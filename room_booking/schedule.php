<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$date = $_GET['date'] ?? date('Y-m-d');
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    $date = date('Y-m-d');
}
$ts   = strtotime($date);
$prev = date('Y-m-d', strtotime('-1 day', $ts));
$next = date('Y-m-d', strtotime('+1 day', $ts));

// ---- data: approved bookings + regular classes for this date -------------
$st = $pdo->prepare(
    "SELECT b.start_time, b.end_time, b.course, r.name AS room, p.name AS professor
       FROM bookings b
       JOIN rooms r ON r.id = b.room_id
       JOIN users p ON p.id = b.professor_id
      WHERE b.status = 'approved' AND b.booking_date = ?"
);
$st->execute([$date]);
$by_room = [];
foreach ($st->fetchAll() as $row) {
    $row['kind'] = 'booking';
    $by_room[$row['room']][] = $row;
}

$weekday = (int)date('N', $ts); // 1 = Monday ... 7 = Sunday
$st = $pdo->prepare(
    'SELECT room_name AS room, start_time, end_time, course, instructor AS professor
       FROM timetable WHERE weekday = ?'
);
$st->execute([$weekday]);
foreach ($st->fetchAll() as $row) {
    $row['kind'] = 'class';
    $by_room[$row['room']][] = $row;
}
$rooms = $pdo->query('SELECT name, capacity FROM rooms ORDER BY name')->fetchAll();

// ---- grid maths: the day runs 08:00 - 17:00 ------------------------------
const DAY_START = 8 * 60;
const DAY_END   = 17 * 60;

function mins(string $t): int
{
    [$h, $m] = array_map('intval', explode(':', $t));
    return $h * 60 + $m;
}
function pct(int $minutes): float
{
    return max(0, min(100, ($minutes - DAY_START) / (DAY_END - DAY_START) * 100));
}

$now_pct = null;
if ($date === date('Y-m-d')) {
    $n = (int)date('G') * 60 + (int)date('i');
    if ($n >= DAY_START && $n <= DAY_END) {
        $now_pct = pct($n);
    }
}
$any = !empty($by_room);

$page_title = 'Room schedule';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Room schedule</h1>
        <p class="muted mb-0"><?= e(date('l, j F Y', $ts)) ?></p>
    </div>
    <div class="date-nav">
        <a class="btn btn-outline-secondary" href="?date=<?= e($prev) ?>" aria-label="Previous day">&lsaquo;</a>
        <form method="get" class="d-flex gap-2">
            <input class="form-control" type="date" name="date" value="<?= e($date) ?>" aria-label="Date">
            <button class="btn btn-primary">Show</button>
        </form>
        <a class="btn btn-outline-secondary" href="?date=<?= e($next) ?>" aria-label="Next day">&rsaquo;</a>
        <a class="btn btn-outline-secondary" href="schedule.php">Today</a>
    </div>
</div>

<div class="legend">
    <span><i class="sw sw-class"></i> Regular class</span>
    <span><i class="sw sw-booking"></i> Approved booking</span>
</div>

<div class="sched-card">
    <div class="sched-scroll">
        <div class="sched">
            <div class="srow shead">
                <div class="slabel"></div>
                <div class="strack">
                    <?php for ($h = 8; $h <= 17; $h++):
                        $cls = $h === 8 ? 'first' : ($h === 17 ? 'last' : ''); ?>
                        <span class="tick <?= $cls ?>" style="left:<?= round(pct($h * 60), 3) ?>%"><?= $h ?>:00</span>
                    <?php endfor; ?>
                </div>
            </div>

            <?php foreach ($rooms as $r): ?>
                <div class="srow">
                    <div class="slabel"><?= e($r['name']) ?></div>
                    <div class="strack">
                        <?php foreach ($by_room[$r['name']] ?? [] as $b):
                            $s = mins($b['start_time']);
                            $en = mins($b['end_time']);
                            $left = pct($s);
                            $width = pct($en) - $left;
                            $tip = fmt_time($b['start_time']) . '–' . fmt_time($b['end_time']) . '  ' . $b['course']
                                 . ($b['professor'] ? ' (' . $b['professor'] . ')' : ''); ?>
                            <div class="blk <?= $b['kind'] === 'class' ? 'blk-class' : 'blk-booking' ?>"
                                 style="left:<?= round($left, 3) ?>%;width:<?= round($width, 3) ?>%"
                                 title="<?= e($tip) ?>" tabindex="0">
                                <b><?= e($b['course']) ?></b>
                                <span><?= e(fmt_time($b['start_time'])) ?>&ndash;<?= e(fmt_time($b['end_time'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($now_pct !== null): ?>
                            <i class="now" style="left:<?= round($now_pct, 3) ?>%"></i>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (!$any): ?>
    <p class="muted mt-3">No classes or approved bookings on this day, so every room is free.</p>
<?php else: ?>
    <p class="muted small mt-3">Hover over a block to see the course and instructor. Anything not shaded is free to request.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>