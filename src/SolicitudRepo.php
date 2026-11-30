<?php
declare(strict_types=1);

final class SolicitudRepo
{
    public const ESTADOS = ['Pendiente', 'En proceso', 'En espera', 'Finalizada'];
    public const PRIORIDADES = ['Baja', 'Media', 'Alta', 'Urgente'];
    public const CANALES = ['Llamada', 'Mensaje', 'Presencial', 'Web'];

    private const BASE = 'SELECT s.id, s.fecha, s.estado, s.prioridad, s.canal, s.descripcion, s.cliente_id, s.servicio_id, s.empleado_id,
            c.nombre AS cliente, c.telefono AS cliente_telefono, sv.nombre AS servicio, sv.precio, ue.nombre AS empleado
        FROM solicitudes s
        JOIN clientes c ON c.id = s.cliente_id
        JOIN servicios sv ON sv.id = s.servicio_id
        LEFT JOIN empleados e ON e.id = s.empleado_id
        LEFT JOIN usuarios ue ON ue.id = e.usuario_id';

    /** Lista con filtros opcionales. El parámetro $alcance restringe según el rol (cliente_id / empleado_id). */
    public static function listar(array $f = [], array $alcance = [], int $limite = 300): array
    {
        $w = [];
        $p = [];
        $f = array_merge($f, $alcance);

        foreach (['estado' => 's.estado', 'prioridad' => 's.prioridad'] as $k => $col) {
            if (!empty($f[$k])) {
                $w[] = "$col = :$k";
                $p[":$k"] = $f[$k];
            }
        }
        if (!empty($f['servicio_id'])) {
            $w[] = 's.servicio_id = :serv';
            $p[':serv'] = (int) $f['servicio_id'];
        }
        if (!empty($f['cliente_id'])) {
            $w[] = 's.cliente_id = :cli';
            $p[':cli'] = (int) $f['cliente_id'];
        }
        if (isset($f['empleado_id']) && $f['empleado_id'] !== '') {
            if ($f['empleado_id'] === 'sin') {
                $w[] = 's.empleado_id IS NULL';
            } else {
                $w[] = 's.empleado_id = :emp';
                $p[':emp'] = (int) $f['empleado_id'];
            }
        }
        if (!empty($f['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['desde'])) {
            $w[] = 's.fecha >= :desde';
            $p[':desde'] = $f['desde'] . ' 00:00:00';
        }
        if (!empty($f['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['hasta'])) {
            $w[] = 's.fecha <= :hasta';
            $p[':hasta'] = $f['hasta'] . ' 23:59:59';
        }
        if (!empty($f['q'])) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) $f['q']) . '%';
            $w[] = "(c.nombre LIKE :q1 ESCAPE '!' OR sv.nombre LIKE :q2 ESCAPE '!' OR s.descripcion LIKE :q3 ESCAPE '!' OR CAST(s.id AS CHAR) = :q4)";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = $like;
            $p[':q4'] = ltrim((string) $f['q'], '#');
        }
        $sql = self::BASE . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY s.fecha DESC, s.id DESC LIMIT ' . (int) $limite;
        return Database::all($sql, $p);
    }

    public static function find(int $id): ?array
    {
        return Database::one(self::BASE . ' WHERE s.id = :id', [':id' => $id]);
    }

    public static function crear(array $d, ?int $usuarioId): int
    {
        return (int) Database::transaction(function () use ($d, $usuarioId) {
            $ahora = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO solicitudes (cliente_id, servicio_id, empleado_id, fecha, descripcion, estado, prioridad, canal)
                 VALUES (:c, :s, :e, :f, :d, :est, :p, :canal)',
                [':c' => $d['cliente_id'], ':s' => $d['servicio_id'], ':e' => $d['empleado_id'] ?: null, ':f' => $ahora,
                 ':d' => $d['descripcion'], ':est' => 'Pendiente', ':p' => $d['prioridad'], ':canal' => $d['canal']]
            );
            self::registrarHistorial($id, $usuarioId, null, 'Pendiente', 'Solicitud creada', $ahora);
            return $id;
        });
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::run(
            'UPDATE solicitudes SET cliente_id = :c, servicio_id = :s, descripcion = :d, prioridad = :p, canal = :canal WHERE id = :id',
            [':c' => $d['cliente_id'], ':s' => $d['servicio_id'], ':d' => $d['descripcion'], ':p' => $d['prioridad'], ':canal' => $d['canal'], ':id' => $id]
        );
    }

    public static function cambiarEstado(int $id, string $nuevo, ?int $usuarioId, ?string $comentario): bool
    {
        $s = self::find($id);
        if (!$s || $s['estado'] === $nuevo || !in_array($nuevo, self::ESTADOS, true)) {
            return false;
        }
        Database::transaction(function () use ($id, $s, $nuevo, $usuarioId, $comentario) {
            Database::run('UPDATE solicitudes SET estado = :e WHERE id = :id', [':e' => $nuevo, ':id' => $id]);
            self::registrarHistorial($id, $usuarioId, $s['estado'], $nuevo, $comentario, date('Y-m-d H:i:s'));
        });
        return true;
    }

    public static function asignar(int $id, ?int $empleadoId, ?int $usuarioId): void
    {
        $s = self::find($id);
        if (!$s) {
            return;
        }
        Database::transaction(function () use ($id, $s, $empleadoId, $usuarioId) {
            Database::run('UPDATE solicitudes SET empleado_id = :e WHERE id = :id', [':e' => $empleadoId, ':id' => $id]);
            $nombre = $empleadoId ? Database::value('SELECT u.nombre FROM empleados e JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = :e', [':e' => $empleadoId]) : null;
            $texto = $nombre ? 'Asignada a ' . $nombre : 'Se retiró la asignación';
            self::registrarHistorial($id, $usuarioId, $s['estado'], $s['estado'], $texto, date('Y-m-d H:i:s'));
        });
    }

    public static function historial(int $id): array
    {
        return Database::all(
            'SELECT h.*, u.nombre AS usuario FROM historial h LEFT JOIN usuarios u ON u.id = h.usuario_id
             WHERE h.solicitud_id = :id ORDER BY h.fecha DESC, h.id DESC',
            [':id' => $id]
        );
    }

    public static function eliminar(int $id): void
    {
        Database::run('DELETE FROM solicitudes WHERE id = :id', [':id' => $id]);   // el historial se borra en cascada
    }

    private static function registrarHistorial(int $id, ?int $uid, ?string $ant, string $nuevo, ?string $coment, string $fecha): void
    {
        Database::run(
            'INSERT INTO historial (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario, fecha) VALUES (:s, :u, :a, :n, :c, :f)',
            [':s' => $id, ':u' => $uid, ':a' => $ant, ':n' => $nuevo, ':c' => $coment ?: null, ':f' => $fecha]
        );
    }

    /** Conteo por estado respetando el alcance del rol. */
    public static function conteoPorEstado(array $alcance = []): array
    {
        $w = '';
        $p = [];
        if (isset($alcance['empleado_id'])) {
            $w = ' WHERE empleado_id = :x';
            $p[':x'] = $alcance['empleado_id'];
        } elseif (isset($alcance['cliente_id'])) {
            $w = ' WHERE cliente_id = :x';
            $p[':x'] = $alcance['cliente_id'];
        }
        $out = array_fill_keys(self::ESTADOS, 0);
        foreach (Database::all('SELECT estado, COUNT(*) AS n FROM solicitudes' . $w . ' GROUP BY estado', $p) as $r) {
            $out[$r['estado']] = (int) $r['n'];
        }
        return $out;
    }
}
