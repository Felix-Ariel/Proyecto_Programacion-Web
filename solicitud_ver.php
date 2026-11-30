<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$s = SolicitudRepo::find($id);
// Si no existe o no le pertenece, se responde 404 para no revelar la existencia de otras solicitudes.
if (!$s || !Policy::verSolicitud($u, $s)) {
    abort(404, 'La solicitud no existe o no tiene acceso a ella.');
}

if (is_post()) {
    Csrf::enforce();
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'estado' && Policy::cambiarEstado($u, $s)) {
        $v = new Validator($_POST);
        $v->inList('estado', 'El estado', SolicitudRepo::ESTADOS)->length('comentario', 'El comentario', 0, 500);
        if ($v->fails()) {
            flash('error', implode(' ', $v->errors()));
        } elseif (SolicitudRepo::cambiarEstado($id, $v->value('estado'), (int) $u['id'], $v->value('comentario'))) {
            flash('success', 'Estado actualizado a “' . $v->value('estado') . '”.');
        } else {
            flash('warning', 'La solicitud ya se encontraba en ese estado.');
        }
    } elseif ($accion === 'asignar' && Policy::asignar($u)) {
        $empId = (string) ($_POST['empleado_id'] ?? '');
        $emp = $empId !== '' ? EmpleadoRepo::find((int) $empId) : null;
        if ($empId !== '' && (!$emp || $emp['estado'] === 'Inactivo')) {
            flash('error', 'Seleccione un empleado válido y activo.');
        } else {
            SolicitudRepo::asignar($id, $emp ? (int) $emp['id'] : null, (int) $u['id']);
            flash('success', $emp ? 'Solicitud asignada a ' . $emp['nombre'] . '.' : 'Se retiró la asignación.');
        }
    } elseif ($accion === 'eliminar' && $u['rol'] === Auth::ADMIN) {
        SolicitudRepo::eliminar($id);
        flash('success', 'Solicitud eliminada.');
        redirect('solicitudes.php');
    } else {
        abort(403, 'No tiene permisos para realizar esta acción.');
    }
    redirect('solicitud_ver.php?id=' . $id);
}

$historial = SolicitudRepo::historial($id);
$puedeEstado = Policy::cambiarEstado($u, $s);
$esAdmin = $u['rol'] === Auth::ADMIN;
$acciones = $esAdmin ? '<a class="btn" href="' . e(url('solicitud_form.php?id=' . $id)) . '">' . icon('edit') . ' Editar</a>' : '';
page_start('Solicitud #' . $id, 'solicitudes', ['subtitle' => $s['servicio'], 'actions' => $acciones]);
?>
<div class="grid-main grid-side">
  <div class="stack-col">
    <section class="card">
      <h2 class="card-title">Detalle <?= badge_estado($s['estado']) ?> <?= badge_prioridad($s['prioridad']) ?></h2>
      <dl class="details">
        <div><dt>Cliente</dt><dd><?php if ($u['rol'] !== Auth::CLIENTE): ?><a class="link" href="<?= e(url('cliente_ver.php?id=' . (int) $s['cliente_id'])) ?>"><?= e($s['cliente']) ?></a><?php else: ?><?= e($s['cliente']) ?><?php endif; ?></dd></div>
        <div><dt>Teléfono</dt><dd><?= e($s['cliente_telefono']) ?></dd></div>
        <div><dt>Servicio</dt><dd><?= e($s['servicio']) ?> · <?= e(dinero($s['precio'])) ?></dd></div>
        <div><dt>Responsable</dt><dd><?= e($s['empleado'] ?? 'Sin asignar') ?></dd></div>
        <div><dt>Canal</dt><dd><?= e($s['canal']) ?></dd></div>
        <div><dt>Fecha de solicitud</dt><dd><?= e(fecha_hora($s['fecha'])) ?></dd></div>
      </dl>
      <h3 class="subhead">Descripción</h3>
      <p class="prewrap"><?= e($s['descripcion']) ?></p>
    </section>

    <?php if ($puedeEstado || $esAdmin): ?>
    <section class="card">
      <h2 class="card-title">Gestión</h2>
      <?php if ($puedeEstado): ?>
      <form method="post" class="form" data-validate novalidate>
        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="estado">
        <div class="grid-2">
          <div class="field">
            <label for="estado">Cambiar estado</label>
            <select id="estado" name="estado">
              <?php foreach (SolicitudRepo::ESTADOS as $es): ?><option<?= $es === $s['estado'] ? ' selected' : '' ?>><?= e($es) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="comentario">Comentario <span class="opt">(opcional)</span></label>
            <input type="text" id="comentario" name="comentario" maxlength="500" placeholder="Ej.: Se solicitó el repuesto">
          </div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Actualizar estado</button></div>
      </form>
      <?php endif; ?>
      <?php if ($esAdmin): ?>
      <?php $asignables = EmpleadoRepo::asignables(); ?>
      <form method="post" class="form form-divider">
        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="asignar">
        <div class="field">
          <label for="empleado_id">Asignar empleado responsable</label>
          <select id="empleado_id" name="empleado_id">
            <option value="">Sin asignar</option>
            <?php foreach ($asignables as $e): ?><option value="<?= (int) $e['id'] ?>"<?= (int) $e['id'] === (int) $s['empleado_id'] ? ' selected' : '' ?>><?= e($e['nombre']) ?> · <?= e($e['especialidad']) ?> (<?= e($e['estado']) ?>, <?= (int) $e['activas'] ?> activas)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Guardar asignación</button></div>
      </form>
      <form method="post" class="form-divider">
        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="eliminar">
        <button class="btn btn-danger-outline btn-sm" type="submit" data-confirm="¿Eliminar la solicitud #<?= $id ?> y todo su historial? Esta acción no se puede deshacer." data-confirm-ok="Eliminar">Eliminar solicitud</button>
      </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

  <section class="card">
    <h2 class="card-title">Historial de cambios</h2>
    <ol class="timeline">
      <?php foreach ($historial as $h): ?>
      <li>
        <span class="tl-dot" aria-hidden="true"></span>
        <div>
          <strong><?= $h['estado_anterior'] === null ? 'Creada' : ($h['estado_anterior'] === $h['estado_nuevo'] ? 'Actualización' : e($h['estado_anterior']) . ' → ' . e($h['estado_nuevo'])) ?></strong>
          <?php if ($h['estado_anterior'] !== null && $h['estado_anterior'] !== $h['estado_nuevo']): ?><?php endif; ?>
          <?php if ($h['comentario']): ?><p><?= e($h['comentario']) ?></p><?php endif; ?>
          <small class="muted"><?= e(fecha_hora($h['fecha'])) ?> · <?= e($h['usuario'] ?? 'Usuario eliminado') ?></small>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
<?php page_end();
