<?php
require __DIR__ . '/../config.php'; // match the includes in index.php
// Also add the same admin login check that index.php uses

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf(); // replace with your CSRF check function

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid booking ID');
}

$stmt = $pdo->prepare(
    "DELETE FROM bookings WHERE id = ? AND status IN ('completed', 'cancelled')"
);
$stmt->execute([$id]);

header('Location: index.php');
exit;