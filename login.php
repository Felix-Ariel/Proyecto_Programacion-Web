<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (Auth::user()) {
    redirect('dashboard.php');
}

$error = null;
if (is_post()) {
    Csrf::enforce();
    [$ok, $msg] = Auth::attempt(trim((string) ($_POST['correo'] ?? '')), (string) ($_POST['contrasena'] ?? ''));
    if ($ok) {
        redirect('dashboard.php');
    }
    $error = $msg;
}

auth_start('Iniciar sesión');
?>
<h1>Bienvenido de nuevo</h1>
<p class="muted">Ingrese sus datos para acceder a su cuenta.</p>

<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="form" data-validate novalidate>
  <?= Csrf::field() ?>
  <div class="field">
    <label for="correo">Correo electrónico</label>
    <input type="email" id="correo" name="correo" value="<?= old('correo') ?>" autocomplete="username" placeholder="nombre@correo.com" data-rules="required|email" required autofocus>
  </div>
  <div class="field">
    <label for="contrasena">Contraseña</label>
    <div class="input-group">
      <input type="password" id="contrasena" name="contrasena" autocomplete="current-password" placeholder="Su contraseña" data-rules="required" required>
      <button type="button" class="link-btn" data-toggle-password="contrasena" aria-label="Mostrar u ocultar contraseña">Mostrar</button>
    </div>
  </div>
  <div class="row-between">
    <span></span>
    <a href="<?= e(url('recuperar.php')) ?>" class="link">¿Olvidó su contraseña?</a>
  </div>
  <button type="submit" class="btn btn-block btn-dark">Iniciar sesión</button>
</form>

<p class="center muted">¿No tiene una cuenta? <a class="link" href="<?= e(url('registro.php')) ?>">Regístrese ahora</a></p>

<?php if (Config::get('mostrar_cuentas_demo')): ?>
<details class="demo-box">
  <summary>Cuentas de demostración</summary>
  <table class="mini-table">
    <tr><th scope="row">Empleado</th><td>empleado1@servitech.com</td><td>Empleado123*</td></tr>
    <tr><th scope="row">Cliente</th><td>cliente@servitech.com</td><td>Cliente123*</td></tr>
  </table>
</details>
<?php endif; ?>
<?php auth_end(); ?>
