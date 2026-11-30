<?php
declare(strict_types=1);

final class UsuarioRepo
{
    public static function correoExiste(string $correo, int $excluirId = 0): bool
    {
        return Database::value('SELECT COUNT(*) FROM usuarios WHERE correo = :c AND id <> :id', [':c' => mb_strtolower($correo), ':id' => $excluirId]) > 0;
    }

    public static function porCorreo(string $correo): ?array
    {
        return Database::one('SELECT * FROM usuarios WHERE correo = :c AND activo = 1', [':c' => mb_strtolower($correo)]);
    }

    /** Genera un token de un solo uso (se guarda solo su hash) válido por 30 minutos. */
    public static function crearTokenRecuperacion(int $id): string
    {
        $token = bin2hex(random_bytes(32));
        Database::run(
            'UPDATE usuarios SET token_recuperacion = :t, token_expira = :e WHERE id = :id',
            [':t' => hash('sha256', $token), ':e' => date('Y-m-d H:i:s', time() + 1800), ':id' => $id]
        );
        return $token;
    }

    public static function porToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::one(
            'SELECT * FROM usuarios WHERE token_recuperacion = :t AND token_expira >= :ahora AND activo = 1',
            [':t' => hash('sha256', $token), ':ahora' => date('Y-m-d H:i:s')]
        );
    }

    public static function cambiarClave(int $id, string $clave): void
    {
        Database::run(
            'UPDATE usuarios SET contrasena = :h, token_recuperacion = NULL, token_expira = NULL WHERE id = :id',
            [':h' => password_hash($clave, PASSWORD_DEFAULT), ':id' => $id]
        );
    }
}
