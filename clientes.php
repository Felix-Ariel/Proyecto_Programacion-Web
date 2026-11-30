<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$u = Auth::require(Auth::ADMIN, Auth::EMPLEADO);
$esAdmin = $u['rol'] === Auth::ADMIN;

page_start('Clientes', 'clientes', [
    'subtitle' => $esAdmin ? 'Registre, consulte y administre los clientes.' : 'Consulta de clientes.',
    'actions' => $esAdmin ? '<a class="btn btn-primary" href="' . e(url('cliente_form.php')) . '">' . icon('plus') . ' Nuevo cliente</a>' : '',
]);
?>
<section class="card">
  <form class="toolbar" id="filtros-clientes" role="search">
    <div class="search-box">
      <?= icon('search') ?>
      <label for="buscar" class="sr-only">Buscar cliente</label>
      <input type="search" id="buscar" placeholder="Buscar por nombre, identificación o teléfono…" autocomplete="off">
    </div>
    <div>
      <label for="estado" class="sr-only">Estado</label>
      <select id="estado">
        <option value="todos">Todos</option>
        <option value="activos" selected>Activos</option>
        <option value="inactivos">Inactivos</option>
      </select>
    </div>
    <span class="result-count" id="contador" aria-live="polite"></span>
  </form>
  <div class="table-wrap">
    <table class="table stack" id="tabla-clientes" data-admin="<?= $esAdmin ? '1' : '0' ?>">
      <thead><tr><th>Cliente</th><th>Identificación</th><th>Teléfono</th><th>Solicitudes</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody><tr><td colspan="6" class="muted pad">Cargando…</td></tr></tbody>
    </table>
  </div>
</section>
<?php page_end(['clientes.js']);
