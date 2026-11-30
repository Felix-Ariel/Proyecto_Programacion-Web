<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
redirect(Auth::user() ? 'dashboard.php' : 'login.php');
