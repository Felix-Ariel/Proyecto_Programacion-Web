<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

$editId = (int) ($_GET['editar'] ?? $_POST['id'] ?? 0);
$editando = $editId ? ServicioRepo::find($editId) : null;
if ($editId && !$editando) {
    abort(404, 'El servicio solicitado no existe.');
}
$errors = [];

if (is_post()) {
    Csrf::enforce();
    $accion = $_POST['accion'] ?? 'guardar';
    if ($accion === 'guardar') {
        $v = new Validator($_POST);
        $v->required('nombre', 'El nombre')->length('nombre', 'El nombre', 3, 120)
          ->length('descripcion', 'La descripción', 0, 500)->number('precio', 'El precio', 0, 99999999);
        if (!$v->fails() && ServicioRepo::nombreExiste($v->value('nombre'), $editId)) {
            $v->addError('nombre', 'Ya existe un servicio con este nombre.');
        }
        $errors = $v->errors();
        if (!$errors) {
            $d = ['nombre' => $v->value('nombre'), 'descripcion' => $v->value('descripcion'), 'precio' => round((float) $v->value('precio'), 2)];
            if ($editando) {
                ServicioRepo::actualizar($editId, $d);
                flash('success', 'Servicio actualizado.');
            } else {
                ServicioRepo::crear($d);
                flash('success', 'Servicio creado.');
            }
            redirect('servicios.php');
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $s = ServicioRepo::find($id);
        if ($s && $accion === 'toggle') {
            ServicioRepo::setActivo($id, !(int) $s['activo']);
            flash('success', (int) $s['activo'] ? 'Servicio desactivado: ya no aparece al crear solicitudes.' : 'Servicio activado.');
        } elseif ($s && $accion === 'eliminar') {
            if (ServicioRepo::eliminar($id)) {
                flash('success', 'Servicio eliminado.');
            } else {
                flash('error', 'No se puede eliminar: tiene solicitudes asociadas. Puede desactivarlo.');
            }
        }
        redirect('servicios.php');
    }
}

$val = fn(string $c) => is_post() ? old($c) : e($editando[$c] ?? '');
$servicios = ServicioRepo::todos();
page_start('Servicios', 'servicios', ['subtitle' => 'Catálogo de servicios que ofrece la empresa.']);
?>
<div class="grid-main grid-side">
  <section class="card">
    <h2 class="card-title">Catálogo (<?= count($servicios) ?>)</h2>
    <div class="table-wrap"><table class="table stack">
      <thead><tr><th>Servicio</th><th>Precio</th><th>Solicitudes</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($servicios as $s): ?>
        <tr>
          <td data-label="Servicio"><strong><?= e($s['nombre']) ?></strong><br><small class="muted"><?= e($s['descripcion'] ?? '') ?></small></td>
          <td data-label="Precio"><?= e(dinero($s['precio'])) ?></td>
          <td data-label="Solicitudes"><?= (int) $s['solicitudes'] ?></td>
          <td data-label="Estado"><?= badge_estado((int) $s['activo'] ? 'Activo' : 'Inactivo') ?></td>
          <td class="actions">
            <a class="btn btn-sm" href="<?= e(url('servicios.php?editar=' . (int) $s['id'])) ?>#formulario">Editar</a>
            <form method="post" class="inline-form">
              <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <button class="btn btn-sm" name="accion" value="toggle"><?= (int) $s['activo'] ? 'Desactivar' : 'Activar' ?></button>
              <button class="btn btn-sm btn-danger-outline" name="accion" value="eliminar" data-confirm="¿Eliminar el servicio “<?= e($s['nombre']) ?>”? Solo es posible si no tiene solicitudes." data-confirm-ok="Eliminar">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section class="card" id="formulario">
    <h2 class="card-title"><?= $editando ? 'Editar servicio' : 'Nuevo servicio' ?></h2>
    <form method="post" class="form" data-validate novalidate>
      <?= Csrf::field() ?>
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= $editId ?>">
      <div class="field">
        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" value="<?= $val('nombre') ?>" maxlength="120" data-rules="required|min:3" required<?= isset($errors['nombre']) ? ' aria-invalid="true" aria-describedby="err-nombre"' : '' ?>>
        <?= field_error($errors, 'nombre') ?>
      </div>
      <div class="field">
        <label for="descripcion">Descripción <span class="opt">(opcional)</span></label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="500"><?= $val('descripcion') ?></textarea>
        <?= field_error($errors, 'descripcion') ?>
      </div>
      <div class="field">
        <label for="precio">Precio (RD$)</label>
        <input type="number" id="precio" name="precio" min="0" step="0.01" value="<?= $val('precio') ?>" data-rules="required|num" required<?= isset($errors['precio']) ? ' aria-invalid="true" aria-describedby="err-precio"' : '' ?>>
        <?= field_error($errors, 'precio') ?>
      </div>
      <div class="form-actions">
        <?php if ($editando): ?><a class="btn" href="<?= e(url('servicios.php')) ?>">Cancelar</a><?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= $editando ? 'Guardar cambios' : 'Crear servicio' ?></button>
      </div>
    </form>
  </section>
</div>
<?php page_end();
