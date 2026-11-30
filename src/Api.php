<?php
declare(strict_types=1);

/** Utilidades para los endpoints JSON consumidos con Fetch API. */
final class Api
{
    public static function json(mixed $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function error(string $msg, int $code = 400): never
    {
        self::json(['ok' => false, 'error' => $msg], $code);
    }

    /** Exige sesión y uno de los roles indicados. Devuelve el usuario. */
    public static function auth(string ...$roles): array
    {
        $user = Auth::user();
        if ($user === null) {
            self::error('Sesión expirada. Inicie sesión nuevamente.', 401);
        }
        if ($roles && !in_array($user['rol'], $roles, true)) {
            self::error('No tiene permisos para esta operación.', 403);
        }
        return $user;
    }

    /** Lee el cuerpo JSON de un POST y valida el token CSRF enviado en la cabecera. */
    public static function postBody(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::error('Método no permitido.', 405);
        }
        if (!Csrf::valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            self::error('Token de seguridad inválido. Recargue la página.', 419);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        return is_array($body) ? $body : [];
    }
}
