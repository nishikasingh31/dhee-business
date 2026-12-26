<?php
require __DIR__ . '/../includes/auth.php';
require_admin();
open_default_slots();

function valid_date(string $d): bool { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function valid_time(string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $from = (string)($_POST['from'] ?? '');
        $to   = (string)($_POST['to'] ?? '') ?: $from;
        $start = (string)($_POST['start'] ?? '');
        $end   = (string)($_POST['end'] ?? '');
        $days  = array_map('intval', (array)($_POST['days'] ?? []));
        if (!valid_date($from) || !valid_date($to) || !valid_time($start) || !valid_time($end)
            || $to < $from || $end <= $start || (strtotime($to) - strtotime($from)) > 92 * 86400) {
            flash('Check the dates and times. The range can be up to 3 months.', 'danger');
            back('slots.php');
        }
        $added = 0;
        for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
            if (!in_array((int)$d->format('N'), $days, true)) continue;
            $last = strtotime($d->format('Y-m-d') . " $end");
            for ($t = strtotime($d->format('Y-m-d') . " $start"); $t + SLOT_MINUTES * 60 <= $last; $t += SLOT_MINUTES * 60) {
                if ($t <= time()) continue;
                // Adds a new slot, or reopens one that was removed earlier.
                $st = run("INSERT INTO slots (slot_date, slot_time) VALUES (?, ?) ON DUPLICATE KEY UPDATE is_active = 1",
                          [date('Y-m-d', $t), date('H:i:s', $t)]);
                if ($st->rowCount()) $added++;
            }
        }
        flash($added ? "$added slot(s) added." : 'No new slots. Check the weekdays and that the times are in the future.',
              $added ? 'success' : 'warning');
    } elseif ($action === 'remove' || $action === 'reopen') {
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'reopen') {
            run("UPDATE slots SET is_active = 1 WHERE id = ?", [$id]);
            flash('Slot reopened.');
        } else {
            db()->beginTransaction();
            run("SELECT id FROM slots WHERE id = ? FOR UPDATE", [$id]); // blocks a booking arriving mid-removal
            if (run("SELECT COUNT(*) FROM bookings WHERE active_slot = ?", [$id])->fetchColumn()) {
                flash('This slot is booked. Release or cancel the booking first.', 'danger');
            } else {
                run("UPDATE slots SET is_active = 0 WHERE id = ?", [$id]); // hidden, so it is not opened again
                flash('Slot removed. Clients cannot see it.');
            }
            db()->commit();
        }
    } elseif ($action === 'book') {
        $id      = (int)($_POST['id'] ?? 0);
        $name    = trim((string)($_POST['name'] ?? ''));
        $company = trim((string)($_POST['company'] ?? ''));
        $phone   = preg_replace('/[\s\-()]/', '', (string)($_POST['phone'] ?? ''));
        $email   = trim((string)($_POST['email'] ?? ''));
        $mode    = ($_POST['mode'] ?? '') === 'offline' ? 'offline' : 'online';
        if ($name === '' || mb_strlen($name) > 100 || $company === '' || mb_strlen($company) > 150
            || !preg_match('/^\+?\d{10,15}$/', $phone)
            || ($email !== '' && (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)))
            || !run("SELECT id FROM slots WHERE id = ? AND is_active = 1", [$id])->fetch()) {
            flash('Choose an open time and enter name, company and a 10 to 15 digit phone number.', 'danger');
        } else {
            try {
                run("INSERT INTO bookings (slot_id, name, company, phone, email, mode, status, created_at) VALUES (?,?,?,?,?,?,'approved',?)",
                    [$id, $name, $company, $phone, $email ?: null, $mode, now()]);
                flash('Booking added. You can see it under Bookings, Approved.');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) != 1062) throw $e;
                flash('That time is already booked.', 'danger');
            }
        }
    } elseif ($action === 'close_day') {
        $date = (string)($_POST['date'] ?? '');
        $n = run("UPDATE slots s LEFT JOIN bookings b ON b.active_slot = s.id SET s.is_active = 0
                   WHERE s.slot_date = ? AND s.is_active = 1 AND b.id IS NULL", [$date])->rowCount();
        $left = run("SELECT COUNT(*) FROM slots s JOIN bookings b ON b.active_slot = s.id WHERE s.slot_date = ?", [$date])->fetchColumn();
        flash("$n free slot(s) closed." . ($left ? " $left booking(s) remain on that day. Cancel them from Bookings." : ''),
              $left ? 'warning' : 'success');
    }
    $date = (string)($_POST['date'] ?? '');
    back('slots.php' . (valid_date($date) ? "?date=$date" : ''));
}

