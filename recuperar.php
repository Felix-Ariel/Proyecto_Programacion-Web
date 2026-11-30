<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (Auth::user()) {
    redirect('dashboard.php');
}

$enviado = false;
$enlace = null;
$error = null;
if (is_post()) {
    Csrf::enforce();
    $v = new Validator($_POST);
    $v->required('correo', 'El correo')->email('correo', 'El correo');
    if ($v->fails()) {
        $error = $v->errors()['correo'];
    } else {
        $u = UsuarioRepo::porCorreo($v->value('correo'));
        if ($u) {
            $token = UsuarioRepo::crearTokenRecuperacion((int) $u['id']);
            // En un hosting con correo, aquí se enviaría el enlace con mail()/PHPMailer.
            if (Config::get('recuperacion_simulada')) {
                $enlace = url('restablecer.php?token=' . $token);
            }
        }
        $enviado = true;   // respuesta idéntica exista o no el correo
    }
}

auth_start('Recuperar contraseña');
?>
<h1>Recuperar contraseña</h1>
<?php if ($enviado): ?>
  <div class="alert alert-success" role="status">Si el correo está registrado, recibirá un enlace para restablecer su contraseña (válido por 30 minutos).</div>
  <?php if ($enlace): ?>
    <div class="sim-box">
      <strong>Modo simulado</strong>
      <p>Como este es un entorno de pruebas, el enlace del “correo” se muestra aquí:</p>
      <a class="link break" href="<?= e($enlace) ?>"><?= e($enlace) ?></a>
    </div>
  <?php endif; ?>
  <a class="btn btn-block" href="<?= e(url('login.php')) ?>">Volver al inicio de sesión</a>
<?php else: ?>
  <p class="muted">Escriba el correo de su cuenta y le enviaremos las instrucciones.</p>
  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form" data-validate novalidate>
    <?= Csrf::field() ?>
    <div class="field">
      <label for="correo">Correo electrónico</label>
      <input type="email" id="correo" name="correo" value="<?= old('correo') ?>" data-rules="required|email" required autofocus>
    </div>
    <button type="submit" class="btn btn-block btn-dark">Enviar instrucciones</button>
  </form>
  <p class="center"><a class="link" href="<?= e(url('login.php')) ?>">Volver al inicio de sesión</a></p>
<?php endif; ?>
<?php auth_end(); ?>
