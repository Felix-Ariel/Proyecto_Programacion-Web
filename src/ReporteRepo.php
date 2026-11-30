<?php
declare(strict_types=1);

/** Consultas agregadas para el módulo de reportes y estadísticas. */
final class ReporteRepo
{
    public static function kpis(): array
    {
        $porEstado = SolicitudRepo::conteoPorEstado();
        $total = array_sum($porEstado);
        return [
            'clientes_total' => (int) Database::value('SELECT COUNT(*) FROM clientes'),
            'clientes_activos' => (int) Database::value('SELECT COUNT(*) FROM clientes WHERE activo = 1'),
            'empleados_total' => (int) Database::value('SELECT COUNT(*) FROM empleados'),
            'empleados_disponibles' => (int) Database::value("SELECT COUNT(*) FROM empleados WHERE estado = 'Disponible'"),
            'solicitudes_total' => $total,
            'pendientes' => $porEstado['Pendiente'],
            'en_proceso' => $porEstado['En proceso'],
            'en_espera' => $porEstado['En espera'],
            'finalizadas' => $porEstado['Finalizada'],
            'sin_asignar' => (int) Database::value("SELECT COUNT(*) FROM solicitudes WHERE empleado_id IS NULL AND estado <> 'Finalizada'"),
            'porcentaje_finalizadas' => $total > 0 ? round($porEstado['Finalizada'] * 100 / $total, 1) : 0.0,
            'ingresos_finalizados' => (float) Database::value("SELECT COALESCE(SUM(sv.precio), 0) FROM solicitudes s JOIN servicios sv ON sv.id = s.servicio_id WHERE s.estado = 'Finalizada'"),
        ];
    }

    public static function porEstado(): array
    {
        $out = [];
        foreach (SolicitudRepo::conteoPorEstado() as $estado => $n) {
            $out[] = ['label' => $estado, 'value' => $n];
        }
        return $out;
    }

    public static function porPrioridad(): array
    {
        $map = array_fill_keys(SolicitudRepo::PRIORIDADES, 0);
        foreach (Database::all('SELECT prioridad, COUNT(*) AS n FROM solicitudes GROUP BY prioridad') as $r) {
            $map[$r['prioridad']] = (int) $r['n'];
        }
        return array_map(fn($l, $v) => ['label' => $l, 'value' => $v], array_keys($map), $map);
    }

    public static function topServicios(int $limite = 8): array
    {
        $rows = Database::all(
            'SELECT sv.nombre AS label, COUNT(s.id) AS value
             FROM servicios sv JOIN solicitudes s ON s.servicio_id = sv.id
             GROUP BY sv.id, sv.nombre ORDER BY value DESC, sv.nombre LIMIT ' . (int) $limite
        );
        return array_map(fn($r) => ['label' => $r['label'], 'value' => (int) $r['value']], $rows);
    }

    public static function porMes(int $meses = 6): array
    {
        $nombres = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $claves = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $t = strtotime(date('Y-m-01') . " -$i month");
            $claves[date('Y-m', $t)] = $nombres[(int) date('n', $t)] . ' ' . date('y', $t);
        }
        $desde = array_key_first($claves) . '-01 00:00:00';
        $rows = Database::all(
            'SELECT SUBSTR(fecha, 1, 7) AS mes, COUNT(*) AS total FROM solicitudes WHERE fecha >= :d GROUP BY SUBSTR(fecha, 1, 7)',
            [':d' => $desde]
        );
        $map = array_column($rows, 'total', 'mes');
        $out = [];
        foreach ($claves as $k => $label) {
            $out[] = ['label' => $label, 'value' => (int) ($map[$k] ?? 0)];
        }
        return $out;
    }

    public static function rendimientoEmpleados(): array
    {
        $emps = Database::all(
            "SELECT e.id, u.nombre, e.especialidad, e.estado,
                (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id) AS asignadas,
                (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado = 'Finalizada') AS finalizadas,
                (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado <> 'Finalizada') AS activas
             FROM empleados e JOIN usuarios u ON u.id = e.usuario_id ORDER BY finalizadas DESC, u.nombre"
        );
        // Tiempo promedio de resolución (horas) = fecha de la solicitud -> última vez marcada Finalizada.
        $tiempos = Database::all(
            "SELECT s.empleado_id, s.fecha AS inicio, MAX(h.fecha) AS fin
             FROM solicitudes s JOIN historial h ON h.solicitud_id = s.id AND h.estado_nuevo = 'Finalizada'
             WHERE s.estado = 'Finalizada' AND s.empleado_id IS NOT NULL
             GROUP BY s.id, s.empleado_id, s.fecha"
        );
        $acum = [];
        foreach ($tiempos as $t) {
            $h = max(0, (strtotime($t['fin']) - strtotime($t['inicio'])) / 3600);
            $acum[$t['empleado_id']][] = $h;
        }
        foreach ($emps as &$e) {
            $horas = $acum[$e['id']] ?? [];
            $e['horas_promedio'] = $horas ? round(array_sum($horas) / count($horas), 1) : null;
            $e['efectividad'] = (int) $e['asignadas'] > 0 ? round($e['finalizadas'] * 100 / $e['asignadas'], 1) : 0.0;
            foreach (['asignadas', 'finalizadas', 'activas'] as $k) {
                $e[$k] = (int) $e[$k];
            }
        }
        return $emps;
    }

    public static function todo(): array
    {
        return [
            'kpis' => self::kpis(),
            'por_estado' => self::porEstado(),
            'por_prioridad' => self::porPrioridad(),
            'top_servicios' => self::topServicios(),
            'por_mes' => self::porMes(6),
            'rendimiento' => self::rendimientoEmpleados(),
        ];
    }
}
