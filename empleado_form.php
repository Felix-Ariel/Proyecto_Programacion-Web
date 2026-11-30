<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$emp = $id ? EmpleadoRepo::find($id) : null;
if ($id && !$emp) {
    abort(404, 'El empleado solicitado no existe.');
}

$errors = [];
if (is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('nombre', 'El nombre')->length('nombre', 'El nombre', 3, 120)
      ->required('correo', 'El correo')->email('correo', 'El correo')
      ->required('especialidad', 'La especialidad')->length('especialidad', 'La especialidad', 3, 150)
      ->phone('telefono', 'El teléfono')
      ->inList('estado', 'La disponibilidad', EmpleadoRepo::ESTADOS);
    $clave = (string) ($_POST['contrasena'] ?? '');
    if (!$id) {
        $v->required('contrasena', 'La contraseña');
    }
    if ($clave !== '') {
        $v->password('contrasena', 'La contraseña');
    }
    if (!$v->fails() && UsuarioRepo::correoExiste($v->value('correo'), $emp['usuario_id'] ?? 0)) {
        $v->addError('correo', 'Este correo ya está en uso.');
    }
    $errors = $v->errors();
    if (!$errors) {
        $d = ['nombre' => $v->value('nombre'), 'correo' => $v->value('correo'), 'especialidad' => $v->value('especialidad'),
              'telefono' => $v->value('telefono'), 'estado' => $v->value('estado')];
        if ($id) {
            EmpleadoRepo::actualizar($id, $d, $clave !== '' ? $clave : null);
            flash('success', 'Empleado actualizado correctamente.');
        } else {
            $id = EmpleadoRepo::crear($d, $clave);
            flash('success', 'Empleado registrado correctamente.');
        }
        redirect('empleado_ver.php?id=' . $id);
    }
}

$val = fn(string $c, string $campoBd = null) => is_post() ? old($c) : e($emp[$campoBd ?? $c] ?? '');
$estadoActual = is_post() ? ($_POST['estado'] ?? 'Disponible') : ($emp['estado'] ?? 'Disponible');
page_start($id ? 'Editar empleado' : 'Nuevo empleado', 'empleados', ['subtitle' => 'Datos de acceso, especialidad y disponibilidad.']);
?>
<section class="card form-card">
  <form method="post" class="form" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid-2">
      <div class="field">
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" value="<?= $val('nombre') ?>" maxlength="120" data-rules="required|min:3" required<?= isset($errors['nombre']) ? ' aria-invalid="true" aria-describedby="err-nombre"' : '' ?>>
        <?= field_error($errors, 'nombre') ?>
      </div>
      <div class="field">
        <label for="correo">Correo (usuario de acceso)</label>
        <input type="email" id="correo" name="correo" value="<?= $val('correo') ?>" maxlength="150" data-rules="required|email" required<?= isset($errors['correo']) ? ' aria-invalid="true" aria-describedby="err-correo"' : '' ?>>
        <?= field_error($errors, 'correo') ?>
      </div>
      <div class="field">
        <label for="especialidad">Especialidad(es)</label>
        <input type="text" id="especialidad" name="especialidad" list="lista-esp" value="<?= $val('especialidad') ?>" maxlength="150" data-rules="required|min:3" required aria-describedby="ayuda-esp<?= isset($errors['especialidad']) ? ' err-especialidad' : '' ?>"<?= isset($errors['especialidad']) ? ' aria-invalid="true"' : '' ?>>
        <datalist id="lista-esp"><?php foreach (EmpleadoRepo::ESPECIALIDADES as $es): ?><option value="<?= e($es) ?>"><?php endforeach; ?></datalist>
        <p class="hint" id="ayuda-esp">Puede escribir varias separadas por coma.</p>
        <?= field_error($errors, 'especialidad') ?>
      </div>
      <div class="field">
        <label for="telefono">Teléfono <span class="opt">(opcional)</span></label>
        <input type="tel" id="telefono" name="telefono" value="<?= $val('telefono') ?>" maxlength="20" data-rules="phone"<?= isset($errors['telefono']) ? ' aria-invalid="true" aria-describedby="err-telefono"' : '' ?>>
        <?= field_error($errors, 'telefono') ?>
      </div>
      <div class="field">
        <label for="estado">Disponibilidad</label>
        <select id="estado" name="estado">
          <?php foreach (EmpleadoRepo::ESTADOS as $es): ?><option value="<?= e($es) ?>"<?= $estadoActual === $es ? ' selected' : '' ?>><?= e($es) ?></option><?php endforeach; ?>
        </select>
        <p class="hint">“Inactivo” bloquea el acceso del empleado y no permite asignarle trabajo.</p>
        <?= field_error($errors, 'estado') ?>
      </div>
      <div class="field">
        <label for="contrasena">Contraseña <?= $id ? '<span class="opt">(dejar vacía para no cambiarla)</span>' : '' ?></label>
        <input type="password" id="contrasena" name="contrasena" autocomplete="new-password" data-rules="<?= $id ? 'password' : 'required|password' ?>"<?= $id ? '' : ' required' ?><?= isset($errors['contrasena']) ? ' aria-invalid="true" aria-describedby="err-contrasena"' : '' ?>>
        <p class="hint">Mínimo 8 caracteres con mayúscula, minúscula y número.</p>
        <?= field_error($errors, 'contrasena') ?>
      </div>
    </div>
    <div class="form-actions">
      <a class="btn" href="<?= e(url('empleados.php')) ?>">Cancelar</a>
      <button type="submit" class="btn btn-primary"><?= $id ? 'Guardar cambios' : 'Registrar empleado' ?></button>
    </div>
  </form>
</section>
<?php page_end();
