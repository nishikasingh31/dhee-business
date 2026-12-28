<?php
require_once __DIR__ . '/db.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }

function check_csrf(): void
{
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
}

function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }

function back(string $url): never { header("Location: $url", true, 303); exit; }

function page_top(string $title): void
{
    $signedIn = !empty($_SESSION['admin']);
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title><?= h($title) ?> | Dhee Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../css/admin.css?v=20261228-1" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-expand-lg mb-4"><div class="container"><a class="navbar-brand logo" href="index.php"><span class="brandmark">Dhee<i>.</i></span><span class="sub">ADMIN<br>DASHBOARD</span></a>
<?php if ($signedIn): ?><div class="d-flex gap-2 align-items-center">
<a class="btn btn-sm btn-outline-light" href="index.php">Bookings</a><a class="btn btn-sm btn-outline-light" href="slots.php">Slots</a>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="btn btn-sm btn-light">Sign out</button></form></div><?php endif ?>
</div></nav><main class="container pb-5"><h1 class="h3 mb-3"><?= h($title) ?></h1>
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert alert-' . h($t) . '">' . h($m) . '</div>';
    unset($_SESSION['flash']);
}

function page_end(): void
{
    // Show every date box as dd-mm-yyyy. The value sent to PHP stays yyyy-mm-dd.
    ?></main>
<link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
if (window.flatpickr) document.querySelectorAll('input[type="date"]').forEach(function (el) {
    var picker = flatpickr(el, { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y', allowInput: true,
        disableMobile: true, locale: { firstDayOfWeek: 1 } });
    picker.altInput.placeholder = 'dd-mm-yyyy';
});
</script></body></html><?php
}
