<?php
declare(strict_types=1);

/**
 * Configuración general.
 * Para producción cree config/config.local.php con solo las claves que cambian
 * (por ejemplo, las credenciales de MySQL); se fusiona automáticamente.
 */
return [
    'app_name' => 'ServiTech',
    'session_name' => 'servitech_sid',
    'recuperacion_simulada' => true,   // true: muestra el enlace en pantalla en vez de enviar correo
    'mostrar_cuentas_demo' => false,   // true solo en pruebas locales: muestra las cuentas de prueba en el login
    'debug' => false,
    'db' => [
        // 'sqlite' => base de datos guardada en database/servitech.sqlite (sin instalar nada)
        // 'mysql'  => servidor MySQL/MariaDB (XAMPP, hosting, etc.)
        'driver' => 'sqlite',
        'sqlite_path' => __DIR__ . '/../database/servitech.sqlite',
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'servitech',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
];
