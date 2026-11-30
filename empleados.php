<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
Auth::require(Auth::ADMIN);

if (is_post()) {
    Csrf::enforce();
    $id = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    $emp = EmpleadoRepo::find($id);
    if ($emp && $accion === 'eliminar') {
        if (EmpleadoRepo::eliminar($id)) {
            flash('success', 'Empleado eliminado.');
        } else {
            flash('error', 'No se puede eliminar: tiene solicitudes en su historial. Márquelo como Inactivo desde “Editar”.');
        }
    }
    redirect('empleados.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$empleados = EmpleadoRepo::todos($q);
page_start('Empleados', 'empleados', [
    'subtitle' => 'Personal técnico, especialidades y disponibilidad.',
    'actions' => '<a class="btn btn-primary" href="' . e(url('empleado_form.php')) . '">' . icon('plus') . ' Nuevo empleado</a>',
]);
?>
<section class="card">
  <form class="toolbar" method="get" role="search">
    <div class="search-box"><?= icon('search') ?>
      <label for="q" class="sr-only">Buscar empleado</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre o especialidad…">
    </div>
    <button class="btn" type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="link" href="<?= e(url('empleados.php')) ?>">Limpiar</a><?php endif; ?>
  </form>
  <?php if (!$empleados): ?>
    <p class="muted pad">No se encontraron empleados.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Empleado</th><th>Especialidad</th><th>Disponibilidad</th><th>Carga actual</th><th>Total asignadas</th><th><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody>
    <?php foreach ($empleados as $e): ?>
      <tr>
        <td data-label="Empleado"><strong><?= e($e['nombre']) ?></strong><br><small class="muted"><?= e($e['correo']) ?></small></td>
        <td data-label="Especialidad"><?= e($e['especialidad']) ?></td>
        <td data-label="Disponibilidad"><?= badge_estado($e['estado']) ?></td>
        <td data-label="Carga actual"><?= (int) $e['activas'] ?> activa(s)</td>
        <td data-label="Total asignadas"><?= (int) $e['total'] ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="<?= e(url('empleado_ver.php?id=' . (int) $e['id'])) ?>">Ver</a>
          <a class="btn btn-sm" href="<?= e(url('empleado_form.php?id=' . (int) $e['id'])) ?>">Editar</a>
          <form method="post" class="inline-form">
            <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
            <button class="btn btn-sm btn-danger-outline" name="accion" value="eliminar" data-confirm="¿Eliminar a <?= e($e['nombre']) ?>? Solo es posible si nunca tuvo solicitudes." data-confirm-ok="Eliminar">Eliminar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end();
