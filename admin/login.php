<?php
require __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = run("SELECT * FROM admins WHERE username = ?", [trim($_POST['username'] ?? '')])->fetch();
    if ($a && $a['locked_until'] > now()) {
        flash('Too many wrong passwords. Try again in 15 minutes.', 'danger');
    } elseif ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        run("UPDATE admins SET failed = 0, locked_until = NULL WHERE id = ?", [$a['id']]);
        session_regenerate_id(true);
        $_SESSION['admin'] = $a['id'];
        back('index.php');
    } else {
        if ($a) {
            $n = $a['failed'] + 1;
            run("UPDATE admins SET failed = ?, locked_until = ? WHERE id = ?",
                [$n >= 5 ? 0 : $n, $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $a['id']]);
        }
        sleep(1);
        flash('Wrong username or password.', 'danger');
    }
    back('login.php');
}

$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Sign in | Dhee </title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../css/admin.css?v=20261226-2" rel="stylesheet">
<style>
body{min-height:100vh;display:grid;place-items:center;padding:1.25rem}
.login-card{display:grid;grid-template-columns:1fr 1fr;width:100%;max-width:880px;background:#fff;border:1px solid #e9e7e0;border-radius:14px;overflow:hidden;box-shadow:0 30px 60px -30px rgba(20,40,75,.25)}
.login-side{background:linear-gradient(155deg,#14284b,#203d6c);color:#e8edf5;padding:3rem;display:flex;flex-direction:column;justify-content:space-between;gap:2rem}
.login-brand{font:600 2.4rem 'Playfair Display',serif;color:#fff;margin:0}
.login-brand span{color:#c5a869}
.login-slots{display:grid;grid-template-columns:repeat(5,1fr);gap:10px}
.login-slots i{height:35px;border:1px solid #c5a869 ;border-radius:5px;background:#ffffff12}
.login-side p:last-child{margin:0;font-size:1.05rem}
.login-form{padding:3rem}
.login-form h1{font-size:2rem;margin:0 0 1.75rem}
.login-form label{display:block;margin-bottom:1.1rem;font-weight:600}
.login-form input{display:block;width:100%;margin-top:.35rem;padding:.8rem 1rem;font:inherit;border:1px solid #dcdedc;border-radius:5px;background:#fff}
.login-form input:focus{outline:0;border-color:#c5a869;box-shadow:0 0 0 4px #c5a8692b}
.login-form button{width:100%;margin-top:.75rem;padding:.85rem;font:600 1rem 'Plus Jakarta Sans',sans-serif;color:#fff;background:#14284b;border:0;border-radius:4px;cursor:pointer;transition:.2s}
.login-form button:hover{background:#24406f;box-shadow:inset 0 -3px #c5a869}
.msg{background:#fbefed;color:#8d3e38;border:1px solid #f0d8d4;border-radius:6px;padding:.7rem 1rem;margin-bottom:1.25rem}
@media(max-width:700px){.login-card{grid-template-columns:1fr;max-width:460px}.login-side{padding:1.75rem;gap:1rem}.login-slots{display:none}.login-form{padding:2rem 1.75rem}}
</style></head><body>
<main class="login-card">
<div class="login-side"><p class="login-brand">Dhee<span>.</span></p><div class="login-slots" aria-hidden="true"><?= str_repeat('<i></i>', 15) ?></div><p>Approve requests and manage your meeting slots.</p></div>
<form class="login-form" method="post"><?= csrf_field() ?><h1>Admin Dashboard</h1>
<?php foreach ($messages as [$type, $text]) echo '<div class="msg" role="alert">' . h($text) . '</div>'; ?>
<label>Username<input type="text" name="username" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button>Sign in</button></form>
</main></body></html>
