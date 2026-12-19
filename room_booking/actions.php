<?php
// Handles every state change in the booking flow. POST only.
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
check_csrf();
$user   = require_login();
$action = $_POST['action'] ?? '';
$pdo    = db();

function back(string $page): never
{
    header('Location: ' . $page);
    exit;
}

/** Is the room free of APPROVED bookings in this slot? */
function room_is_free(PDO $pdo, int $room, string $date, string $start, string $end, int $ignore_id = 0): bool
{
    $st = $pdo->prepare(
        "SELECT 1 FROM bookings
          WHERE room_id = :r AND booking_date = :d AND status = 'approved'
            AND start_time < :e AND end_time > :s AND id <> :id LIMIT 1"
    );
    $st->execute([':r' => $room, ':d' => $date, ':s' => $start, ':e' => $end, ':id' => $ignore_id]);
    return !$st->fetch();
}

/** Name of the regular class (from the timetable) that overlaps this slot, or null. */
function timetable_clash(PDO $pdo, int $room, string $date, string $start, string $end): ?string
{
    $st = $pdo->prepare(
        'SELECT t.course FROM timetable t
           JOIN rooms r ON r.name = t.room_name
          WHERE r.id = :r
            AND t.weekday = EXTRACT(ISODOW FROM CAST(:d AS date))
            AND t.start_time < :e AND t.end_time > :s
          LIMIT 1'
    );
    $st->execute([':r' => $room, ':d' => $date, ':s' => $start, ':e' => $end]);
    $row = $st->fetch();
    return $row ? $row['course'] : null;
}

switch ($action) {

    // ---------- CR: create a request ----------
    case 'create':
        require_login(['cr']);
        $room   = (int)($_POST['room_id'] ?? 0);
        $prof   = (int)($_POST['professor_id'] ?? 0);
        $course = trim($_POST['course'] ?? '');
        $purpose = trim($_POST['purpose'] ?? '');
        $date   = $_POST['booking_date'] ?? '';
        $start  = $_POST['start_time'] ?? '';
        $end    = $_POST['end_time'] ?? '';

        $errors = [];
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) $errors[] = 'Enter a valid date.';
        elseif ($date < date('Y-m-d')) $errors[] = 'The date cannot be in the past.';
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) $errors[] = 'Enter valid start and end times.';
        elseif ($end <= $start) $errors[] = 'End time must be after start time.';
        if ($course === '' || mb_strlen($course) > 100) $errors[] = 'Course name is required (max 100 characters).';

        $chk = $pdo->prepare('SELECT 1 FROM rooms WHERE id = ?');
        $chk->execute([$room]);
        if (!$chk->fetch()) $errors[] = 'Choose a valid room.';
        $chk = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'professor'");
        $chk->execute([$prof]);
        if (!$chk->fetch()) $errors[] = 'Choose a valid professor.';

        if (!$errors && !room_is_free($pdo, $room, $date, $start, $end)) {
            $errors[] = 'That room is already booked (approved) for an overlapping time.';
        }
        if (!$errors && ($cls = timetable_clash($pdo, $room, $date, $start, $end)) !== null) {
            $errors[] = 'That room has a regular class then (' . $cls . '). Choose another time or room.';
        }
        if ($errors) {
            foreach ($errors as $m) flash('danger', $m);
            $_SESSION['old'] = $_POST;
            back('cr.php');
        }

        $st = $pdo->prepare(
            'INSERT INTO bookings (room_id, cr_id, professor_id, course, purpose, booking_date, start_time, end_time)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        $st->execute([$room, $user['id'], $prof, $course, $purpose, $date, $start, $end]);
        flash('success', 'Request sent to the professor for confirmation.');
        back('cr.php');

    // ---------- CR: cancel ----------
    case 'cancel':
        require_login(['cr']);
        $st = $pdo->prepare(
            "UPDATE bookings SET status='cancelled', updated_at=NOW()
              WHERE id = ? AND cr_id = ? AND status IN ('pending_professor','pending_office')"
        );
        $st->execute([(int)$_POST['id'], $user['id']]);
        flash($st->rowCount() ? 'success' : 'warning', $st->rowCount() ? 'Request cancelled.' : 'This request can no longer be cancelled.');
        back('cr.php');

    // ---------- Professor: confirm / reject ----------
    case 'prof_confirm':
    case 'prof_reject':
        require_login(['professor']);
        $new  = $action === 'prof_confirm' ? 'pending_office' : 'professor_rejected';
        $note = trim($_POST['note'] ?? '');
        $st = $pdo->prepare(
            "UPDATE bookings SET status = ?, professor_note = ?, updated_at = NOW()
              WHERE id = ? AND professor_id = ? AND status = 'pending_professor'"
        );
        $st->execute([$new, $note, (int)$_POST['id'], $user['id']]);
        if ($st->rowCount()) {
            flash('success', $new === 'pending_office' ? 'Confirmed. Sent to the coordination office.' : 'Request rejected.');
        } else {
            flash('warning', 'This request was already handled or is not yours.');
        }
        back('professor.php');

    // ---------- Office: approve / deny ----------
    case 'office_approve':
    case 'office_deny':
        require_login(['office']);
        $id   = (int)$_POST['id'];
        $note = trim($_POST['note'] ?? '');
        $st = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND status = 'pending_office'");
        $st->execute([$id]);
        $b = $st->fetch();
        if (!$b) {
            flash('warning', 'This request was already handled.');
            back('office.php');
        }
        if ($action === 'office_deny') {
            $pdo->prepare("UPDATE bookings SET status='denied', office_note=?, updated_at=NOW() WHERE id=?")
                ->execute([$note, $id]);
            flash('success', 'Request denied.');
            back('office.php');
        }
        if (!room_is_free($pdo, (int)$b['room_id'], $b['booking_date'], $b['start_time'], $b['end_time'], $id)) {
            flash('danger', 'Cannot approve: the room is already booked for an overlapping time. Deny this request or ask for a new slot.');
            back('office.php');
        }
        if (($cls = timetable_clash($pdo, (int)$b['room_id'], $b['booking_date'], $b['start_time'], $b['end_time'])) !== null) {
            flash('danger', 'Cannot approve: the room has a regular class then (' . $cls . '). Deny this request.');
            back('office.php');
        }
        try {
            $pdo->prepare("UPDATE bookings SET status='approved', office_note=?, updated_at=NOW() WHERE id=?")
                ->execute([$note, $id]);
            flash('success', 'Booking approved.');
        } catch (PDOException $ex) {
            // 23P01 = exclusion_violation (a concurrent approval took the slot)
            flash('danger', $ex->getCode() === '23P01'
                ? 'Cannot approve: someone else just booked that slot.'
                : 'Database error while approving.');
        }
        back('office.php');

    default:
        flash('danger', 'Unknown action.');
        back(home_for($user['role']));
}