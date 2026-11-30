<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = Api::auth(Auth::ADMIN);
    $b = Api::postBody();
    $id = (int) ($b['id'] ?? 0);
    $c = ClienteRepo::find($id);
    if (!$c) {
        Api::error('El cliente no existe.', 404);
    }
    switch ($b['action'] ?? '') {
        case 'toggle':
            $nuevo = !(int) $c['activo'];
            ClienteRepo::setActivo($id, $nuevo);
            Api::json(['ok' => true, 'activo' => $nuevo ? 1 : 0, 'mensaje' => $nuevo ? 'Cliente reactivado.' : 'Cliente desactivado.']);
        case 'delete':
            if (!ClienteRepo::eliminar($id)) {
                Api::error('No se puede eliminar: tiene solicitudes en su historial. Puede desactivarlo.', 409);
            }
            Api::json(['ok' => true, 'mensaje' => 'Cliente eliminado.']);
        default:
            Api::error('Acción no válida.');
    }
}

$u = Api::auth(Auth::ADMIN, Auth::EMPLEADO);
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$estado = in_array($_GET['estado'] ?? '', ['todos', 'activos', 'inactivos'], true) ? $_GET['estado'] : 'todos';
$filas = ClienteRepo::buscar($q, $estado);
foreach ($filas as &$f) {
    $f['id'] = (int) $f['id'];
    $f['activo'] = (int) $f['activo'];
    $f['total_solicitudes'] = (int) $f['total_solicitudes'];
}
Api::json(['ok' => true, 'total' => count($filas), 'data' => $filas, 'puedeEditar' => $u['rol'] === Auth::ADMIN]);
