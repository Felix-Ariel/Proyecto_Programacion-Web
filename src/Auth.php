<?php
declare(strict_types=1);

/** Sesiones seguras, inicio/cierre de sesión y consulta del usuario autenticado. */
final class Auth
{
    public const ADMIN = 'administrador';
    public const EMPLEADO = 'empleado';
    public const CLIENTE = 'cliente';
    private const INACTIVIDAD = 1800;   // 30 minutos
    private const MAX_INTENTOS = 5;
    private const BLOQUEO = 300;        // 5 minutos

    private static ?array $user = null;
    private static bool $cargado = false;

    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name((string) Config::get('session_name', 'servitech_sid'));
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
        if (isset($_SESSION['ultima_actividad']) && time() - (int) $_SESSION['ultima_actividad'] > self::INACTIVIDAD) {
            self::destroy();
            session_start();
            $_SESSION['flash'][] = ['warning', 'Su sesión se cerró por inactividad.'];
        }
        $_SESSION['ultima_actividad'] = time();
    }

    private static function huella(): string
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    /** @return array{0:bool,1:string} */
    public static function attempt(string $correo, string $clave): array
    {
        if (($_SESSION['bloqueo_hasta'] ?? 0) > time()) {
            $min = (int) ceil(($_SESSION['bloqueo_hasta'] - time()) / 60);
            return [false, "Demasiados intentos fallidos. Intente de nuevo en $min minuto(s)."];
        }
        $u = Database::one('SELECT id, contrasena, activo FROM usuarios WHERE correo = :c', [':c' => mb_strtolower($correo)]);
        // Se verifica siempre un hash para que el tiempo de respuesta no revele si el correo existe.
        $hash = $u['contrasena'] ?? '$2y$10$clRIpbjXgRZ/0.5RpGjIMuBjnKVx0f7qhNqgWildokTn0VUhILkdy';
        $ok = password_verify($clave, $hash) && $u !== null && (int) $u['activo'] === 1;

        if (!$ok) {
            $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
            if ($_SESSION['intentos'] >= self::MAX_INTENTOS) {
                $_SESSION['bloqueo_hasta'] = time() + self::BLOQUEO;
                $_SESSION['intentos'] = 0;
            }
            return [false, 'Correo o contraseña incorrectos.'];
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Database::run('UPDATE usuarios SET contrasena = :h WHERE id = :id', [':h' => password_hash($clave, PASSWORD_DEFAULT), ':id' => $u['id']]);
        }
        session_regenerate_id(true);   // evita fijación de sesión
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['huella'] = self::huella();
        $_SESSION['intentos'] = 0;
        unset($_SESSION['csrf']);
        self::$cargado = false;
        return [true, ''];
    }

    public static function user(): ?array
    {
        if (self::$cargado) {
            return self::$user;
        }
        self::$cargado = true;
        self::$user = null;
        if (!isset($_SESSION['uid'])) {
            return null;
        }
        if (!hash_equals((string) ($_SESSION['huella'] ?? ''), self::huella())) {
            self::destroy();
            return null;
        }
        // Se consulta en cada petición: si el usuario fue desactivado o cambió de rol, el cambio aplica de inmediato.
        self::$user = Database::one(
            'SELECT u.id, u.nombre, u.correo, u.rol,
                    (SELECT c.id FROM clientes c WHERE c.usuario_id = u.id) AS cliente_id,
                    (SELECT e.id FROM empleados e WHERE e.usuario_id = u.id) AS empleado_id
             FROM usuarios u WHERE u.id = :id AND u.activo = 1',
            [':id' => $_SESSION['uid']]
        );
        if (self::$user === null) {
            self::destroy();
        }
        return self::$user;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$user = null;
        self::$cargado = true;
    }

    public static function logout(): void
    {
        self::destroy();
    }

    /** Exige sesión iniciada (redirige al login). Opcionalmente restringe por rol (403). */
    public static function require(string ...$roles): array
    {
        $u = self::user();
        if ($u === null) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            flash('warning', 'Inicie sesión para continuar.');
            redirect('login.php');
        }
        if ($roles && !in_array($u['rol'], $roles, true)) {
            abort(403, 'No tiene permisos para acceder a esta sección.');
        }
        return $u;
    }
}
