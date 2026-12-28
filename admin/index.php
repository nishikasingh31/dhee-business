<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/google.php';
require_admin();

const VIEWS = ['pending' => 'Waiting for approval', 'approved' => 'Approved', 'all' => 'All'];
const DELETABLE = ['rejected', 'released', 'cancelled'];
$view = isset(VIEWS[$_GET['view'] ?? '']) ? $_GET['view'] : 'pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    db()->beginTransaction();
    $b = run("SELECT b.*, s.slot_date, s.slot_time FROM bookings b JOIN slots s ON s.id = b.slot_id
               WHERE b.id = ? FOR UPDATE", [$id])->fetch();
    $new = match (true) {
        !$b => null,
        $action === 'approve' && $b['status'] === 'pending'  => 'approved',
        $action === 'reject'  && $b['status'] === 'pending'  => 'rejected',
        $action === 'release' && $b['status'] === 'approved' => 'released',
        $action === 'close' && in_array($b['status'], ['pending', 'approved'], true) => 'cancelled',
        $action === 'delete' && in_array($b['status'], DELETABLE, true) => 'deleted',
        default => null,
    };
    if (!$new) {
        db()->rollBack();
        flash('That booking has already changed. Check the list again.', 'warning');
        back("index.php?view=$view");
    }
    if ($new === 'deleted') {
        run("DELETE FROM bookings WHERE id = ?", [$id]);
    } else {
        run("UPDATE bookings SET status = ? WHERE id = ?", [$new, $id]);
    }
    if ($action === 'close') run("UPDATE slots SET is_active = 0 WHERE id = ?", [$b['slot_id']]);
    db()->commit();

    flash(['approve' => 'Approved. Send the client their confirmation.',
           'reject'  => 'Rejected. The slot is open again.',
           'release' => 'Released. The slot is open again. Tell the client.',
           'close'   => 'Cancelled and slot closed. Tell the client.',
           'delete'  => 'Booking deleted.'][$action]);

    // Calendar errors never undo the booking decision.
    if (gcal_enabled()) {
        try {
            if ($new === 'approved') {
                run("UPDATE bookings SET google_event_id = ? WHERE id = ?", [gcal_add($b), $id]);
            } elseif ($b['google_event_id']) {
                gcal_delete($b['google_event_id']);
                run("UPDATE bookings SET google_event_id = NULL WHERE id = ?", [$id]);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('Saved, but Google Calendar was not updated. Update it by hand.', 'warning');
        }
    }
    back("index.php?view=$view");
}

$where = $view === 'all' ? '' : 'WHERE b.status = ?';
$rows = run("SELECT b.*, s.slot_date, s.slot_time FROM bookings b JOIN slots s ON s.id = b.slot_id $where
             ORDER BY s.slot_date " . ($view === 'all' ? 'DESC' : 'ASC') . ", s.slot_time LIMIT 200",
            $view === 'all' ? [] : [$view])->fetchAll();

function button(int $id, string $action, string $label, string $class, string $confirm = ''): void
{
    $ask = $confirm ? ' onclick="return confirm(\'' . h($confirm) . '\')"' : '';
    echo '<form method="post" class="d-inline">' . csrf_field() . "<input type=\"hidden\" name=\"id\" value=\"$id\">"
       . "<button class=\"btn btn-sm $class me-1 mb-1\" name=\"action\" value=\"$action\"$ask>$label</button></form>";
}

page_top('Bookings'); ?>
<?php if (OFFICE_ADDRESS === ''): ?><div class="alert alert-warning">Office address is not set, so clients will not receive it. Add <code>OFFICE_ADDRESS</code> in <code>includes/config.php</code>.</div><?php endif ?>
<ul class="nav nav-pills mb-3"><?php foreach (VIEWS as $k => $label): ?>
<li class="nav-item"><a class="nav-link <?= $k === $view ? 'active' : '' ?>" href="?view=<?= $k ?>"><?= $label ?></a></li>
<?php endforeach ?></ul>
<div class="table-responsive bg-white border rounded"><table class="table align-middle mb-0">
<thead><tr><th>Date and time</th><th>Name</th><th>Company</th><th>Phone</th><th>Email</th><th>Meeting</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No bookings here.</td></tr><?php endif ?>
<?php foreach ($rows as $r):
    $when = date('D, j M Y, g:i A', strtotime("{$r['slot_date']} {$r['slot_time']}"));
    $digits = preg_replace('/\D/', '', $r['phone']);
    if (strlen($digits) === 10) $digits = '91' . $digits;
    $place = $r['mode'] === 'online' ? (MEETING_LINK ? ' Join here: ' . MEETING_LINK : ' We will send the meeting link.')
                                     : (OFFICE_ADDRESS ? ' Our office: ' . OFFICE_ADDRESS : ' We will send the office address.');
    $msg = "Hello {$r['name']}, your " . ($r['mode'] === 'online' ? 'online' : 'office') . " meeting with Dhee is confirmed for $when IST.$place Add to calendar: " . gcal_link($r);
?>
<tr><td class="text-nowrap"><?= h($when) ?></td><td><?= h($r['name']) ?></td><td><?= h($r['company']) ?></td>
<td><a href="tel:<?= h($r['phone']) ?>"><?= h($r['phone']) ?></a></td>
<td><?= h($r['email']) ?></td>
<td><?= $r['mode'] === 'online' ? 'Online' : 'Office' ?></td><td><span class="booking-status status-<?= h($r['status']) ?>"><?= h(ucfirst($r['status'])) ?></span></td><td class="booking-actions-cell"><div class="booking-actions">
<?php if ($r['status'] === 'pending') {
    button($r['id'], 'approve', 'Approve', 'btn-success');
    button($r['id'], 'reject', 'Reject', 'btn-outline-secondary', 'Reject this request and reopen the slot?');
}
if ($r['status'] === 'approved') {
    echo '<a class="btn btn-sm btn-outline-success me-1 mb-1" target="_blank" rel="noopener" href="https://wa.me/' . h($digits) . '?text=' . h(rawurlencode($msg)) . '">WhatsApp</a>';
    echo '<a class="btn btn-sm btn-outline-primary me-1 mb-1" target="_blank" rel="noopener" href="' . h(gcal_link($r, true)) . '">Calendar invite</a>';
    button($r['id'], 'release', 'Release slot', 'btn-outline-warning', 'Cancel this booking and reopen the slot?');
}
if (in_array($r['status'], ['pending', 'approved'], true))
    button($r['id'], 'close', 'Cancel and close', 'btn-outline-danger', 'Cancel this booking and close the slot?');
if (in_array($r['status'], DELETABLE, true))
    button($r['id'], 'delete', 'Delete', 'btn-outline-danger', 'Delete this booking permanently?'); ?>
</div></td></tr><?php endforeach ?></tbody></table></div>
<?php page_end();
