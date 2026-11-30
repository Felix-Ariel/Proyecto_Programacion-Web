<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require(Auth::ADMIN, Auth::CLIENTE);
$esAdmin = $u['rol'] === Auth::ADMIN;

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sol = null;
if ($id) {
    if (!$esAdmin) {
        abort(403, 'Solo el administrador puede editar solicitudes.');
    }
    $sol = SolicitudRepo::find($id);
    if (!$sol) {
        abort(404, 'La solicitud no existe.');
    }
}
if (!$esAdmin && $u['cliente_id'] === null) {
    abort(403, 'Su cuenta no tiene un registro de cliente asociado.');
}

$serviciosActivos = ServicioRepo::todos(true);
$idsServicios = array_map('strval', array_column($serviciosActivos, 'id'));
$clientes = $esAdmin ? ClienteRepo::buscar('', 'activos') : [];
$empleados = $esAdmin && !$id ? EmpleadoRepo::asignables() : [];
$errors = [];

if (is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('servicio_id', 'El servicio')
      ->required('descripcion', 'La descripción')->length('descripcion', 'La descripción', 10, 1000)
      ->inList('prioridad', 'La prioridad', SolicitudRepo::PRIORIDADES);
    // Al editar se permite conservar un servicio que ya fue desactivado.
    $permitidos = $idsServicios;
    if ($sol) {
        $permitidos[] = (string) $sol['servicio_id'];
    }
    $v->inList('servicio_id', 'El servicio', $permitidos);
    if ($esAdmin) {
        $v->required('cliente_id', 'El cliente');
        $cli = ClienteRepo::find((int) $v->value('cliente_id'));
        if (!$cli) {
            $v->addError('cliente_id', 'Seleccione un cliente válido.');
        }
        $v->inList('canal', 'El canal', SolicitudRepo::CANALES);
        if ($v->value('empleado_id') !== '' && !array_filter($empleados, fn($e) => (string) $e['id'] === $v->value('empleado_id'))) {
            $v->addError('empleado_id', 'Seleccione un empleado disponible.');
        }
    }
    $errors = $v->errors();
    if (!$errors) {
        $d = [
            'cliente_id' => $esAdmin ? (int) $v->value('cliente_id') : (int) $u['cliente_id'],
            'servicio_id' => (int) $v->value('servicio_id'),
            'empleado_id' => $esAdmin && $v->value('empleado_id') !== '' ? (int) $v->value('empleado_id') : null,
            'descripcion' => $v->value('descripcion'),
            'prioridad' => $v->value('prioridad'),
            'canal' => $esAdmin ? $v->value('canal') : 'Web',
        ];
        if ($sol) {
            SolicitudRepo::actualizar($id, $d);
            flash('success', 'Solicitud actualizada.');
        } else {
            $id = SolicitudRepo::crear($d, (int) $u['id']);
            flash('success', 'Solicitud creada correctamente.');
        }
        redirect('solicitud_ver.php?id=' . $id);
    }
}

$val = fn(string $c) => is_post() ? old($c) : e($sol[$c] ?? ($_GET[$c] ?? ''));
$sel = fn(string $c, string $valor) => (is_post() ? ($_POST[$c] ?? '') : ($sol[$c] ?? ($_GET[$c] ?? ''))) == $valor ? ' selected' : '';
page_start($id ? 'Editar solicitud #' . $id : 'Nueva solicitud', $esAdmin ? 'solicitudes' : 'nueva', ['subtitle' => 'Describa el servicio requerido con el mayor detalle posible.']);
?>
<section class="card form-card">
  <form method="post" class="form" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid-2">
      <?php if ($esAdmin): ?>
      <div class="field">
        <label for="cliente_id">Cliente</label>
        <select id="cliente_id" name="cliente_id" data-rules="required" required<?= isset($errors['cliente_id']) ? ' aria-invalid="true" aria-describedby="err-cliente_id"' : '' ?>>
          <option value="">Seleccione…</option>
          <?php foreach ($clientes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $sel('cliente_id', (string) $c['id']) ?>><?= e($c['nombre']) ?> — <?= e($c['identificacion']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'cliente_id') ?>
      </div>
      <?php endif; ?>
      <div class="field">
        <label for="servicio_id">Servicio</label>
        <select id="servicio_id" name="servicio_id" data-rules="required" required<?= isset($errors['servicio_id']) ? ' aria-invalid="true" aria-describedby="err-servicio_id"' : '' ?>>
          <option value="">Seleccione…</option>
          <?php foreach ($serviciosActivos as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $sel('servicio_id', (string) $s['id']) ?>><?= e($s['nombre']) ?> — <?= e(dinero($s['precio'])) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'servicio_id') ?>
      </div>
      <div class="field">
        <label for="prioridad">Prioridad</label>
        <select id="prioridad" name="prioridad" data-rules="required" required>
          <?php foreach (SolicitudRepo::PRIORIDADES as $p): ?><option value="<?= e($p) ?>"<?= (is_post() ? ($_POST['prioridad'] ?? 'Media') : ($sol['prioridad'] ?? 'Media')) === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'prioridad') ?>
      </div>
      <?php if ($esAdmin): ?>
      <div class="field">
        <label for="canal">Canal de recepción</label>
        <select id="canal" name="canal">
          <?php foreach (SolicitudRepo::CANALES as $ca): ?><option value="<?= e($ca) ?>"<?= (is_post() ? ($_POST['canal'] ?? 'Llamada') : ($sol['canal'] ?? 'Llamada')) === $ca ? ' selected' : '' ?>><?= e($ca) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php if (!$id): ?>
      <div class="field">
        <label for="empleado_id">Empleado responsable <span class="opt">(opcional)</span></label>
        <select id="empleado_id" name="empleado_id">
          <option value="">Asignar después</option>
          <?php foreach ($empleados as $e): ?><option value="<?= (int) $e['id'] ?>"<?= $sel('empleado_id', (string) $e['id']) ?>><?= e($e['nombre']) ?> · <?= e($e['especialidad']) ?> (<?= (int) $e['activas'] ?> activas)</option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'empleado_id') ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="descripcion">Descripción del problema o servicio</label>
      <textarea id="descripcion" name="descripcion" rows="5" maxlength="1000" data-rules="required|min:10" required<?= isset($errors['descripcion']) ? ' aria-invalid="true" aria-describedby="err-descripcion"' : '' ?>><?= $val('descripcion') ?></textarea>
      <?= field_error($errors, 'descripcion') ?>
    </div>
    <div class="form-actions">
      <a class="btn" href="<?= e(url($id ? 'solicitud_ver.php?id=' . $id : 'solicitudes.php')) ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $id ? 'Guardar cambios' : 'Crear solicitud' ?></button>
    </div>
  </form>
</section>
<?php page_end();
