<?php
require __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); $_SESSION = []; session_destroy(); }
back('login.php');
