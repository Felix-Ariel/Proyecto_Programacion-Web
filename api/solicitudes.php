<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$u = Api::auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = Api::postBody();
    $id = (int) ($b['id'] ?? 0);
    $s = SolicitudRepo::find($id);
    // 404 tanto si no existe como si no tiene permiso de verla.
    if (!$s || !Policy::verSolicitud($u, $s)) {
        Api::error('La solicitud no existe o no tiene acceso.', 404);
    }
    switch ($b['action'] ?? '') {
        case 'estado':
            if (!Policy::cambiarEstado($u, $s)) {
                Api::error('No puede cambiar el estado de esta solicitud.', 403);
            }
            $nuevo = (string) ($b['estado'] ?? '');
            if (!in_array($nuevo, SolicitudRepo::ESTADOS, true)) {
                Api::error('Estado no válido.');
            }
            $com = mb_substr(trim((string) ($b['comentario'] ?? '')), 0, 500);
            SolicitudRepo::cambiarEstado($id, $nuevo, (int) $u['id'], $com ?: null);
            Api::json(['ok' => true, 'estado' => $nuevo, 'mensaje' => "Solicitud #$id: estado actualizado a $nuevo."]);
        case 'asignar':
            if (!Policy::asignar($u)) {
                Api::error('Solo el administrador puede asignar.', 403);
            }
            $empId = ($b['empleado_id'] ?? '') === '' ? null : (int) $b['empleado_id'];
            $emp = $empId ? EmpleadoRepo::find($empId) : null;
            if ($empId && (!$emp || $emp['estado'] === 'Inactivo')) {
                Api::error('Empleado no válido o inactivo.');
            }
            SolicitudRepo::asignar($id, $empId, (int) $u['id']);
            Api::json(['ok' => true, 'mensaje' => $emp ? "Solicitud #$id asignada a {$emp['nombre']}." : "Se retiró la asignación de #$id."]);
        case 'delete':
            if ($u['rol'] !== Auth::ADMIN) {
                Api::error('Solo el administrador puede eliminar.', 403);
            }
            SolicitudRepo::eliminar($id);
            Api::json(['ok' => true, 'mensaje' => "Solicitud #$id eliminada."]);
        default:
            Api::error('Acción no válida.');
    }
}

$f = [];
foreach (['q', 'estado', 'prioridad', 'servicio_id', 'empleado_id', 'desde', 'hasta'] as $k) {
    if (isset($_GET[$k]) && is_string($_GET[$k])) {
        $f[$k] = mb_substr(trim($_GET[$k]), 0, 100);
    }
}
if (!empty($f['estado']) && !in_array($f['estado'], SolicitudRepo::ESTADOS, true)) {
    unset($f['estado']);
}
if (!empty($f['prioridad']) && !in_array($f['prioridad'], SolicitudRepo::PRIORIDADES, true)) {
    unset($f['prioridad']);
}
$filas = SolicitudRepo::listar($f, Policy::alcance($u));
$out = array_map(fn($s) => [
    'id' => (int) $s['id'], 'cliente' => $s['cliente'], 'servicio' => $s['servicio'], 'prioridad' => $s['prioridad'],
    'estado' => $s['estado'], 'empleado' => $s['empleado'], 'empleado_id' => $s['empleado_id'] !== null ? (int) $s['empleado_id'] : null,
    'fecha' => $s['fecha'], 'puedeEstado' => Policy::cambiarEstado($u, $s),
], $filas);

$resp = [
    'ok' => true, 'total' => count($out), 'data' => $out,
    'estados' => SolicitudRepo::ESTADOS,
    'puedeAsignar' => Policy::asignar($u),
    'puedeEliminar' => $u['rol'] === Auth::ADMIN,
    'puedeEditar' => $u['rol'] === Auth::ADMIN,
];
if ($resp['puedeAsignar']) {
    $resp['empleados'] = array_map(fn($e) => ['id' => (int) $e['id'], 'nombre' => $e['nombre']], EmpleadoRepo::asignables());
}
Api::json($resp);
