<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require(Auth::ADMIN, Auth::EMPLEADO);

$id = (int) ($_GET['id'] ?? 0);
// Un empleado solo puede consultar su propio perfil.
if ($u['rol'] === Auth::EMPLEADO && $id !== (int) $u['empleado_id']) {
    abort(403, 'Solo puede consultar su propio perfil.');
}
$emp = EmpleadoRepo::find($id);
if (!$emp) {
    abort(404, 'El empleado solicitado no existe.');
}
$solicitudes = SolicitudRepo::listar(['empleado_id' => $id]);
$acciones = $u['rol'] === Auth::ADMIN ? '<a class="btn" href="' . e(url('empleado_form.php?id=' . $id)) . '">' . icon('edit') . ' Editar</a>' : '';
page_start($emp['nombre'], $u['rol'] === Auth::ADMIN ? 'empleados' : 'perfil', ['subtitle' => 'Ficha del empleado y solicitudes asignadas.', 'actions' => $acciones]);
?>
<div class="grid-main grid-side">
  <section class="card">
    <h2 class="card-title">Datos del empleado <?= badge_estado($emp['estado']) ?></h2>
    <dl class="details">
      <div><dt>Correo</dt><dd><?= e($emp['correo']) ?></dd></div>
      <div><dt>Especialidad</dt><dd><?= e($emp['especialidad']) ?></dd></div>
      <div><dt>Teléfono</dt><dd><?= e($emp['telefono'] ?: '—') ?></dd></div>
      <div><dt>Carga actual</dt><dd><?= (int) $emp['activas'] ?> solicitud(es) activa(s)</dd></div>
      <div><dt>Total asignadas</dt><dd><?= (int) $emp['total'] ?></dd></div>
    </dl>
  </section>
  <section class="card">
    <h2 class="card-title">Solicitudes asignadas (<?= count($solicitudes) ?>)</h2>
    <?php if (!$solicitudes): ?>
      <p class="muted">No tiene solicitudes asignadas.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="table stack">
      <thead><tr><th>N.º</th><th>Cliente</th><th>Servicio</th><th>Prioridad</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($solicitudes as $s): ?>
        <tr>
          <td data-label="N.º">#<?= (int) $s['id'] ?></td>
          <td data-label="Cliente"><?= e($s['cliente']) ?></td>
          <td data-label="Servicio"><?= e($s['servicio']) ?></td>
          <td data-label="Prioridad"><?= badge_prioridad($s['prioridad']) ?></td>
          <td data-label="Estado"><?= badge_estado($s['estado']) ?></td>
          <td class="actions"><a class="btn btn-sm" href="<?= e(url('solicitud_ver.php?id=' . (int) $s['id'])) ?>">Ver</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
<?php page_end();
