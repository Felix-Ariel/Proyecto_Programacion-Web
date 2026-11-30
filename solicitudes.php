<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require();
$rol = $u['rol'];

$titulo = $rol === Auth::ADMIN ? 'Solicitudes' : 'Mis solicitudes';
$sub = match ($rol) {
    Auth::ADMIN => 'Cree, asigne y dé seguimiento a todas las solicitudes.',
    Auth::EMPLEADO => 'Solicitudes asignadas a usted. Actualice su estado a medida que avanza.',
    default => 'Historial de sus solicitudes de servicio.',
};
$acciones = ($rol === Auth::ADMIN || $rol === Auth::CLIENTE)
    ? '<a class="btn btn-primary" href="' . e(url('solicitud_form.php')) . '">' . icon('plus') . ' Nueva solicitud</a>' : '';
if ($rol === Auth::ADMIN) {
    $acciones .= ' <a class="btn" href="' . e(url('reportes_csv.php')) . '">' . icon('download') . ' Exportar CSV</a>';
}
$servicios = ServicioRepo::todos();
$empleados = $rol === Auth::ADMIN ? EmpleadoRepo::todos() : [];
page_start($titulo, 'solicitudes', ['subtitle' => $sub, 'actions' => $acciones]);
?>
<section class="card">
  <form class="toolbar toolbar-wrap" id="filtros-solicitudes" role="search">
    <div class="search-box grow"><?= icon('search') ?>
      <label for="f-q" class="sr-only">Buscar</label>
      <input type="search" id="f-q" placeholder="Buscar por cliente, servicio, descripción o N.º…" autocomplete="off">
    </div>
    <div><label for="f-estado" class="sr-only">Estado</label>
      <select id="f-estado"><option value="">Todos los estados</option>
        <?php foreach (SolicitudRepo::ESTADOS as $es): ?><option><?= e($es) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="f-prioridad" class="sr-only">Prioridad</label>
      <select id="f-prioridad"><option value="">Toda prioridad</option>
        <?php foreach (SolicitudRepo::PRIORIDADES as $p): ?><option><?= e($p) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="f-servicio" class="sr-only">Servicio</label>
      <select id="f-servicio"><option value="">Todos los servicios</option>
        <?php foreach ($servicios as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?>
      </select></div>
    <?php if ($rol === Auth::ADMIN): ?>
    <div><label for="f-empleado" class="sr-only">Responsable</label>
      <select id="f-empleado"><option value="">Todos los responsables</option><option value="sin">Sin asignar</option>
        <?php foreach ($empleados as $e): ?><option value="<?= (int) $e['id'] ?>"><?= e($e['nombre']) ?></option><?php endforeach; ?>
      </select></div>
    <?php endif; ?>
    <div class="date-filter"><label for="f-desde">Desde</label><input type="date" id="f-desde"></div>
    <div class="date-filter"><label for="f-hasta">Hasta</label><input type="date" id="f-hasta"></div>
    <button type="button" class="btn btn-sm" id="f-limpiar">Limpiar</button>
    <span class="result-count" id="contador" aria-live="polite"></span>
  </form>
  <div class="table-wrap">
    <table class="table stack" id="tabla-solicitudes" data-rol="<?= e($rol) ?>">
      <thead><tr><th>N.º</th><th>Cliente</th><th>Servicio</th><th>Prioridad</th><th>Estado</th><th>Responsable</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody><tr><td colspan="8" class="muted pad">Cargando…</td></tr></tbody>
    </table>
  </div>
</section>
<?php page_end(['solicitudes.js']);
