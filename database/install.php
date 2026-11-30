<?php
declare(strict_types=1);
/**
 * Instalador por línea de comandos.
 *   php database/install.php            -> (re)crea la base SQLite con datos de demostración
 *   php database/install.php --vacia    -> solo esquema + administrador + servicios
 *   php database/install.php --mysql    -> instala en el MySQL definido en config/config.local.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo disponible por línea de comandos.');
}
require __DIR__ . '/../includes/bootstrap.php';

$demo = !in_array('--vacia', $argv, true);
if (in_array('--mysql', $argv, true)) {
    $cfg = require BASE_PATH . '/config/config.php';
    if (is_file(BASE_PATH . '/config/config.local.php')) {
        $cfg = array_replace_recursive($cfg, require BASE_PATH . '/config/config.local.php');
    }
    $cfg['db']['driver'] = 'mysql';
    Config::load($cfg);
    $pdo = Database::pdo();
    Installer::install($pdo, 'mysql', $demo);
    echo "Base de datos MySQL instalada.\n";
    exit(0);
}

$ruta = (string) Config::get('db.sqlite_path');
foreach ([$ruta, $ruta . '-wal', $ruta . '-shm'] as $f) {
    if (is_file($f)) {
        unlink($f);
    }
}
Database::pdo();   // crea el archivo y carga los datos
echo 'Base de datos SQLite creada en: ' . realpath($ruta) . "\n";
echo $demo ? "Incluye datos de demostración.\n" : '';
