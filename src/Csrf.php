<?php
declare(strict_types=1);

/** Protección contra falsificación de peticiones (CSRF). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valid(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals(self::token(), $token);
    }

    /** Para formularios: aborta con 419 si el token no es válido. */
    public static function enforce(): void
    {
        if (!self::valid($_POST['_csrf'] ?? null)) {
            abort(419, 'La sesión del formulario expiró. Recargue la página e intente de nuevo.');
        }
    }
}
