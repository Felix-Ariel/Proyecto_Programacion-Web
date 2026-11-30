<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && Csrf::valid($_POST['_csrf'] ?? null)) {
    Auth::logout();
    session_start();
    flash('success', 'Sesión cerrada correctamente.');
}
redirect('login.php');
