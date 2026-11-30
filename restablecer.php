<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$usuario = UsuarioRepo::porToken($token);
$errors = [];

if ($usuario && is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('contrasena', 'La contraseña')->password('contrasena', 'La contraseña')
      ->same('confirmar', 'contrasena', 'Las contraseñas no coinciden.');
    $errors = $v->errors();
    if (!$errors) {
        UsuarioRepo::cambiarClave((int) $usuario['id'], (string) $_POST['contrasena']);
        flash('success', 'Contraseña actualizada. Ya puede iniciar sesión.');
        redirect('login.php');
    }
}

auth_start('Restablecer contraseña');
?>
<h1>Nueva contraseña</h1>
<?php if (!$usuario): ?>
  <div class="alert alert-error" role="alert">El enlace no es válido o ya expiró. Solicite uno nuevo.</div>
  <a class="btn btn-block" href="<?= e(url('recuperar.php')) ?>">Solicitar nuevo enlace</a>
<?php else: ?>
  <p class="muted">Cree una contraseña segura para <strong><?= e($usuario['correo']) ?></strong>.</p>
  <form method="post" class="form" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field">
      <label for="contrasena">Nueva contraseña</label>
      <input type="password" id="contrasena" name="contrasena" autocomplete="new-password" data-rules="required|password" required autofocus>
      <p class="hint">Mínimo 8 caracteres con mayúscula, minúscula y número.</p>
      <?= field_error($errors, 'contrasena') ?>
    </div>
    <div class="field">
      <label for="confirmar">Confirmar contraseña</label>
      <input type="password" id="confirmar" name="confirmar" autocomplete="new-password" data-rules="required|match:contrasena" required>
      <?= field_error($errors, 'confirmar') ?>
    </div>
    <button type="submit" class="btn btn-block btn-dark">Guardar contraseña</button>
  </form>
<?php endif; ?>
<?php auth_end(); ?>
