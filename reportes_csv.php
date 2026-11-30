<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

/** Evita la inyección de fórmulas al abrir el CSV en Excel. */
function csv_seguro(mixed $v): string
{
    $v = (string) $v;
    return $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'" . $v : $v;
}

$filas = SolicitudRepo::listar([], [], 5000);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="solicitudes_' . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM para que Excel lea las tildes
fputcsv($out, ['N.º', 'Fecha', 'Cliente', 'Servicio', 'Precio', 'Prioridad', 'Estado', 'Responsable', 'Canal', 'Descripción'], ';');
foreach ($filas as $s) {
    fputcsv($out, array_map('csv_seguro', [$s['id'], $s['fecha'], $s['cliente'], $s['servicio'], $s['precio'], $s['prioridad'], $s['estado'], $s['empleado'] ?? 'Sin asignar', $s['canal'], $s['descripcion']]), ';');
}
fclose($out);
