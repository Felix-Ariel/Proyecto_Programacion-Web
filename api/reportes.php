<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

Api::auth(Auth::ADMIN);
Api::json(['ok' => true] + ReporteRepo::todo());
