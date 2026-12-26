<?php
require __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

function reply(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, ['error' => 'Method not allowed.']);
// Requiring JSON stops other websites from submitting this form on a visitor's behalf.
if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) reply(415, ['error' => 'Invalid request.']);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) reply(400, ['error' => 'Invalid request.']);
$get = fn(string $k) => isset($in[$k]) && is_scalar($in[$k]) ? trim((string)$in[$k]) : '';

if ($get('website') !== '') reply(400, ['error' => 'Invalid request.']); // honeypot for bots

$name    = $get('name');
$company = $get('company');
$phone   = preg_replace('/[\s\-()]/', '', $get('phone'));
$mode    = $get('mode');
$email   = $get('email');
$slotId  = (int)$get('slot_id');

if (mb_strlen($name) < 2 || mb_strlen($name) > 100)       reply(422, ['error' => 'Enter your name.']);
if (mb_strlen($company) < 2 || mb_strlen($company) > 150) reply(422, ['error' => 'Enter your company name.']);
if (!preg_match('/^\+?\d{10,15}$/', $phone))              reply(422, ['error' => 'Enter a phone number with 10 to 15 digits.']);
if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) reply(422, ['error' => 'Enter a valid email address.']);
if (!in_array($mode, ['online', 'offline'], true))        reply(422, ['error' => 'Choose online or office meeting.']);

try {
    db()->beginTransaction();

    $slot = run("SELECT * FROM slots WHERE id = ? AND is_active = 1 AND TIMESTAMP(slot_date, slot_time) > ? FOR UPDATE",
                [$slotId, now()])->fetch();
    if (!$slot) { db()->rollBack(); reply(409, ['error' => 'That slot is no longer open. Pick another time.']); }

    $open = run("SELECT COUNT(*) FROM bookings b JOIN slots s ON s.id = b.slot_id
                  WHERE b.phone = ? AND b.active_slot IS NOT NULL AND TIMESTAMP(s.slot_date, s.slot_time) > ?",
                [$phone, now()])->fetchColumn();
    if ($open >= 2) { db()->rollBack(); reply(429, ['error' => 'This number already has two upcoming bookings.']); }

    // The unique key on active_slot makes a double booking impossible.
    run("INSERT INTO bookings (slot_id, name, company, phone, email, mode, created_at) VALUES (?,?,?,?,?,?,?)",
        [$slotId, $name, $company, $phone, $email, $mode, now()]);
    db()->commit();
} catch (PDOException $e) {
    if (db()->inTransaction()) db()->rollBack();
    if (($e->errorInfo[1] ?? 0) == 1062) reply(409, ['error' => 'Someone just booked that time. Pick another one.']);
    error_log($e->getMessage());
    reply(500, ['error' => 'Your booking could not be saved. Please try again.']);
}

reply(201, ['ok' => true]);
