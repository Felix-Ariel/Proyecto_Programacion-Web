<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require(Auth::ADMIN, Auth::EMPLEADO);
$esAdmin = $u['rol'] === Auth::ADMIN;

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$c = ClienteRepo::find($id);
if (!$c) {
    abort(404, 'El cliente solicitado no existe.');
}

if (is_post() && $esAdmin) {
    Csrf::enforce();
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'desactivar' || $accion === 'activar') {
        ClienteRepo::setActivo($id, $accion === 'activar');
        flash('success', $accion === 'activar' ? 'Cliente reactivado.' : 'Cliente desactivado. Su historial se conserva.');
    } elseif ($accion === 'eliminar') {
        if (ClienteRepo::eliminar($id)) {
            flash('success', 'Cliente eliminado definitivamente.');
            redirect('clientes.php');
        }
        flash('error', 'No se puede eliminar: el cliente tiene solicitudes en su historial. Puede desactivarlo.');
    }
    redirect('cliente_ver.php?id=' . $id);
}

$solicitudes = SolicitudRepo::listar(['cliente_id' => $id]);
$acciones = '';
if ($esAdmin) {
    $acciones = '<a class="btn" href="' . e(url('cliente_form.php?id=' . $id)) . '">' . icon('edit') . ' Editar</a> '
      . '<a class="btn btn-primary" href="' . e(url('solicitud_form.php?cliente_id=' . $id)) . '">' . icon('plus') . ' Nueva solicitud</a>';
}
page_start($c['nombre'], 'clientes', ['subtitle' => 'Ficha del cliente e historial de servicios.', 'actions' => $acciones]);
?>
<div class="grid-main grid-side">
  <section class="card">
    <h2 class="card-title">Datos del cliente <?= badge_estado((int) $c['activo'] ? 'Activo' : 'Inactivo') ?></h2>
    <dl class="details">
      <div><dt>Identificación</dt><dd><?= e($c['identificacion']) ?></dd></div>
      <div><dt>Teléfono</dt><dd><?= e($c['telefono']) ?></dd></div>
      <div><dt>Correo</dt><dd><?= e($c['correo'] ?: '—') ?></dd></div>
      <div><dt>Dirección</dt><dd><?= e($c['direccion'] ?: '—') ?></dd></div>
      <div><dt>Cuenta de acceso</dt><dd><?= $c['usuario_id'] ? 'Sí, puede ingresar al sistema' : 'No tiene cuenta' ?></dd></div>
      <div><dt>Registrado</dt><dd><?= e(fecha_corta($c['creado_en'])) ?></dd></div>
    </dl>
    <?php if ($esAdmin): ?>
    <div class="danger-zone">
      <form method="post" class="inline-form">
        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php if ((int) $c['activo']): ?>
          <button class="btn btn-sm" name="accion" value="desactivar" data-confirm="¿Desactivar a este cliente? No podrá iniciar sesión, pero su historial se conservará." data-confirm-ok="Desactivar">Desactivar</button>
        <?php else: ?>
          <button class="btn btn-sm" name="accion" value="activar">Reactivar</button>
        <?php endif; ?>
        <button class="btn btn-sm btn-danger" name="accion" value="eliminar" data-confirm="¿Eliminar definitivamente a este cliente? Esta acción no se puede deshacer." data-confirm-ok="Eliminar">Eliminar</button>
      </form>
    </div>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2 class="card-title">Historial de servicios (<?= count($solicitudes) ?>)</h2>
    <?php if (!$solicitudes): ?>
      <p class="muted">Este cliente aún no tiene solicitudes.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="table stack">
      <thead><tr><th>N.º</th><th>Servicio</th><th>Prioridad</th><th>Estado</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($solicitudes as $s): ?>
        <tr>
          <td data-label="N.º">#<?= (int) $s['id'] ?></td>
          <td data-label="Servicio"><?= e($s['servicio']) ?></td>
          <td data-label="Prioridad"><?= badge_prioridad($s['prioridad']) ?></td>
          <td data-label="Estado"><?= badge_estado($s['estado']) ?></td>
          <td data-label="Fecha"><?= e(fecha_corta($s['fecha'])) ?></td>
          <td class="actions"><a class="btn btn-sm" href="<?= e(url('solicitud_ver.php?id=' . (int) $s['id'])) ?>">Ver</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
<?php page_end();
