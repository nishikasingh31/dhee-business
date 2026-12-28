<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    // Adds the email column to databases created before it existed.
    if ($pdo->query("SHOW TABLES LIKE 'bookings'")->fetch() && !$pdo->query("SHOW COLUMNS FROM bookings LIKE 'email'")->fetch()) {
        $pdo->exec('ALTER TABLE bookings ADD email VARCHAR(150) NULL AFTER phone');
    }
    return $pdo;
}

function run(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function now(): string { return date('Y-m-d H:i:s'); }

// ---- Times open automatically: change these to suit you ----
const OPEN_WEEKDAYS = [1, 2, 3, 4, 5];  // 1 = Monday ... 7 = Sunday
const OPEN_FROM     = '09:30';
const OPEN_UNTIL    = '18:30';
const OPEN_DAYS     = 90;               // how far ahead

/** Adds missing slots. Existing ones, including removed or closed ones, are left alone. */
function open_default_slots(): void
{
    $values = [];
    for ($i = 0; $i <= OPEN_DAYS; $i++) {
        $day = strtotime("+$i days");
        if (!in_array((int)date('N', $day), OPEN_WEEKDAYS, true)) continue;
        $date = date('Y-m-d', $day);
        for ($t = strtotime("$date " . OPEN_FROM); $t + SLOT_MINUTES * 60 <= strtotime("$date " . OPEN_UNTIL); $t += SLOT_MINUTES * 60) {
            array_push($values, $date, date('H:i:s', $t));
        }
    }
    if ($values) run('INSERT IGNORE INTO slots (slot_date, slot_time) VALUES ' . implode(',', array_fill(0, count($values) / 2, '(?,?)')), $values);
}