$date = (string)($_GET['date'] ?? '');
if (!valid_date($date)) $date = date('Y-m-d');
$rows = run("SELECT s.*, b.name, b.company, b.status FROM slots s LEFT JOIN bookings b ON b.active_slot = s.id
              WHERE s.slot_date = ? ORDER BY s.slot_time", [$date])->fetchAll();

page_top('Slots'); ?>
<form method="post" class="card card-body mb-4"><?= csrf_field() ?>
<h2 class="h5">Add slot</h2>
<div class="row g-2">
<label class="col-6 col-md-3">From date<input class="form-control" type="date" name="from" min="<?= date('Y-m-d') ?>" required></label>
<label class="col-6 col-md-3">To date (optional)<input class="form-control" type="date" name="to"></label>
<label class="col-6 col-md-3">Start time<input class="form-control" type="time" name="start" value="10:00" required></label>
<label class="col-6 col-md-3">End time<input class="form-control" type="time" name="end" value="19:00" required></label></div>
<div class="my-3"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $i => $d): ?>
<label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="days[]" value="<?= $i + 1 ?>" <?= $i < 5 ? 'checked' : '' ?>> <?= $d ?></label>
<?php endforeach ?></div>
<div><button class="btn btn-primary" name="action" value="add">Add slots</button></div></form>

<form method="get" class="d-flex gap-2 mb-3 flex-wrap"><input class="form-control w-auto" type="date" name="date" value="<?= h($date) ?>" aria-label="Date to view">
<button class="btn btn-primary">Show day</button></form>
<form method="post" class="mb-3"><?= csrf_field() ?><input type="hidden" name="date" value="<?= h($date) ?>">
<button class="btn btn-outline-danger" name="action" value="close_day" onclick="return confirm('Close all free slots on this day?')">Not available this day</button></form>

<?php $open = array_filter($rows, fn($r) => $r['is_active'] && !$r['status']); if ($open): ?>
<form method="post" class="card card-body mb-3"><?= csrf_field() ?><input type="hidden" name="date" value="<?= h($date) ?>">
<h2 class="h5">Add a booking yourself (<?= h(date('D, j M', strtotime($date))) ?>)</h2>
<div class="row g-2">
<label class="col-6 col-md-2">Time<select class="form-select" name="id"><?php foreach ($open as $r): ?><option value="<?= (int)$r['id'] ?>"><?= h(date('g:i A', strtotime($r['slot_time']))) ?></option><?php endforeach ?></select></label>
<label class="col-6 col-md-3">Name<input class="form-control" name="name" required maxlength="100"></label>
<label class="col-6 col-md-3">Company<input class="form-control" name="company" required maxlength="150"></label>
<label class="col-6 col-md-2">Phone<input class="form-control" type="tel" name="phone" required maxlength="20"></label>
<label class="col-6 col-md-3">Email (optional)<input class="form-control" type="email" name="email" maxlength="150"></label>
<label class="col-6 col-md-2">Meeting<select class="form-select" name="mode"><option value="online">Online</option><option value="offline">Office</option></select></label></div>
<div class="mt-3"><button class="btn btn-primary" name="action" value="book">Add booking</button></div></form>
<?php endif ?>

<div class="table-responsive bg-white border rounded"><table class="table align-middle mb-0">
<thead><tr><th>Time on <?= h(date('D, j M Y', strtotime($date))) ?></th><th>State</th><th>Action</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted py-4">No slots on this day. Add some above.</td></tr><?php endif ?>
<?php foreach ($rows as $r): ?>
<tr><td><?= h(date('g:i A', strtotime($r['slot_time']))) ?></td>
<td><?= $r['status'] ? h(ucfirst($r['status']) . ": {$r['name']}, {$r['company']}") : ($r['is_active'] ? 'Open' : 'Closed') ?></td><td>
<?php if ($r['status']): ?><a href="index.php?view=<?= h($r['status']) ?>">Manage booking</a>
<?php else: ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="date" value="<?= h($date) ?>">
<?php if ($r['is_active']): ?><button class="btn btn-sm btn-outline-danger" name="action" value="remove">Remove</button>
<?php else: ?><button class="btn btn-sm btn-outline-success" name="action" value="reopen">Reopen</button><?php endif ?></form><?php endif ?>
</td></tr>
<?php endforeach ?></tbody></table></div>
<?php page_end();
