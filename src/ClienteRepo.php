<?php
declare(strict_types=1);

final class ClienteRepo
{
    private static function like(string $q): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    }

    /** Búsqueda por nombre, identificación o teléfono. */
    public static function buscar(string $q = '', string $estado = 'todos', int $limite = 200): array
    {
        $where = [];
        $p = [];
        if ($q !== '') {
            $where[] = "(c.nombre LIKE :q1 ESCAPE '!' OR c.identificacion LIKE :q2 ESCAPE '!' OR c.telefono LIKE :q3 ESCAPE '!')";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = self::like($q);
        }
        if ($estado === 'activos') {
            $where[] = 'c.activo = 1';
        } elseif ($estado === 'inactivos') {
            $where[] = 'c.activo = 0';
        }
        $sql = 'SELECT c.id, c.nombre, c.identificacion, c.telefono, c.correo, c.activo,
                       (SELECT COUNT(*) FROM solicitudes s WHERE s.cliente_id = c.id) AS total_solicitudes
                FROM clientes c' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
               ' ORDER BY c.nombre LIMIT ' . (int) $limite;
        return Database::all($sql, $p);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM clientes WHERE id = :id', [':id' => $id]);
    }

    public static function identificacionExiste(string $ident, int $excluirId = 0): bool
    {
        return Database::value('SELECT COUNT(*) FROM clientes WHERE identificacion = :i AND id <> :id', [':i' => $ident, ':id' => $excluirId]) > 0;
    }

    public static function crear(array $d): int
    {
        return Database::insert(
            'INSERT INTO clientes (nombre, identificacion, telefono, correo, direccion, activo, creado_en)
             VALUES (:n, :i, :t, :c, :d, 1, :f)',
            [':n' => $d['nombre'], ':i' => $d['identificacion'], ':t' => $d['telefono'],
             ':c' => $d['correo'] ?: null, ':d' => $d['direccion'] ?: null, ':f' => date('Y-m-d H:i:s')]
        );
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::run(
            'UPDATE clientes SET nombre = :n, identificacion = :i, telefono = :t, correo = :c, direccion = :d WHERE id = :id',
            [':n' => $d['nombre'], ':i' => $d['identificacion'], ':t' => $d['telefono'],
             ':c' => $d['correo'] ?: null, ':d' => $d['direccion'] ?: null, ':id' => $id]
        );
    }

    public static function setActivo(int $id, bool $activo): void
    {
        Database::run('UPDATE clientes SET activo = :a WHERE id = :id', [':a' => $activo ? 1 : 0, ':id' => $id]);
        // Si el cliente tiene cuenta de acceso, se bloquea o habilita junto con el registro.
        Database::run('UPDATE usuarios SET activo = :a WHERE id = (SELECT usuario_id FROM clientes WHERE id = :id)', [':a' => $activo ? 1 : 0, ':id' => $id]);
    }

    public static function totalSolicitudes(int $id): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM solicitudes WHERE cliente_id = :id', [':id' => $id]);
    }

    /** Elimina definitivamente solo si no tiene historial de servicios. */
    public static function eliminar(int $id): bool
    {
        if (self::totalSolicitudes($id) > 0) {
            return false;
        }
        Database::transaction(function () use ($id) {
            $uid = Database::value('SELECT usuario_id FROM clientes WHERE id = :id', [':id' => $id]);
            Database::run('DELETE FROM clientes WHERE id = :id', [':id' => $id]);
            if ($uid) {
                Database::run("DELETE FROM usuarios WHERE id = :u AND rol = 'cliente'", [':u' => $uid]);
            }
        });
        return true;
    }

    /** Alta de cliente + cuenta de usuario (registro público). */
    public static function registrarConCuenta(array $d, string $clave): int
    {
        return (int) Database::transaction(function () use ($d, $clave) {
            $uid = Database::insert(
                "INSERT INTO usuarios (nombre, correo, contrasena, rol, activo, creado_en) VALUES (:n, :c, :h, 'cliente', 1, :f)",
                [':n' => $d['nombre'], ':c' => mb_strtolower($d['correo']), ':h' => password_hash($clave, PASSWORD_DEFAULT), ':f' => date('Y-m-d H:i:s')]
            );
            return Database::insert(
                'INSERT INTO clientes (usuario_id, nombre, identificacion, telefono, correo, direccion, activo, creado_en)
                 VALUES (:u, :n, :i, :t, :c, :d, 1, :f)',
                [':u' => $uid, ':n' => $d['nombre'], ':i' => $d['identificacion'], ':t' => $d['telefono'],
                 ':c' => mb_strtolower($d['correo']), ':d' => $d['direccion'] ?: null, ':f' => date('Y-m-d H:i:s')]
            );
        });
    }
}
