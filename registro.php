<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (Auth::user()) {
    redirect('dashboard.php');
}

$errors = [];
if (is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('nombre', 'El nombre')->length('nombre', 'El nombre', 3, 120)
      ->required('identificacion', 'La identificación')->identificacion('identificacion', 'La identificación')
      ->required('telefono', 'El teléfono')->phone('telefono', 'El teléfono')
      ->required('correo', 'El correo')->email('correo', 'El correo')
      ->length('direccion', 'La dirección', 0, 255)
      ->required('contrasena', 'La contraseña')->password('contrasena', 'La contraseña')
      ->same('confirmar', 'contrasena', 'Las contraseñas no coinciden.');
    if (!$v->fails()) {
        if (UsuarioRepo::correoExiste($v->value('correo'))) {
            $v->addError('correo', 'Este correo ya está registrado.');
        }
        if (ClienteRepo::identificacionExiste($v->value('identificacion'))) {
            $v->addError('identificacion', 'Esta identificación ya está registrada. Contacte a la empresa para vincular su cuenta.');
        }
    }
    $errors = $v->errors();
    if (!$errors) {
        ClienteRepo::registrarConCuenta([
            'nombre' => $v->value('nombre'), 'identificacion' => $v->value('identificacion'),
            'telefono' => $v->value('telefono'), 'correo' => $v->value('correo'), 'direccion' => $v->value('direccion'),
        ], (string) $_POST['contrasena']);
        flash('success', 'Cuenta creada correctamente. Ya puede iniciar sesión.');
        redirect('login.php');
    }
}

auth_start('Crear cuenta', 'wide');
?>
<h1>Crear cuenta de cliente</h1>
<p class="muted">Regístrese para solicitar servicios y consultar su historial.</p>

<?php if ($errors): ?><div class="alert alert-error" role="alert">Revise los campos marcados e intente nuevamente.</div><?php endif; ?>

<form method="post" class="form" data-validate novalidate>
  <?= Csrf::field() ?>
  <div class="grid-2">
    <div class="field">
      <label for="nombre">Nombre completo</label>
      <input type="text" id="nombre" name="nombre" value="<?= old('nombre') ?>" maxlength="120" data-rules="required|min:3" required<?= isset($errors['nombre']) ? ' aria-invalid="true" aria-describedby="err-nombre"' : '' ?>>
      <?= field_error($errors, 'nombre') ?>
    </div>
    <div class="field">
      <label for="identificacion">Identificación (cédula / RNC)</label>
      <input type="text" id="identificacion" name="identificacion" value="<?= old('identificacion') ?>" maxlength="20" data-rules="required|ident" required<?= isset($errors['identificacion']) ? ' aria-invalid="true" aria-describedby="err-identificacion"' : '' ?>>
      <?= field_error($errors, 'identificacion') ?>
    </div>
    <div class="field">
      <label for="telefono">Teléfono</label>
      <input type="tel" id="telefono" name="telefono" value="<?= old('telefono') ?>" maxlength="20" placeholder="809-555-0000" data-rules="required|phone" required<?= isset($errors['telefono']) ? ' aria-invalid="true" aria-describedby="err-telefono"' : '' ?>>
      <?= field_error($errors, 'telefono') ?>
    </div>
    <div class="field">
      <label for="correo">Correo electrónico</label>
      <input type="email" id="correo" name="correo" value="<?= old('correo') ?>" maxlength="150" autocomplete="email" data-rules="required|email" required<?= isset($errors['correo']) ? ' aria-invalid="true" aria-describedby="err-correo"' : '' ?>>
      <?= field_error($errors, 'correo') ?>
    </div>
  </div>
  <div class="field">
    <label for="direccion">Dirección <span class="opt">(opcional)</span></label>
    <input type="text" id="direccion" name="direccion" value="<?= old('direccion') ?>" maxlength="255">
  </div>
  <div class="grid-2">
    <div class="field">
      <label for="contrasena">Contraseña</label>
      <input type="password" id="contrasena" name="contrasena" autocomplete="new-password" data-rules="required|password" required aria-describedby="ayuda-pass<?= isset($errors['contrasena']) ? ' err-contrasena' : '' ?>"<?= isset($errors['contrasena']) ? ' aria-invalid="true"' : '' ?>>
      <p class="hint" id="ayuda-pass">Mínimo 8 caracteres con mayúscula, minúscula y número.</p>
      <?= field_error($errors, 'contrasena') ?>
    </div>
    <div class="field">
      <label for="confirmar">Confirmar contraseña</label>
      <input type="password" id="confirmar" name="confirmar" autocomplete="new-password" data-rules="required|match:contrasena" required<?= isset($errors['confirmar']) ? ' aria-invalid="true" aria-describedby="err-confirmar"' : '' ?>>
      <?= field_error($errors, 'confirmar') ?>
    </div>
  </div>
  <button type="submit" class="btn btn-block btn-dark">Crear cuenta</button>
</form>
<p class="center muted">¿Ya tiene cuenta? <a class="link" href="<?= e(url('login.php')) ?>">Inicie sesión</a></p>
<?php auth_end(); ?>
