<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $clase): void {
    $archivo = BASE_PATH . '/src/' . $clase . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

$config = require BASE_PATH . '/config/config.php';
if (is_file(BASE_PATH . '/config/config.local.php')) {
    $config = array_replace_recursive($config, require BASE_PATH . '/config/config.local.php');
}
Config::load($config);

error_reporting(E_ALL);
ini_set('display_errors', Config::get('debug') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Santo_Domingo');
mb_internal_encoding('UTF-8');

// Cabeceras de seguridad básicas
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");

require __DIR__ . '/helpers.php';
require __DIR__ . '/layout.php';

set_exception_handler(static function (Throwable $e): void {
    error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (Config::get('debug')) {
        throw $e;
    }
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        Api::error('Error interno del servidor.', 500);
    }
    abort(500, 'Ocurrió un error inesperado. Intente nuevamente.');
});

Auth::boot();
