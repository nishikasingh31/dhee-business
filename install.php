<?php
// One-time setup: creates the tables and the first admin. Delete this file afterwards.
require __DIR__ . '/includes/auth.php';

try {
    foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(__DIR__ . '/database/schema.sql'))))) as $sql) {
        db()->exec($sql);
    }
} catch (Throwable $e) {
    exit('Database connection failed. Create the database and check includes/config.php. ' . h($e->getMessage()));
}

if (run("SELECT COUNT(*) FROM admins")->fetchColumn()) exit('Already installed. Delete install.php.');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (strlen($u) < 3 || strlen($u) > 50 || strlen($p) < 10) {
        $error = 'Use a username of 3 or more characters and a password of 10 or more.';
    } else {
        run("INSERT INTO admins (username, password_hash) VALUES (?, ?)", [$u, password_hash($p, PASSWORD_DEFAULT)]);
        exit('Admin created. Now delete install.php, then <a href="admin/login.php">sign in</a> and add your slots.');
    }
}
?><!doctype html><meta charset="utf-8"><title>Setup</title>
<form method="post" style="font-family:sans-serif;max-width:320px;margin:3rem auto"><?= csrf_field() ?>
<h1>Create admin</h1><p><?= h($error) ?></p>
<p><label>Username<br><input name="username" required></label></p>
<p><label>Password (10+ characters)<br><input name="password" type="password" required minlength="10"></label></p>
<button>Create</button></form>
