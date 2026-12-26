<?php
require __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    open_default_slots();
    // Only date, time and free/booked leave the server. No client details.
    $rows = run(
        "SELECT s.id, s.slot_date, s.slot_time, b.id IS NULL AS free
           FROM slots s
           LEFT JOIN bookings b ON b.active_slot = s.id
          WHERE s.is_active = 1 AND TIMESTAMP(s.slot_date, s.slot_time) > ?
            AND s.slot_date <= ?
          ORDER BY s.slot_date, s.slot_time",
        [now(), date('Y-m-d', strtotime('+90 days'))]
    )->fetchAll();

    $days = [];
    foreach ($rows as $r) {
        $days[$r['slot_date']][] = ['id' => (int)$r['id'], 'time' => substr($r['slot_time'], 0, 5), 'free' => (bool)$r['free']];
    }
    echo json_encode(['days' => (object)$days, 'office' => OFFICE_ADDRESS]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Slots could not be loaded.']);
}
