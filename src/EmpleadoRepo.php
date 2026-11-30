<?php
declare(strict_types=1);

final class EmpleadoRepo
{
    public const ESTADOS = ['Disponible', 'Ocupado', 'Inactivo'];
    public const ESPECIALIDADES = ['Soporte técnico', 'Redes y conectividad', 'Desarrollo de software', 'Seguridad informática', 'Mantenimiento de equipos', 'Servidores y nube', 'Capacitación'];

    private const BASE = "SELECT e.id, e.usuario_id, e.especialidad, e.telefono, e.estado, u.nombre, u.correo, u.activo,
            (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado <> 'Finalizada') AS activas,
            (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id) AS total
        FROM empleados e JOIN usuarios u ON u.id = e.usuario_id";

    public static function todos(string $q = ''): array
    {
        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            return Database::all(self::BASE . " WHERE u.nombre LIKE :a ESCAPE '!' OR e.especialidad LIKE :b ESCAPE '!' ORDER BY u.nombre", [':a' => $like, ':b' => $like]);
        }
        return Database::all(self::BASE . ' ORDER BY u.nombre');
    }

    /** Empleados que pueden recibir trabajo (no inactivos). */
    public static function asignables(): array
    {
        return Database::all(self::BASE . " WHERE e.estado <> 'Inactivo' AND u.activo = 1 ORDER BY u.nombre");
    }

    public static function find(int $id): ?array
    {
        return Database::one(self::BASE . ' WHERE e.id = :id', [':id' => $id]);
    }

    public static function crear(array $d, string $clave): int
    {
        return (int) Database::transaction(function () use ($d, $clave) {
            $uid = Database::insert(
                "INSERT INTO usuarios (nombre, correo, contrasena, rol, activo, creado_en) VALUES (:n, :c, :h, 'empleado', :a, :f)",
                [':n' => $d['nombre'], ':c' => mb_strtolower($d['correo']), ':h' => password_hash($clave, PASSWORD_DEFAULT),
                 ':a' => $d['estado'] === 'Inactivo' ? 0 : 1, ':f' => date('Y-m-d H:i:s')]
            );
            return Database::insert(
                'INSERT INTO empleados (usuario_id, especialidad, telefono, estado) VALUES (:u, :e, :t, :s)',
                [':u' => $uid, ':e' => $d['especialidad'], ':t' => $d['telefono'] ?: null, ':s' => $d['estado']]
            );
        });
    }

    public static function actualizar(int $id, array $d, ?string $clave): void
    {
        Database::transaction(function () use ($id, $d, $clave) {
            $emp = self::find($id);
            Database::run(
                'UPDATE usuarios SET nombre = :n, correo = :c, activo = :a WHERE id = :id',
                [':n' => $d['nombre'], ':c' => mb_strtolower($d['correo']), ':a' => $d['estado'] === 'Inactivo' ? 0 : 1, ':id' => $emp['usuario_id']]
            );
            if ($clave) {
                Database::run('UPDATE usuarios SET contrasena = :h WHERE id = :id', [':h' => password_hash($clave, PASSWORD_DEFAULT), ':id' => $emp['usuario_id']]);
            }
            Database::run(
                'UPDATE empleados SET especialidad = :e, telefono = :t, estado = :s WHERE id = :id',
                [':e' => $d['especialidad'], ':t' => $d['telefono'] ?: null, ':s' => $d['estado'], ':id' => $id]
            );
        });
    }

    /** Elimina solo si nunca tuvo solicitudes; de lo contrario se recomienda marcarlo como Inactivo. */
    public static function eliminar(int $id): bool
    {
        $emp = self::find($id);
        if (!$emp || (int) $emp['total'] > 0) {
            return false;
        }
        Database::run('DELETE FROM usuarios WHERE id = :u', [':u' => $emp['usuario_id']]);   // cascada a empleados
        return true;
    }
}
