<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$cliente = $id ? ClienteRepo::find($id) : null;
if ($id && !$cliente) {
    abort(404, 'El cliente solicitado no existe.');
}

$errors = [];
if (is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('nombre', 'El nombre')->length('nombre', 'El nombre', 3, 120)
      ->required('identificacion', 'La identificación')->identificacion('identificacion', 'La identificación')
      ->required('telefono', 'El teléfono')->phone('telefono', 'El teléfono')
      ->email('correo', 'El correo')->length('direccion', 'La dirección', 0, 255);
    if (!$v->fails() && ClienteRepo::identificacionExiste($v->value('identificacion'), $id)) {
        $v->addError('identificacion', 'Ya existe un cliente con esta identificación.');
    }
    $errors = $v->errors();
    if (!$errors) {
        $datos = ['nombre' => $v->value('nombre'), 'identificacion' => $v->value('identificacion'), 'telefono' => $v->value('telefono'),
                  'correo' => $v->value('correo'), 'direccion' => $v->value('direccion')];
        if ($id) {
            ClienteRepo::actualizar($id, $datos);
            flash('success', 'Cliente actualizado correctamente.');
        } else {
            $id = ClienteRepo::crear($datos);
            flash('success', 'Cliente registrado correctamente.');
        }
        redirect('cliente_ver.php?id=' . $id);
    }
}

$val = fn(string $c) => is_post() ? old($c) : e($cliente[$c] ?? '');
page_start($id ? 'Editar cliente' : 'Nuevo cliente', 'clientes', ['subtitle' => $id ? 'Actualice la información del cliente.' : 'Complete los datos del nuevo cliente.']);
?>
<section class="card form-card">
  <form method="post" class="form" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid-2">
      <div class="field">
        <label for="nombre">Nombre completo o razón social</label>
        <input type="text" id="nombre" name="nombre" value="<?= $val('nombre') ?>" maxlength="120" data-rules="required|min:3" required<?= isset($errors['nombre']) ? ' aria-invalid="true" aria-describedby="err-nombre"' : '' ?>>
        <?= field_error($errors, 'nombre') ?>
      </div>
      <div class="field">
        <label for="identificacion">Identificación (cédula / RNC)</label>
        <input type="text" id="identificacion" name="identificacion" value="<?= $val('identificacion') ?>" maxlength="20" data-rules="required|ident" required<?= isset($errors['identificacion']) ? ' aria-invalid="true" aria-describedby="err-identificacion"' : '' ?>>
        <?= field_error($errors, 'identificacion') ?>
      </div>
      <div class="field">
        <label for="telefono">Teléfono</label>
        <input type="tel" id="telefono" name="telefono" value="<?= $val('telefono') ?>" maxlength="20" data-rules="required|phone" required<?= isset($errors['telefono']) ? ' aria-invalid="true" aria-describedby="err-telefono"' : '' ?>>
        <?= field_error($errors, 'telefono') ?>
      </div>
      <div class="field">
        <label for="correo">Correo electrónico <span class="opt">(opcional)</span></label>
        <input type="email" id="correo" name="correo" value="<?= $val('correo') ?>" maxlength="150" data-rules="email"<?= isset($errors['correo']) ? ' aria-invalid="true" aria-describedby="err-correo"' : '' ?>>
        <?= field_error($errors, 'correo') ?>
      </div>
    </div>
    <div class="field">
      <label for="direccion">Dirección <span class="opt">(opcional)</span></label>
      <input type="text" id="direccion" name="direccion" value="<?= $val('direccion') ?>" maxlength="255">
      <?= field_error($errors, 'direccion') ?>
    </div>
    <div class="form-actions">
      <a class="btn" href="<?= e(url($id ? 'cliente_ver.php?id=' . $id : 'clientes.php')) ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $id ? 'Guardar cambios' : 'Registrar cliente' ?></button>
    </div>
  </form>
</section>
<?php page_end();
